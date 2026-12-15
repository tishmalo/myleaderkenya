<?php

namespace App\Support\Spreadsheet;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Generator;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Reads the first sheet of an Excel (.xlsx) workbook, or a CSV file, row by
 * row. For workbooks it also returns the pictures anchored to each row.
 */
class SpreadsheetReader
{
    private const NS_MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const NS_REL = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

    private const NS_PKG_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';

    private const NS_XDR = 'http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing';

    private const NS_A = 'http://schemas.openxmlformats.org/drawingml/2006/main';

    private ?ZipArchive $zip = null;

    private ?string $sheetPath = null;

    /** @var array<int, string> */
    private array $sharedStrings = [];

    private function __construct(private string $path, private bool $isXlsx) {}

    public static function open(string $path): self
    {
        if (! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('Could not read the uploaded file.');
        }

        $handle = fopen($path, 'rb');
        $signature = (string) fread($handle, 4);
        fclose($handle);

        $reader = new self($path, $signature === "PK\x03\x04");

        if ($reader->isXlsx) {
            $reader->openWorkbook();
        }

        return $reader;
    }

    public function isXlsx(): bool
    {
        return $this->isXlsx;
    }

    /**
     * Rows keyed by their 1-based row number; each row is a list of cell
     * values keyed by 0-based column index.
     *
     * @return Generator<int, array<int, string>>
     */
    public function rows(): Generator
    {
        return $this->isXlsx ? $this->xlsxRows() : $this->csvRows();
    }

    /**
     * Pictures in the sheet, keyed by 1-based row number.
     *
     * @return array<int, array<int, array{column:int, bytes:string, extension:string}>>
     */
    public function images(): array
    {
        if (! $this->isXlsx) {
            return [];
        }

        $drawingPath = $this->relatedPart($this->sheetPath, 'drawing');
        if (! $drawingPath) {
            return [];
        }

        $drawingXml = $this->zip->getFromName($drawingPath);
        if ($drawingXml === false) {
            return [];
        }

        $targets = $this->relationshipTargets($drawingPath);
        $dom = $this->loadXml($drawingXml);
        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('xdr', self::NS_XDR);
        $xpath->registerNamespace('a', self::NS_A);
        $xpath->registerNamespace('r', self::NS_REL);

        $images = [];
        foreach ($xpath->query('//xdr:twoCellAnchor|//xdr:oneCellAnchor') as $anchor) {
            $row = $xpath->query('xdr:from/xdr:row', $anchor)->item(0);
            $col = $xpath->query('xdr:from/xdr:col', $anchor)->item(0);
            $blip = $xpath->query('.//a:blip', $anchor)->item(0);

            if (! $row || ! $col || ! $blip instanceof DOMElement) {
                continue;
            }

            $target = $targets[$blip->getAttributeNS(self::NS_REL, 'embed')] ?? null;
            $bytes = $target ? $this->zip->getFromName($target) : false;
            if ($bytes === false || $bytes === '') {
                continue;
            }

            $images[(int) $row->textContent + 1][] = [
                'column' => (int) $col->textContent,
                'bytes' => $bytes,
                'extension' => strtolower(pathinfo($target, PATHINFO_EXTENSION)),
            ];
        }

        return $images;
    }

    public function __destruct()
    {
        $this->zip?->close();
    }

    public static function columnIndex(string $letters): int
    {
        $index = 0;
        foreach (str_split(strtoupper($letters)) as $char) {
            $index = $index * 26 + (ord($char) - 64);
        }

        return $index - 1;
    }

    /**
     * @return Generator<int, array<int, string>>
     */
    private function csvRows(): Generator
    {
        $handle = fopen($this->path, 'r');
        $rowNumber = 0;

        try {
            while (($data = fgetcsv($handle, null, ',', '"', '')) !== false) {
                $rowNumber++;
                if ($rowNumber === 1 && isset($data[0])) {
                    $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]);
                }

                yield $rowNumber => array_map(fn ($value) => trim((string) $value), $data);
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return Generator<int, array<int, string>>
     */
    private function xlsxRows(): Generator
    {
        $reader = new XMLReader;
        $xml = $this->zip->getFromName($this->sheetPath);
        if ($xml === false || ! $reader->XML($xml, null, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('The workbook sheet could not be read.');
        }
        unset($xml);

        $rowNumber = 0;
        $cells = null;
        $nextColumn = 0;

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'row') {
                $rowNumber = (int) ($reader->getAttribute('r') ?: $rowNumber + 1);
                $cells = [];
                $nextColumn = 0;

                if ($reader->isEmptyElement) {
                    yield $rowNumber => [];
                    $cells = null;
                }

                continue;
            }

            if ($reader->nodeType === XMLReader::ELEMENT && $reader->localName === 'c' && $cells !== null) {
                $ref = (string) $reader->getAttribute('r');
                $column = preg_match('/^([A-Z]+)/i', $ref, $m) ? self::columnIndex($m[1]) : $nextColumn;
                $nextColumn = $column + 1;
                $type = (string) $reader->getAttribute('t');
                $node = $reader->expand();

                $cells[$column] = $node instanceof DOMElement ? $this->cellValue($node, $type) : '';

                continue;
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT && $reader->localName === 'row' && $cells !== null) {
                yield $rowNumber => $cells;
                $cells = null;
            }
        }

        $reader->close();
    }

    private function cellValue(DOMElement $cell, string $type): string
    {
        if ($type === 'inlineStr') {
            $text = '';
            foreach ($cell->getElementsByTagName('t') as $t) {
                if ($t->parentNode?->localName !== 'rPh') {
                    $text .= $t->textContent;
                }
            }

            return trim($text);
        }

        $v = $cell->getElementsByTagName('v')->item(0)?->textContent;
        if ($v === null) {
            return '';
        }

        return match ($type) {
            's' => trim($this->sharedStrings[(int) $v] ?? ''),
            'b' => $v === '1' ? '1' : '0',
            'str', 'e' => trim($v),
            default => $this->numberText($v),
        };
    }

    /**
     * Keeps whole numbers (phone numbers, IDs) free of exponents and decimals.
     */
    private function numberText(string $value): string
    {
        $value = trim($value);
        if (is_numeric($value) && (float) $value == floor((float) $value) && abs((float) $value) < 1e15) {
            return sprintf('%.0f', (float) $value);
        }

        return $value;
    }

    private function openWorkbook(): void
    {
        $zip = new ZipArchive;
        if ($zip->open($this->path, ZipArchive::RDONLY) !== true) {
            throw new RuntimeException('The uploaded Excel file could not be opened.');
        }
        $this->zip = $zip;

        $workbookPath = $this->relatedPart('', 'officeDocument') ?? 'xl/workbook.xml';
        $workbookXml = $zip->getFromName($workbookPath);
        if ($workbookXml === false) {
            throw new RuntimeException('The uploaded file is not a valid Excel workbook.');
        }

        $dom = $this->loadXml($workbookXml);
        $sheet = $dom->getElementsByTagNameNS(self::NS_MAIN, 'sheet')->item(0);
        $relationId = $sheet instanceof DOMElement ? $sheet->getAttributeNS(self::NS_REL, 'id') : '';
        $targets = $this->relationshipTargets($workbookPath);
        $this->sheetPath = $targets[$relationId] ?? 'xl/worksheets/sheet1.xml';

        if ($zip->locateName($this->sheetPath) === false) {
            throw new RuntimeException('The uploaded workbook has no readable sheet.');
        }

        $sharedPath = $this->relatedPart($workbookPath, 'sharedStrings');
        $sharedXml = $sharedPath ? $zip->getFromName($sharedPath) : false;
        if ($sharedXml !== false) {
            foreach ($this->loadXml($sharedXml)->getElementsByTagNameNS(self::NS_MAIN, 'si') as $si) {
                $text = '';
                foreach ($si->getElementsByTagNameNS(self::NS_MAIN, 't') as $t) {
                    if ($t->parentNode?->localName !== 'rPh') {
                        $text .= $t->textContent;
                    }
                }
                $this->sharedStrings[] = $text;
            }
        }
    }

    /**
     * The first part related to $part with the given relationship type.
     */
    private function relatedPart(string $part, string $type): ?string
    {
        foreach ($this->relationships($part) as $relation) {
            if (str_ends_with($relation['type'], '/'.$type)) {
                return $relation['target'];
            }
        }

        return null;
    }

    /**
     * @return array<string, string> relationship id => zip entry
     */
    private function relationshipTargets(string $part): array
    {
        $targets = [];
        foreach ($this->relationships($part) as $relation) {
            $targets[$relation['id']] = $relation['target'];
        }

        return $targets;
    }

    /**
     * @return array<int, array{id:string, type:string, target:string}>
     */
    private function relationships(string $part): array
    {
        $dir = $part === '' ? '' : (str_contains($part, '/') ? dirname($part) : '');
        $relsPath = ($dir !== '' ? $dir.'/' : '').'_rels/'.($part === '' ? '' : basename($part)).'.rels';
        $xml = $this->zip->getFromName($relsPath);
        if ($xml === false) {
            return [];
        }

        $relations = [];
        foreach ($this->loadXml($xml)->getElementsByTagNameNS(self::NS_PKG_REL, 'Relationship') as $rel) {
            if ($rel->getAttribute('TargetMode') === 'External') {
                continue;
            }

            $relations[] = [
                'id' => $rel->getAttribute('Id'),
                'type' => $rel->getAttribute('Type'),
                'target' => $this->resolvePath($dir, $rel->getAttribute('Target')),
            ];
        }

        return $relations;
    }

    private function resolvePath(string $baseDir, string $target): string
    {
        $path = str_starts_with($target, '/') ? ltrim($target, '/') : ($baseDir !== '' ? $baseDir.'/' : '').$target;

        $parts = [];
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                array_pop($parts);
            } elseif ($segment !== '.' && $segment !== '') {
                $parts[] = $segment;
            }
        }

        return implode('/', $parts);
    }

    private function loadXml(string $xml): DOMDocument
    {
        $dom = new DOMDocument;
        if (! $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT)) {
            throw new RuntimeException('The uploaded Excel file is damaged.');
        }

        return $dom;
    }
}
