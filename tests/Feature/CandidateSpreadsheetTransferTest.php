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
        $this->assertSame(['name', 'nick_name', 'phone', 'email', 'political_party', 'position', 'county', 'constituency', 'ward', 'about'], $book['rows'][1]);
        $this->assertSame('Jane Doe', $book['rows'][2][0]);
        $this->assertSame('0712345678', $book['rows'][2][2]);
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
        $zip->close();

        // The example rows import cleanly: the importer reads the first sheet only.
        $copy = $this->tempPath();
        copy($file, $copy);
        $result = app(CandidateService::class)->importCandidatesFromFile($copy);
        $this->assertSame(2, $result['imported'], implode('; ', $result['errors']));
        $this->assertSame('Elementaita', Candidate::where('name', 'John Kamau')->value('ward'));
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
