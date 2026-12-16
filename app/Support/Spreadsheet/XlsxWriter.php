<?php

namespace App\Support\Spreadsheet;

use RuntimeException;
use ZipArchive;

/**
 * Writes a single-sheet Excel (.xlsx) workbook using only the zip and gd
 * extensions. Rows are streamed to a temporary file so large exports stay
 * light on memory, and a picture can be placed in any cell of a row.
 */
class XlsxWriter
{
    private const EMU_PER_PIXEL = 9525;

    private const STYLE_HEADER = 1;

    private const STYLE_CELL = 2;

    private const STYLE_TEXT = 3;

    /** @var array<int, array{header:string, width:float, text:bool}> */
    private array $columns = [];

    /** @var resource */
    private $sheetStream;

    /** @var resource|null */
    private $drawingStream = null;

    private string $sheetTemp;

    private ?string $drawingTemp = null;

    private int $rowCount = 0;

    private int $imageCount = 0;

    /** @var array<string, string> zip entry => image bytes */
    private array $media = [];

    private bool $closed = false;

    /** @var array<int, array{name:string, widths:array<int, float>, rows:array<int, array<int, string>>}> */
    private array $extraSheets = [];

    /** @var array<int, array{column:int, source:string, count:int, title:string, error:string, lastRow:int}> */
    private array $listValidations = [];

    /** Folder where finished thumbnails are kept between exports, if any. */
    private ?string $thumbnailCache = null;

    /**
     * @param  int  $imageSize  the largest side, in pixels, of embedded pictures
     */
    public function __construct(
        private string $path,
        private string $sheetName = 'Sheet1',
        private int $imageSize = 72,
    ) {
        $this->sheetName = self::safeSheetName($sheetName);
        $this->sheetTemp = $this->tempFile();
        $this->sheetStream = fopen($this->sheetTemp, 'w');
    }

    /**
     * Keep each finished thumbnail in $directory, keyed by the source file's
     * path, size and modification time, so the next export reuses it instead
     * of decoding the full photo again.
     */
    public function cacheThumbnailsIn(string $directory): static
    {
        if (is_dir($directory) || @mkdir($directory, 0775, true)) {
            $this->thumbnailCache = rtrim($directory, '/');
        }

        return $this;
    }

    /**
     * Declare the columns and write the header row.
     *
     * @param  array<int, array{header:string, width?:float, text?:bool}>  $columns
     */
    public function setColumns(array $columns): void
    {
        if ($this->rowCount > 0) {
            throw new RuntimeException('Columns must be set before any row is written.');
        }

        $this->columns = array_values(array_map(fn (array $column): array => [
            'header' => (string) $column['header'],
            'width' => (float) ($column['width'] ?? 16),
            'text' => (bool) ($column['text'] ?? false),
        ], $columns));

        $this->rowCount = 1;
        $cells = '';
        foreach ($this->columns as $index => $column) {
            $cells .= $this->stringCell($index, 1, $column['header'], self::STYLE_HEADER);
        }

        fwrite($this->sheetStream, '<row r="1" ht="22" customHeight="1">'.$cells.'</row>');
    }

    /**
     * @param  array<int, scalar|null>  $values
     * @param  array<int, string>  $images  column index => absolute path of a picture
     */
    public function addRow(array $values, array $images = []): void
    {
        $rowNumber = ++$this->rowCount;
        $placed = false;

        foreach ($images as $columnIndex => $imagePath) {
            $placed = $this->placeImage((int) $columnIndex, $rowNumber, $imagePath) || $placed;
        }

        $cells = '';
        foreach (array_values($values) as $index => $value) {
            if ($value === null || $value === '') {
                continue;
            }

            $style = ($this->columns[$index]['text'] ?? false) ? self::STYLE_TEXT : self::STYLE_CELL;

            if ((is_int($value) || is_float($value)) && ! ($this->columns[$index]['text'] ?? false)) {
                $cells .= '<c r="'.self::cellRef($index, $rowNumber).'" s="'.self::STYLE_CELL.'"><v>'.$value.'</v></c>';
            } else {
                $cells .= $this->stringCell($index, $rowNumber, is_bool($value) ? ($value ? 'Yes' : 'No') : (string) $value, $style);
            }
        }

        $height = $placed ? ' ht="'.round(($this->imageSize + 8) * 0.75, 2).'" customHeight="1"' : '';
        fwrite($this->sheetStream, '<row r="'.$rowNumber.'"'.$height.'>'.$cells.'</row>');
    }

    /**
     * A small text-only sheet after the main one, such as instructions or a
     * list of allowed values. Its first row is styled as a header. Readers
     * that import only the first sheet ignore it.
     *
     * @param  array<int, float>  $widths  column widths
     * @param  array<int, array<int, string>>  $rows
     */
    public function addInfoSheet(string $name, array $widths, array $rows): static
    {
        $this->extraSheets[] = ['name' => self::safeSheetName($name), 'widths' => $widths, 'rows' => $rows];

        return $this;
    }

    /**
     * Turn a main-sheet column into a dropdown whose choices are column A
     * (from row 2) of another sheet added with addInfoSheet(). Excel refuses
     * any value typed in that is not on the list.
     */
    public function addListValidation(int $columnIndex, string $sourceSheet, int $count, string $errorTitle, string $error, int $lastRow = 2000): static
    {
        if ($count > 0) {
            $this->listValidations[] = [
                'column' => $columnIndex,
                'source' => self::safeSheetName($sourceSheet),
                'count' => $count,
                'title' => $errorTitle,
                'error' => $error,
                'lastRow' => max(2, $lastRow),
            ];
        }

        return $this;
    }

    public function rowCount(): int
    {
        return max(0, $this->rowCount - 1);
    }

    public function close(): void
    {
        if ($this->closed) {
            return;
        }
        $this->closed = true;
        fclose($this->sheetStream);

        if ($this->drawingStream) {
            fclose($this->drawingStream);
        }

        $zip = new ZipArchive;
        if ($zip->open($this->path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the spreadsheet file.');
        }

        $hasDrawing = $this->imageCount > 0;

        $zip->addFromString('[Content_Types].xml', $this->contentTypes($hasDrawing));
        $zip->addFromString('_rels/.rels', $this->relationships([
            ['rId1', 'officeDocument', 'xl/workbook.xml'],
        ]));
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $workbookRelations = [
            ['rId1', 'worksheet', 'worksheets/sheet1.xml'],
            ['rId2', 'styles', 'styles.xml'],
        ];
        foreach ($this->extraSheets as $i => $extra) {
            $workbookRelations[] = ['rId'.($i + 3), 'worksheet', 'worksheets/sheet'.($i + 2).'.xml'];
            $zip->addFromString('xl/worksheets/sheet'.($i + 2).'.xml', $this->infoSheet($extra));
        }
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relationships($workbookRelations));
        $zip->addFromString('xl/styles.xml', $this->styles());

        $sheetFile = $this->tempFile();
        $this->writeSheet($sheetFile, $hasDrawing);
        $zip->addFile($sheetFile, 'xl/worksheets/sheet1.xml');

        $drawingFile = null;
        if ($hasDrawing) {
            $zip->addFromString('xl/worksheets/_rels/sheet1.xml.rels', $this->relationships([
                ['rId1', 'drawing', '../drawings/drawing1.xml'],
            ]));

            $drawingFile = $this->tempFile();
            $out = fopen($drawingFile, 'w');
            fwrite($out, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing"'
                .' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
                .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">');
            $in = fopen($this->drawingTemp, 'r');
            stream_copy_to_stream($in, $out);
            fclose($in);
            fwrite($out, '</xdr:wsDr>');
            fclose($out);
            $zip->addFile($drawingFile, 'xl/drawings/drawing1.xml');

            $relations = [];
            foreach (array_keys($this->media) as $i => $entry) {
                $relations[] = ['rId'.($i + 1), 'image', '../media/'.basename($entry)];
            }
            $zip->addFromString('xl/drawings/_rels/drawing1.xml.rels', $this->relationships($relations));

            foreach ($this->media as $entry => $bytes) {
                $zip->addFromString($entry, $bytes);
            }
        }

        $zip->close();

        foreach (array_filter([$this->sheetTemp, $this->drawingTemp, $sheetFile, $drawingFile]) as $temp) {
            @unlink($temp);
        }
        $this->media = [];
    }

    public function __destruct()
    {
        if (! $this->closed) {
            @fclose($this->sheetStream);
            if ($this->drawingStream) {
                @fclose($this->drawingStream);
            }
            @unlink($this->sheetTemp);
            if ($this->drawingTemp) {
                @unlink($this->drawingTemp);
            }
        }
    }

    public static function columnLetter(int $index): string
    {
        $letters = '';
        $index++;
        while ($index > 0) {
            $mod = ($index - 1) % 26;
            $letters = chr(65 + $mod).$letters;
            $index = intdiv($index - 1, 26);
        }

        return $letters;
    }

    public static function cellRef(int $columnIndex, int $rowNumber): string
    {
        return self::columnLetter($columnIndex).$rowNumber;
    }

    public static function escape(string $value): string
    {
        if (! mb_check_encoding($value, 'UTF-8')) {
            $value = mb_convert_encoding($value, 'UTF-8', 'ISO-8859-1');
        }

        $value = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function stringCell(int $index, int $rowNumber, string $value, int $style): string
    {
        $value = mb_substr($value, 0, 32767);

        return '<c r="'.self::cellRef($index, $rowNumber).'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'
            .self::escape($value).'</t></is></c>';
    }

    private function placeImage(int $columnIndex, int $rowNumber, string $imagePath): bool
    {
        $image = $this->thumbnail($imagePath);
        if (! $image) {
            return false;
        }

        $this->imageCount++;
        $entry = 'xl/media/image'.$this->imageCount.'.'.$image['ext'];
        $this->media[$entry] = $image['bytes'];

        if (! $this->drawingStream) {
            $this->drawingTemp = $this->tempFile();
            $this->drawingStream = fopen($this->drawingTemp, 'w');
        }

        $cx = $image['width'] * self::EMU_PER_PIXEL;
        $cy = $image['height'] * self::EMU_PER_PIXEL;
        $offset = 4 * self::EMU_PER_PIXEL;
        $id = $this->imageCount + 1;

        fwrite($this->drawingStream,
            '<xdr:oneCellAnchor>'
            .'<xdr:from><xdr:col>'.$columnIndex.'</xdr:col><xdr:colOff>'.$offset.'</xdr:colOff>'
            .'<xdr:row>'.($rowNumber - 1).'</xdr:row><xdr:rowOff>'.$offset.'</xdr:rowOff></xdr:from>'
            .'<xdr:ext cx="'.$cx.'" cy="'.$cy.'"/>'
            .'<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="'.$id.'" name="Picture '.$this->imageCount.'"/>'
            .'<xdr:cNvPicPr><a:picLocks noChangeAspect="1"/></xdr:cNvPicPr></xdr:nvPicPr>'
            .'<xdr:blipFill><a:blip r:embed="rId'.$this->imageCount.'"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
            .'<xdr:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="'.$cx.'" cy="'.$cy.'"/></a:xfrm>'
            .'<a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic>'
            .'<xdr:clientData/></xdr:oneCellAnchor>'
        );

        return true;
    }

    /**
     * Shrink a picture to fit the cell. Falls back to the original bytes for
     * formats Excel shows natively when gd cannot read the file.
     *
     * @return array{bytes:string, ext:string, width:int, height:int}|null
     */
    private function thumbnail(string $path): ?array
    {
        if (! is_file($path) || ! is_readable($path) || filesize($path) === 0 || filesize($path) > 15 * 1024 * 1024) {
            return null;
        }

        $cacheKey = $this->thumbnailCache
            ? $this->thumbnailCache.'/'.sha1($path.'|'.filesize($path).'|'.filemtime($path).'|'.$this->imageSize)
            : null;
        foreach ($cacheKey ? ['jpeg', 'png'] : [] as $ext) {
            if (is_file($cacheKey.'.'.$ext) && ($size = @getimagesize($cacheKey.'.'.$ext))) {
                return ['bytes' => (string) file_get_contents($cacheKey.'.'.$ext), 'ext' => $ext, 'width' => $size[0], 'height' => $size[1]];
            }
        }

        $thumbnail = $this->makeThumbnail($path);
        if ($thumbnail && $cacheKey && $thumbnail['resized']) {
            @file_put_contents($cacheKey.'.'.$thumbnail['ext'], $thumbnail['bytes'], LOCK_EX);
        }

        return $thumbnail;
    }

    private function makeThumbnail(string $path): ?array
    {
        $raw = file_get_contents($path);
        $info = @getimagesizefromstring($raw);
        if (! $info || $info[0] < 1 || $info[1] < 1) {
            return null;
        }

        [$width, $height] = $this->fit($info[0], $info[1]);

        if (function_exists('imagecreatefromstring') && ($source = @imagecreatefromstring($raw))) {
            $canvas = imagecreatetruecolor($width, $height);
            $keepAlpha = in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true);

            if ($keepAlpha) {
                imagealphablending($canvas, false);
                imagesavealpha($canvas, true);
                imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 0, 0, 0, 127));
            }

            // Smoothing a full-size photo straight down to a thumbnail is
            // slow; a quick rough shrink to a few times the final size first
            // makes the smooth pass cheap and looks the same at this size.
            [$srcW, $srcH] = [$info[0], $info[1]];
            if (max($srcW, $srcH) > $this->imageSize * 6) {
                $midScale = ($this->imageSize * 3) / max($srcW, $srcH);
                $mid = imagecreatetruecolor(max(1, (int) round($srcW * $midScale)), max(1, (int) round($srcH * $midScale)));
                if ($keepAlpha) {
                    imagealphablending($mid, false);
                    imagesavealpha($mid, true);
                }
                imagecopyresized($mid, $source, 0, 0, 0, 0, imagesx($mid), imagesy($mid), $srcW, $srcH);
                imagedestroy($source);
                $source = $mid;
                [$srcW, $srcH] = [imagesx($mid), imagesy($mid)];
            }

            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $width, $height, $srcW, $srcH);

            ob_start();
            $keepAlpha ? imagepng($canvas, null, 6) : imagejpeg($canvas, null, 85);
            $bytes = (string) ob_get_clean();
            imagedestroy($canvas);
            imagedestroy($source);

            return ['bytes' => $bytes, 'ext' => $keepAlpha ? 'png' : 'jpeg', 'width' => $width, 'height' => $height, 'resized' => true];
        }

        $ext = match ($info[2]) {
            IMAGETYPE_PNG => 'png',
            IMAGETYPE_JPEG => 'jpeg',
            IMAGETYPE_GIF => 'gif',
            default => null,
        };

        return $ext ? ['bytes' => $raw, 'ext' => $ext, 'width' => $width, 'height' => $height, 'resized' => false] : null;
    }

    /**
     * @return array{0:int, 1:int}
     */
    private function fit(int $width, int $height): array
    {
        $scale = min(1, $this->imageSize / max($width, $height));

        return [max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale))];
    }

    private function writeSheet(string $file, bool $hasDrawing): void
    {
        $out = fopen($file, 'w');
        $lastColumn = self::columnLetter(max(0, count($this->columns) - 1));
        $lastRow = max(1, $this->rowCount);

        $cols = '';
        foreach ($this->columns as $index => $column) {
            $n = $index + 1;
            $style = $column['text'] ? ' style="'.self::STYLE_TEXT.'"' : '';
            $cols .= '<col min="'.$n.'" max="'.$n.'" width="'.$column['width'].'" customWidth="1"'.$style.'/>';
        }

        fwrite($out, '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<dimension ref="A1:'.$lastColumn.$lastRow.'"/>'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .($cols !== '' ? '<cols>'.$cols.'</cols>' : '')
            .'<sheetData>');

        $in = fopen($this->sheetTemp, 'r');
        stream_copy_to_stream($in, $out);
        fclose($in);

        fwrite($out, '</sheetData>');
        if ($this->columns !== []) {
            fwrite($out, '<autoFilter ref="A1:'.$lastColumn.$lastRow.'"/>');
        }
        if ($this->listValidations !== []) {
            fwrite($out, '<dataValidations count="'.count($this->listValidations).'">');
            foreach ($this->listValidations as $v) {
                $letter = self::columnLetter($v['column']);
                $sheet = "'".str_replace("'", "''", $v['source'])."'";
                fwrite($out, '<dataValidation type="list" allowBlank="1" showInputMessage="1" showErrorMessage="1" errorStyle="stop"'
                    .' errorTitle="'.self::escape(mb_substr($v['title'], 0, 32)).'" error="'.self::escape(mb_substr($v['error'], 0, 255)).'"'
                    .' sqref="'.$letter.'2:'.$letter.$v['lastRow'].'">'
                    .'<formula1>'.htmlspecialchars($sheet.'!$A$2:$A$'.($v['count'] + 1), ENT_NOQUOTES | ENT_XML1, 'UTF-8').'</formula1>'
                    .'</dataValidation>');
            }
            fwrite($out, '</dataValidations>');
        }
        if ($hasDrawing) {
            fwrite($out, '<drawing r:id="rId1"/>');
        }
        fwrite($out, '</worksheet>');
        fclose($out);
    }

    /**
     * @param  array{name:string, widths:array<int, float>, rows:array<int, array<int, string>>}  $sheet
     */
    private function infoSheet(array $sheet): string
    {
        $cols = '';
        foreach ($sheet['widths'] as $index => $width) {
            $cols .= '<col min="'.($index + 1).'" max="'.($index + 1).'" width="'.(float) $width.'" customWidth="1"/>';
        }

        $rows = '';
        foreach (array_values($sheet['rows']) as $r => $values) {
            $rowNumber = $r + 1;
            $cells = '';
            foreach (array_values($values) as $c => $value) {
                $cells .= $this->stringCell($c, $rowNumber, (string) $value, $r === 0 ? self::STYLE_HEADER : self::STYLE_CELL);
            }
            $rows .= '<row r="'.$rowNumber.'">'.$cells.'</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetFormatPr defaultRowHeight="15"/>'
            .($cols !== '' ? '<cols>'.$cols.'</cols>' : '')
            .'<sheetData>'.$rows.'</sheetData>'
            .'</worksheet>';
    }

    private function workbook(): string
    {
        $defined = '';
        if ($this->columns !== []) {
            $range = "'".str_replace("'", "''", $this->sheetName)."'!\$A\$1:\$"
                .self::columnLetter(count($this->columns) - 1).'$'.max(1, $this->rowCount);
            $defined = '<definedNames><definedName name="_xlnm._FilterDatabase" localSheetId="0" hidden="1">'
                .self::escape($range).'</definedName></definedNames>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"'
            .' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::escape($this->sheetName).'" sheetId="1" r:id="rId1"/>'
            .implode('', array_map(
                fn (array $extra, int $i) => '<sheet name="'.self::escape($extra['name']).'" sheetId="'.($i + 2).'" r:id="rId'.($i + 3).'"/>',
                $this->extraSheets,
                array_keys($this->extraSheets)
            ))
            .'</sheets>'
            .$defined
            .'</workbook>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/><family val="2"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/><family val="2"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF047857"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'<xf numFmtId="49" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';
    }

    private function contentTypes(bool $hasDrawing): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Default Extension="png" ContentType="image/png"/>'
            .'<Default Extension="jpeg" ContentType="image/jpeg"/>'
            .'<Default Extension="gif" ContentType="image/gif"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .implode('', array_map(
                fn (int $i) => '<Override PartName="/xl/worksheets/sheet'.($i + 2).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>',
                array_keys($this->extraSheets)
            ))
            .($hasDrawing ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '')
            .'</Types>';
    }

    /**
     * @param  array<int, array{0:string, 1:string, 2:string}>  $relations
     */
    private function relationships(array $relations): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';

        foreach ($relations as [$id, $type, $target]) {
            $xml .= '<Relationship Id="'.$id.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/'.$type.'" Target="'.self::escape($target).'"/>';
        }

        return $xml.'</Relationships>';
    }

    private function tempFile(): string
    {
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        if ($file === false) {
            throw new RuntimeException('Could not create a temporary file for the spreadsheet.');
        }

        return $file;
    }

    private static function safeSheetName(string $name): string
    {
        $name = trim(str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name));

        return mb_substr($name !== '' ? $name : 'Sheet1', 0, 31);
    }
}
