<?php

namespace Tests\Feature;

use App\Jobs\ImportCandidates;
use App\Models\Audit;
use App\Models\Candidate;
use App\Models\CandidateTransferRun;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * The admin aspirant import is logged as the uploader's work: one audit
 * entry with the counts, and each aspirant it adds as created by them, even
 * though it runs in a queue worker where nobody is signed in.
 */
class CandidateImportAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        Storage::fake('local');
        Position::firstOrCreate(['name' => 'Governor'], ['description' => 'Governor']);

        $this->admin = User::factory()->create([
            'name' => 'Root Operator',
            'role' => 'admin',
            'role_id' => Role::idFor(Role::SUPERADMIN),
        ]);
    }

    private function upload(): CandidateTransferRun
    {
        $file = UploadedFile::fake()->createWithContent(
            'nakuru-aspirants.csv',
            "\xEF\xBB\xBFname,phone,position,county\n"
            ."Amina Wanjiru,0711000001,Governor,Nakuru\n"
            ."Brian Otieno,0711000002,Governor,Nakuru\n"
            ."No Position Person,0711000003,Chief Wizard,Nakuru\n"
        );

        $this->actingAs($this->admin)
            ->post(route('candidates.import'), ['file' => $file])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(ImportCandidates::class);

        return CandidateTransferRun::query()->latest('id')->firstOrFail();
    }

    /** Runs the job the way a queue worker does: nobody signed in. */
    private function runAsWorker(CandidateTransferRun $run): void
    {
        Auth::guard('web')->forgetUser();
        $this->assertFalse(config('audit.console'), 'workers run with console auditing off');

        app()->call([new ImportCandidates($run->id), 'handle']);
    }

    public function test_the_upload_records_the_uploader_and_the_file_name(): void
    {
        $run = $this->upload();

        $this->assertSame($this->admin->id, (int) $run->requested_by);
        $this->assertSame('nakuru-aspirants.csv', $run->source_name);
    }

    public function test_a_finished_import_is_logged_with_the_uploader_and_the_counts(): void
    {
        $run = $this->upload();
        $this->runAsWorker($run);

        $entry = Audit::query()->where('event', 'candidates.import_completed')->firstOrFail();

        $this->assertSame($this->admin->id, (int) $entry->user_id);
        $this->assertSame('candidates', $entry->module);
        $this->assertSame('success', $entry->status);
        $this->assertStringContainsString('2 imported', $entry->summary);
        $this->assertStringContainsString('1 skipped', $entry->summary);

        $metadata = $entry->metadata;
        $this->assertSame('nakuru-aspirants.csv', $metadata['file_name']);
        $this->assertSame(2, $metadata['imported']);
        $this->assertSame(1, $metadata['skipped']);
        $this->assertSame(3, $metadata['records_processed']);
        $this->assertSame($run->id, $metadata['import_run_id']);
    }

    public function test_each_imported_aspirant_is_logged_as_created_by_the_uploader(): void
    {
        $this->runAsWorker($this->upload());

        $created = Audit::query()
            ->where('event', 'created')
            ->where('auditable_type', (new Candidate)->getMorphClass())
            ->get();

        $this->assertCount(2, $created);
        $this->assertSame([$this->admin->id], $created->pluck('user_id')->map(fn ($id) => (int) $id)->unique()->values()->all());
        $this->assertEqualsCanonicalizing(
            Candidate::whereIn('name', ['Amina Wanjiru', 'Brian Otieno'])->pluck('id')->all(),
            $created->pluck('candidate_id')->map(fn ($id) => (int) $id)->all()
        );

        // The worker is left as it was for the next job.
        $this->assertFalse(Auth::guard('web')->hasUser());
        $this->assertFalse(config('audit.console'));
    }

    public function test_bulk_uploads_count_in_the_contributors_download(): void
    {
        $this->runAsWorker($this->upload());

        $response = $this->actingAs($this->admin)
            ->get(route('audits.contributors.export', ['contributor_id' => $this->admin->id]))
            ->assertOk();

        $rows = iterator_to_array(\App\Support\Spreadsheet\SpreadsheetReader::open($response->getFile()->getPathname())->rows());
        $this->assertCount(3, $rows, 'header and the two imported aspirants');
    }

    public function test_a_failed_import_is_logged_against_the_uploader(): void
    {
        $run = $this->upload();

        (new ImportCandidates($run->id))->failed(new RuntimeException('The file could not be read.'));

        $entry = Audit::query()->where('event', 'candidates.import_failed')->firstOrFail();
        $this->assertSame($this->admin->id, (int) $entry->user_id);
        $this->assertSame('failure', $entry->status);
        $this->assertStringContainsString('The file could not be read.', $entry->summary);
        $this->assertSame('nakuru-aspirants.csv', $entry->metadata['file_name']);
    }

    public function test_the_jobs_panel_shows_who_uploaded_the_file(): void
    {
        $this->runAsWorker($this->upload());

        $this->actingAs($this->admin)
            ->get(route('candidates.index'))
            ->assertOk()
            ->assertSeeInOrder(['Uploaded by', 'Root Operator', 'nakuru-aspirants.csv', '2 imported, 1 skipped']);
    }
}
