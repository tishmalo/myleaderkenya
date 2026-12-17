<?php

namespace Tests\Feature;

use App\Jobs\ExportCandidates;
use App\Jobs\ImportCandidates;
use App\Models\Candidate;
use App\Models\CandidateClaimRequest;
use App\Models\CandidateTransferRun;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Services\Admin\CandidateService;
use App\Support\Spreadsheet\SpreadsheetReader;
use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Aspirant Excel import/export: added-by and claim columns, embedded profile
 * pictures, the claimed accounts download and the location filter.
 */
class CandidateSpreadsheetTransferTest extends TestCase
{
    use RefreshDatabase;

    private ?User $admin = null;

    protected function tearDown(): void
    {
        foreach (glob(sys_get_temp_dir().'/mlk-test-*') ?: [] as $file) {
            @unlink($file);
        }

        parent::tearDown();
    }

    private function admin(): User
    {
        return $this->admin ??= User::factory()->create([
            'name' => 'Root Operator',
            'role' => 'admin',
            'role_id' => Role::idFor(Role::SUPERADMIN),
        ]);
    }

    private function position(string $name = 'Governor'): Position
    {
        return Position::firstOrCreate(['name' => $name], ['description' => $name]);
    }

    private function candidate(array $attributes = []): Candidate
    {
        return Candidate::create(array_merge([
            'name' => 'Jane Doe',
            'position_id' => $this->position()->id,
            'country' => 'Kenya',
            'county' => 'Nairobi',
            'approval_status' => 'approved',
        ], $attributes));
    }

    private function tempPath(string $suffix = '.xlsx'): string
    {
        return sys_get_temp_dir().'/mlk-test-'.uniqid().$suffix;
    }

    private function jpeg(): string
    {
        $path = $this->tempPath('.jpg');
        $image = imagecreatetruecolor(120, 160);
        imagefill($image, 0, 0, imagecolorallocate($image, 190, 20, 20));
        imagejpeg($image, $path);
        imagedestroy($image);

        return $path;
    }

    /**
     * @return array{rows: array<int, array<int, string>>, images: array<int, mixed>}
     */
    private function readWorkbook(string $path): array
    {
        $reader = SpreadsheetReader::open($path);
        $rows = iterator_to_array($reader->rows());

        return ['rows' => $rows, 'images' => $reader->images()];
    }

    /**
     * @return array<string, string> header => value for one data row
     */
    private function rowFor(array $rows, string $name): array
    {
        $headers = $rows[1];
        $nameColumn = array_search('Name', $headers, true);
        foreach ($rows as $number => $row) {
            if ($number > 1 && ($row[$nameColumn] ?? null) === $name) {
                $assoc = [];
                foreach ($headers as $i => $header) {
                    $assoc[$header] = $row[$i] ?? '';
                }

                return $assoc;
            }
        }

        $this->fail("No exported row for {$name}.");
    }

    public function test_export_includes_added_by_claim_columns_and_profile_pictures(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('public')->put('candidates/jane.jpg', file_get_contents($this->jpeg()));

        $owner = User::factory()->create(['name' => 'Jane Account', 'email' => 'jane.account@example.com']);

        // The auditing package stays silent in the console unless told otherwise.
        config(['audit.console' => true]);

        $this->actingAs($this->admin());
        $this->candidate(['name' => 'Jane Doe', 'profile_picture' => 'candidates/jane.jpg', 'user_id' => $owner->id, 'claimed_at' => now()]);
        $claimedByRequest = $this->candidate(['name' => 'Peter Kamau']);
        $this->candidate(['name' => 'Unclaimed Person']);

        $claimant = User::factory()->create(['name' => 'Peter Claimant', 'email' => 'peter@example.com']);
        CandidateClaimRequest::create([
            'candidate_id' => $claimedByRequest->id,
            'user_id' => $claimant->id,
            'relationship' => 'aspirant',
            'name' => 'Peter Claimant',
            'email' => 'peter@example.com',
            'password' => bcrypt('secret-password'),
            'status' => 'approved',
            'reviewed_at' => now(),
        ]);

        $result = app(CandidateService::class)->exportCandidatesToXlsx([], 'aspirants.xlsx');

        $this->assertSame(3, $result['count']);
        $this->assertStringEndsWith('.xlsx', $result['path']);

        $book = $this->readWorkbook(Storage::disk('local')->path($result['path']));
        $headers = $book['rows'][1];

        foreach (['Photo', 'Added By', 'Is Claimed', 'Claimed By', 'Claimed By Email', 'Claimed At'] as $column) {
            $this->assertContains($column, $headers);
        }

        $jane = $this->rowFor($book['rows'], 'Jane Doe');
        $this->assertSame('Root Operator', $jane['Added By']);
        $this->assertSame('Yes', $jane['Is Claimed']);
        $this->assertSame('Jane Account', $jane['Claimed By']);
        $this->assertSame('jane.account@example.com', $jane['Claimed By Email']);

        $peter = $this->rowFor($book['rows'], 'Peter Kamau');
        $this->assertSame('Yes', $peter['Is Claimed']);
        $this->assertSame('Peter Claimant', $peter['Claimed By']);

        $unclaimed = $this->rowFor($book['rows'], 'Unclaimed Person');
        $this->assertSame('No', $unclaimed['Is Claimed']);
        $this->assertSame('', $unclaimed['Claimed By']);

        $this->assertCount(1, $book['images']);
        $janeRow = array_search('Jane Doe', array_map(fn ($row) => $row[2] ?? null, $book['rows']), true);
        $this->assertArrayHasKey($janeRow, $book['images']);
        $this->assertSame(0, $book['images'][$janeRow][0]['column']);
    }

    public function test_the_export_job_produces_an_excel_download(): void
    {
        Storage::fake('local');
        $this->candidate();

        $run = CandidateTransferRun::create(['type' => 'export', 'status' => 'pending', 'filters' => []]);
        (new ExportCandidates($run->id))->handle(app(CandidateService::class));

        $run->refresh();
        $this->assertSame('complete', $run->status);
        $this->assertSame(1, $run->exported_count);
        $this->assertStringEndsWith('.xlsx', $run->download_name);

        $response = $this->actingAs($this->admin())
            ->get(route('candidates.export.download', $run))
            ->assertOk();

        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('content-disposition'));
    }

    public function test_claimed_accounts_download_is_queued_for_every_claimed_aspirant(): void
    {
        Queue::fake();

        $this->actingAs($this->admin())
            ->post(route('candidates.export.claimed'))
            ->assertRedirect();

        $run = CandidateTransferRun::query()->sole();
        $this->assertSame(['account_claim' => 'claimed'], $run->filters);
        $this->assertStringStartsWith('claimed-aspirant-accounts-', $run->download_name);

        Queue::assertPushed(ExportCandidates::class);
    }

    public function test_claimed_filter_keeps_only_claimed_aspirants(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $this->candidate(['name' => 'Has Account', 'user_id' => $owner->id]);
        $this->candidate(['name' => 'No Account']);

        $result = app(CandidateService::class)->exportCandidatesToXlsx(['account_claim' => 'claimed'], 'claimed.xlsx');
        $names = array_map(fn ($row) => $row[2] ?? null, $this->readWorkbook(Storage::disk('local')->path($result['path']))['rows']);

        $this->assertSame(1, $result['count']);
        $this->assertContains('Has Account', $names);
        $this->assertNotContains('No Account', $names);
    }

    public function test_excel_import_creates_aspirants_with_their_pictures(): void
    {
        Storage::fake('public');
        $this->position('Governor');
        $this->position('MCA');

        $path = $this->tempPath();
        $writer = new XlsxWriter($path, 'Aspirants');
        $writer->setColumns(array_map(fn ($h) => ['header' => $h], ['Photo', 'Name', 'Phone', 'Position', 'County', 'Constituency', 'Ward', 'Is Claimed']));
        $writer->addRow([null, 'Grace Akinyi', 712345678, 'Governor', 'Kisumu', '', '', 'No'], [0 => $this->jpeg()]);
        $writer->addRow([null, 'Ward Rep', '0700000000', 'MCA', 'Kisumu', 'Kisumu Central', 'Market Milimani']);
        $writer->addRow([null, '', '', 'Governor', '', '', '', '']);
        $writer->addRow([null, 'Missing Ward', '', 'MCA', 'Kisumu', 'Kisumu Central', '', '']);
        $writer->close();

        $result = app(CandidateService::class)->importCandidatesFromFile($path);

        $this->assertSame(2, $result['imported']);
        $this->assertCount(2, $result['errors']);
        $this->assertStringContainsString('Row 4', $result['errors'][0]);
        $this->assertStringContainsString('Row 5', $result['errors'][1]);

        $grace = Candidate::where('name', 'Grace Akinyi')->sole();
        $this->assertSame('0712345678', $grace->phone);
        $this->assertSame('Kisumu', $grace->county);
        $this->assertTrue((bool) $grace->is_imported);
        $this->assertNotNull($grace->profile_picture);
        Storage::disk('public')->assertExists($grace->profile_picture);

        $this->assertSame('Market Milimani', Candidate::where('name', 'Ward Rep')->value('ward'));
        $this->assertNull(Candidate::where('name', 'Ward Rep')->value('profile_picture'));
    }

    public function test_csv_import_still_works(): void
    {
        $this->position('Governor');
        $path = $this->tempPath('.csv');
        file_put_contents($path, "\xEF\xBB\xBFname,phone,position,county\nCsv Person,0711000000,Governor,Nakuru\n");

        $result = app(CandidateService::class)->importCandidatesFromFile($path);

        $this->assertSame(1, $result['imported']);
        $this->assertSame('Nakuru', Candidate::where('name', 'Csv Person')->value('county'));
    }

    public function test_an_excel_upload_is_accepted_for_import(): void
    {
        Queue::fake();
        Storage::fake('local');

        $path = $this->tempPath();
        $writer = new XlsxWriter($path);
        $writer->setColumns([['header' => 'name']]);
        $writer->close();

        $this->actingAs($this->admin())
            ->post(route('candidates.import'), [
                'file' => new UploadedFile($path, 'aspirants.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('candidates.index'));

        Queue::assertPushed(ImportCandidates::class);
    }

    public function test_the_import_template_is_an_excel_file_with_the_expected_columns(): void
    {
        $response = $this->actingAs($this->admin())
            ->get(route('candidates.import.template'))
            ->assertOk();

        $this->assertStringContainsString('aspirants_import_template.xlsx', (string) $response->headers->get('content-disposition'));

        $book = $this->readWorkbook($response->getFile()->getPathname());
        $this->assertSame(['photo', 'name', 'nick_name', 'phone', 'email', 'political_party', 'position', 'county', 'constituency', 'ward', 'about', 'photo_url'], $book['rows'][1]);
        $this->assertSame('Jane Doe', $book['rows'][2][1]);
        $this->assertSame('0712345678', $book['rows'][2][3]);
        // The example row carries an example photo in its photo cell.
        $this->assertSame(0, $book['images'][2][0]['column']);
        // Nothing on the site yet: no made-up position or party, and no empty dropdowns.
        $this->assertSame('', $book['rows'][2][5] ?? '');
        $this->assertSame('', $book['rows'][2][6] ?? '');
        $zip = new \ZipArchive;
        $zip->open($response->getFile()->getPathname());
        $this->assertStringNotContainsString('dataValidation', $zip->getFromName('xl/worksheets/sheet1.xml'));
        $zip->close();
    }

    public function test_the_template_carries_a_guide_and_the_accepted_positions_and_parties(): void
    {
        $this->position('Governor');
        $this->position('MCA');
        \App\Models\PoliticalParty::create(['name' => 'Template Test Party', 'abbreviation' => 'TTP', 'content' => 'About.', 'status' => 'published']);
        // The example row's party, as on the live site.
        \App\Models\PoliticalParty::create(['name' => 'United Democratic Alliance', 'abbreviation' => 'UDA', 'content' => 'About.', 'status' => 'published']);

        $this->actingAs($this->admin())->get(route('candidates.index'))
            ->assertSee(route('candidates.import.template'), false)
            ->assertSee('data-template-download', false);

        $response = $this->actingAs($this->admin())->get(route('candidates.import.template'))->assertOk();
        $file = $response->getFile()->getPathname();

        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($file) === true);
        $workbook = $zip->getFromName('xl/workbook.xml');
        $this->assertSame(4, substr_count($workbook, '<sheet '));
        foreach (['Aspirants', 'Guide', 'Positions', 'Parties'] as $sheet) {
            $this->assertStringContainsString('name="'.$sheet.'"', $workbook);
        }
        $positions = $zip->getFromName('xl/worksheets/sheet3.xml');
        $this->assertStringContainsString('MCA', $positions);
        $this->assertStringContainsString('Required', $positions);
        $this->assertStringContainsString('TTP', $zip->getFromName('xl/worksheets/sheet4.xml'));
        $this->assertStringContainsString('Delete the example rows', $zip->getFromName('xl/worksheets/sheet2.xml'));
        // Position and party cells are dropdowns of exactly the site's positions and parties.
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $this->assertStringContainsString('<dataValidations count="2">', $sheet);
        $this->assertStringContainsString('sqref="G2:G2000"><formula1>\'Positions\'!$A$2:$A$3</formula1>', $sheet);
        $this->assertStringContainsString('sqref="F2:F2000"><formula1>\'Parties\'!$A$2:$A$3</formula1>', $sheet);
        $this->assertLessThan(strpos($sheet, '<drawing'), strpos($sheet, '<dataValidations'));
        $zip->close();
        $book = $this->readWorkbook($file);
        $this->assertContains($book['rows'][2][5], ['Template Test Party', 'United Democratic Alliance'], 'the example party is a name from the dropdown');

        // The example rows import cleanly: the importer reads the first sheet only.
        $copy = $this->tempPath();
        copy($file, $copy);
        Storage::fake('public');
        $result = app(CandidateService::class)->importCandidatesFromFile($copy);
        $this->assertSame(2, $result['imported'], implode('; ', $result['errors']));
        $this->assertSame('Elementaita', Candidate::where('name', 'John Kamau')->value('ward'));
        // The example picture became Jane Doe's profile photo.
        $photo = Candidate::where('name', 'Jane Doe')->value('profile_picture');
        $this->assertNotNull($photo);
        Storage::disk('public')->assertExists($photo);
    }

    /**
     * A workbook as Excel 365 saves it when a picture is placed in a cell
     * (Insert > Picture > Place in Cell): the cell has vm="1" and the
     * picture is reached through metadata.xml and xl/richData.
     */
    private function inCellPictureWorkbook(string $jpeg): string
    {
        $path = $this->tempPath();
        $zip = new \ZipArchive;
        $zip->open($path, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Default Extension="jpeg" ContentType="image/jpeg"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="'.$rel.'"><sheets><sheet name="Aspirants" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sheetMetadata" Target="metadata.xml"/></Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            .'<row r="1"><c r="A1" t="inlineStr"><is><t>photo</t></is></c><c r="B1" t="inlineStr"><is><t>name</t></is></c><c r="C1" t="inlineStr"><is><t>position</t></is></c><c r="D1" t="inlineStr"><is><t>county</t></is></c></row>'
            .'<row r="2"><c r="A2" t="e" vm="1"><v>#VALUE!</v></c><c r="B2" t="inlineStr"><is><t>Cell Photo Person</t></is></c><c r="C2" t="inlineStr"><is><t>Governor</t></is></c><c r="D2" t="inlineStr"><is><t>Nairobi</t></is></c></row>'
            .'</sheetData></worksheet>');
        $zip->addFromString('xl/metadata.xml', '<?xml version="1.0"?><metadata xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:xlrd="http://schemas.microsoft.com/office/spreadsheetml/2017/richdata"><metadataTypes count="1"><metadataType name="XLRICHVALUE" minSupportedVersion="120000"/></metadataTypes><futureMetadata name="XLRICHVALUE" count="1"><bk><extLst><ext uri="{3e2802c4-a4d2-4d8b-9148-e3be6c30e623}"><xlrd:rvb i="0"/></ext></extLst></bk></futureMetadata><valueMetadata count="1"><bk><rc t="1" v="0"/></bk></valueMetadata></metadata>');
        $zip->addFromString('xl/richData/rdrichvaluestructure.xml', '<?xml version="1.0"?><rvStructures xmlns="http://schemas.microsoft.com/office/spreadsheetml/2017/richdata" count="1"><s t="_localImage"><k n="_rvRel:LocalImageIdentifier" t="i"/><k n="CalcOrigin" t="i"/></s></rvStructures>');
        $zip->addFromString('xl/richData/rdrichvalue.xml', '<?xml version="1.0"?><rvData xmlns="http://schemas.microsoft.com/office/spreadsheetml/2017/richdata" count="1"><rv s="0"><v>0</v><v>5</v></rv></rvData>');
        $zip->addFromString('xl/richData/richValueRel.xml', '<?xml version="1.0"?><richValueRels xmlns="http://schemas.microsoft.com/office/spreadsheetml/2022/richvaluerel" xmlns:r="'.$rel.'"><rel r:id="rId1"/></richValueRels>');
        $zip->addFromString('xl/richData/_rels/richValueRel.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="'.$rel.'/image" Target="../media/image1.jpeg"/></Relationships>');
        $zip->addFile($jpeg, 'xl/media/image1.jpeg');
        $zip->close();

        return $path;
    }

    public function test_a_picture_placed_in_a_cell_becomes_the_profile_photo(): void
    {
        Storage::fake('public');
        $this->position('Governor');
        $jpeg = $this->jpeg();

        $reader = SpreadsheetReader::open($this->inCellPictureWorkbook($jpeg));
        $images = $reader->images();
        $this->assertSame(0, $images[2][0]['column']);
        $this->assertSame(file_get_contents($jpeg), $images[2][0]['bytes']);

        $result = app(CandidateService::class)->importCandidatesFromFile($this->inCellPictureWorkbook($jpeg));
        $this->assertSame(1, $result['imported'], implode('; ', $result['errors']));
        $photo = Candidate::where('name', 'Cell Photo Person')->value('profile_picture');
        $this->assertNotNull($photo);
        $this->assertSame(file_get_contents($jpeg), Storage::disk('public')->get($photo));
    }

    public function test_a_photo_link_is_used_when_the_row_has_no_picture(): void
    {
        Storage::fake('public');
        $this->position('Governor');
        Storage::disk('public')->put('candidates/exported.jpg', file_get_contents($this->jpeg()));
        \Illuminate\Support\Facades\Http::fake([
            '93.184.216.34/good.jpg' => \Illuminate\Support\Facades\Http::response(file_get_contents($this->jpeg()), 200, ['Content-Type' => 'image/jpeg']),
            '93.184.216.34/page.html' => \Illuminate\Support\Facades\Http::response('<html>not a picture</html>', 200, ['Content-Type' => 'text/html']),
            '93.184.216.34/missing.jpg' => \Illuminate\Support\Facades\Http::response('', 404),
        ]);
        $own = rtrim((string) config('app.url'), '/').'/storage/candidates/exported.jpg';

        $path = $this->tempPath('.csv');
        file_put_contents($path, "name,position,county,photo_url\n"
            ."Remote Photo,Governor,Nairobi,http://93.184.216.34/good.jpg\n"
            ."Own Photo,Governor,Nairobi,{$own}\n"
            ."Html Link,Governor,Nairobi,http://93.184.216.34/page.html\n"
            ."Gone Link,Governor,Nairobi,http://93.184.216.34/missing.jpg\n"
            ."Private Link,Governor,Nairobi,http://192.168.1.10/photo.jpg\n"
            ."No Link,Governor,Nairobi,\n");

        $result = app(CandidateService::class)->importCandidatesFromFile($path);

        $this->assertSame(6, $result['imported']);
        $this->assertSame([], $result['errors'], 'a photo that cannot be used never skips the row');
        $this->assertCount(3, $result['notes']);
        $this->assertStringContainsString('Row 4: the photo link is not an image', $result['notes'][0]);
        $this->assertStringContainsString('Row 5: the photo link answered 404', $result['notes'][1]);
        $this->assertStringContainsString('Row 6: the photo link does not point to a public website', $result['notes'][2]);

        foreach (['Remote Photo', 'Own Photo'] as $name) {
            $photo = Candidate::where('name', $name)->value('profile_picture');
            $this->assertNotNull($photo, $name);
            Storage::disk('public')->assertExists($photo);
        }
        // The own-site photo is copied, so deleting either aspirant keeps the other's photo.
        $this->assertNotSame('candidates/exported.jpg', Candidate::where('name', 'Own Photo')->value('profile_picture'));
        foreach (['Html Link', 'Gone Link', 'Private Link', 'No Link'] as $name) {
            $this->assertNull(Candidate::where('name', $name)->value('profile_picture'), $name);
        }
        \Illuminate\Support\Facades\Http::assertNotSent(fn ($request) => str_contains($request->url(), '192.168.1.10'));
    }

    public function test_the_template_examples_use_this_sites_positions_and_errors_name_the_accepted_ones(): void
    {
        Storage::fake('public');
        // A site whose only position is an MP, and no parties yet.
        $this->position('Member Of Parliament');

        $file = $this->actingAs($this->admin())->get(route('candidates.import.template'))->assertOk()->getFile()->getPathname();
        $copy = $this->tempPath();
        copy($file, $copy);

        $book = $this->readWorkbook($copy);
        $this->assertSame('Member Of Parliament', $book['rows'][2][6]);
        $this->assertSame('Westlands', $book['rows'][2][8], 'an MP needs a constituency, so the example fills one');
        $this->assertSame('', $book['rows'][2][5] ?? '', 'no party on this site, so the example leaves it blank');

        $result = app(CandidateService::class)->importCandidatesFromFile($copy);
        $this->assertSame(1, $result['imported'], implode('; ', $result['errors']));

        $path = $this->tempPath('.csv');
        file_put_contents($path, "name,position,county\nSomeone,Governor,Nairobi\nNobody,,Nairobi\n");
        $result = app(CandidateService::class)->importCandidatesFromFile($path);
        $this->assertSame('Row 2: unknown position "Governor". Use one of: Member Of Parliament (or add it under Positions).', $result['errors'][0]);
        $this->assertSame('Row 3: the position is missing. Use one of: Member Of Parliament.', $result['errors'][1]);
    }

    public function test_the_listing_filters_by_county_constituency_and_ward(): void
    {
        $mca = $this->position('MCA');
        $this->candidate(['name' => 'Nairobi Governor', 'county' => 'Nairobi']);
        $this->candidate(['name' => 'Kisumu Governor', 'county' => 'Kisumu']);
        $this->candidate(['name' => 'Milimani Rep', 'position_id' => $mca->id, 'county' => 'Kisumu', 'constituency' => 'Kisumu Central', 'ward' => 'Market Milimani']);
        $this->candidate(['name' => 'Kondele Rep', 'position_id' => $mca->id, 'county' => 'Kisumu', 'constituency' => 'Kisumu Central', 'ward' => 'Kondele']);

        $this->actingAs($this->admin())
            ->get(route('candidates.index', ['county' => 'kisumu']))
            ->assertOk()
            ->assertSee('Kisumu Governor')
            ->assertSee('Milimani Rep')
            ->assertDontSee('Nairobi Governor')
            ->assertSee('<option value="Kisumu Central"', false);

        $this->actingAs($this->admin())
            ->get(route('candidates.index', ['county' => 'Kisumu', 'constituency' => 'Kisumu Central', 'ward' => 'Kondele']))
            ->assertOk()
            ->assertSee('Kondele Rep')
            ->assertDontSee('Milimani Rep')
            ->assertDontSee('Kisumu Governor');
    }

    public function test_the_export_carries_the_location_filter(): void
    {
        Queue::fake();

        $this->actingAs($this->admin())
            ->post(route('candidates.export'), ['county' => 'Kisumu', 'ward' => 'Kondele'])
            ->assertRedirect();

        $this->assertSame(['county' => 'Kisumu', 'ward' => 'Kondele'], CandidateTransferRun::query()->sole()->filters);
    }

    public function test_large_photos_are_shrunk_once_and_reused_from_the_thumbnail_cache(): void
    {
        $big = $this->tempPath('.jpg');
        $image = imagecreatetruecolor(1600, 1200);
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 120, 60));
        imagejpeg($image, $big, 90);
        imagedestroy($image);
        $cache = sys_get_temp_dir().'/mlk-thumbs-'.uniqid();

        foreach ([1, 2] as $pass) {
            $path = $this->tempPath();
            $writer = (new XlsxWriter($path, 'Aspirants'))->cacheThumbnailsIn($cache);
            $writer->setColumns([['header' => 'Photo'], ['header' => 'Name']]);
            $writer->addRow([null, 'Big Photo'], [0 => $big]);
            $writer->close();

            $book = $this->readWorkbook($path);
            $this->assertCount(1, $book['images'], "pass {$pass} embeds the picture");
            $this->assertCount(1, glob($cache.'/*.jpeg'), 'one cached thumbnail, reused on the second pass');
            [$w, $h] = getimagesize(glob($cache.'/*.jpeg')[0]);
            $this->assertSame([72, 54], [$w, $h], 'shrunk to the cell, keeping its shape');
        }
    }

    public function test_a_job_no_worker_has_picked_up_says_so(): void
    {
        $fresh = CandidateTransferRun::create(['type' => 'export', 'status' => 'pending', 'filters' => []]);
        $stuck = CandidateTransferRun::create(['type' => 'export', 'status' => 'pending', 'filters' => []]);
        $stuck->forceFill(['created_at' => now()->subMinutes(5)])->save();

        $admin = $this->admin();
        $this->actingAs($admin)->getJson(route('candidates.transfer.status', $fresh))->assertJson(['waiting_for_worker' => false]);
        $this->actingAs($admin)->getJson(route('candidates.transfer.status', $stuck))->assertJson(['waiting_for_worker' => true]);
        $this->actingAs($admin)->get(route('candidates.index'))->assertOk()
            ->assertSee('Not started: no queue worker is running.');

        $this->assertGreaterThan(600, (int) config('queue.connections.database.retry_after'), 'retry_after outlasts the 600s import/export jobs');
    }

    public function test_an_export_without_photos_skips_the_photo_column_and_images(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('public')->put('candidates/jane.jpg', file_get_contents($this->jpeg()));
        $this->candidate(['name' => 'Jane Doe', 'profile_picture' => 'candidates/jane.jpg']);

        $result = app(CandidateService::class)->exportCandidatesToXlsx([], 'aspirants.xlsx', false);

        $book = $this->readWorkbook(Storage::disk('local')->path($result['path']));
        $this->assertNotContains('Photo', $book['rows'][1]);
        $this->assertSame('ID', $book['rows'][1][0]);
        $this->assertCount(0, $book['images']);
        $this->assertStringEndsWith('candidates/jane.jpg', $this->rowFor($book['rows'], 'Jane Doe')['Profile Picture URL']);
    }

    public function test_the_photo_choice_is_stored_on_the_export_and_left_out_of_the_filters(): void
    {
        Queue::fake();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('candidates.export'), ['county' => 'Kisumu', 'include_images' => '0'])->assertRedirect();
        $this->actingAs($admin)->post(route('candidates.export.claimed'), ['include_images' => '0'])->assertRedirect();
        $this->actingAs($admin)->post(route('candidates.export'))->assertRedirect();

        [$filtered, $claimed, $plain] = CandidateTransferRun::query()->orderBy('id')->get()->all();
        $this->assertFalse($filtered->include_images);
        $this->assertSame(['county' => 'Kisumu'], $filtered->filters);
        $this->assertFalse($claimed->include_images);
        $this->assertTrue($plain->include_images, 'photos stay the default');

        $this->actingAs($admin)->get(route('candidates.index'))->assertOk()
            ->assertSee('Include photos?')
            ->assertSee('data-export-images', false)
            ->assertSee('without photos');
    }

    public function test_a_queued_export_can_be_stopped_before_a_worker_reaches_it(): void
    {
        Storage::fake('local');
        $this->candidate();
        $run = CandidateTransferRun::create(['type' => 'export', 'status' => 'pending', 'filters' => []]);

        $this->actingAs($this->admin())->get(route('candidates.index'))->assertOk()
            ->assertSee(route('candidates.export.cancel', $run), false);

        $this->actingAs($this->admin())
            ->postJson(route('candidates.export.cancel', $run))
            ->assertOk()
            ->assertJson(['status' => 'cancelled', 'can_cancel' => false, 'download_url' => null]);

        (new ExportCandidates($run->id))->handle(app(CandidateService::class));

        $run->refresh();
        $this->assertSame('cancelled', $run->status);
        $this->assertNull($run->result_path);
        $this->assertSame([], Storage::disk('local')->allFiles('exports'));

        $this->actingAs($this->admin())->get(route('candidates.index'))->assertOk()
            ->assertSee('Stopped before it finished');
    }

    public function test_a_running_export_stops_when_told_and_leaves_no_file(): void
    {
        Storage::fake('local');
        foreach (range(1, 3) as $n) {
            $this->candidate(['name' => "Aspirant {$n}"]);
        }

        $checks = 0;
        try {
            app(CandidateService::class)->exportCandidatesToXlsx([], 'aspirants.xlsx', false, function () use (&$checks) {
                return ++$checks > 0;
            });
            $this->fail('The export should have stopped.');
        } catch (\App\Exceptions\ExportCancelled) {
            $this->assertSame(1, $checks);
        }
        $this->assertSame([], Storage::disk('local')->allFiles('exports'));

        // A worker running a job that is stopped mid-way leaves the run cancelled, not failed.
        $run = CandidateTransferRun::create(['type' => 'export', 'status' => 'running', 'filters' => [], 'include_images' => false]);
        $this->actingAs($this->admin())->post(route('candidates.export.cancel', $run))
            ->assertRedirect()->assertSessionHas('success', 'The export was stopped.');
        $this->assertSame('cancelled', $run->fresh()->status);

        (new ExportCandidates($run->id))->failed(new \RuntimeException('late failure'));
        $this->assertSame('cancelled', $run->fresh()->status);

        // Stopping a finished export is refused and changes nothing.
        $done = CandidateTransferRun::create(['type' => 'export', 'status' => 'complete', 'filters' => []]);
        $this->actingAs($this->admin())->postJson(route('candidates.export.cancel', $done))->assertStatus(409);
        $this->assertSame('complete', $done->fresh()->status);
    }
}
