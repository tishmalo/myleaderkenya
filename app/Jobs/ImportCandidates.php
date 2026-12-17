<?php

namespace App\Jobs;

use App\Models\CandidateTransferRun;
use App\Models\User;
use App\Services\Audit\AuditService;
use App\Support\AuditAs;
use App\Services\Admin\CandidateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImportCandidates implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 1;

    public int $timeout = 600;

    public function __construct(public int $runId) {}

    public function handle(CandidateService $service, ?AuditService $audits = null): void
    {
        $audits ??= app(AuditService::class);
        $run = CandidateTransferRun::findOrFail($this->runId);
        $actor = $run->requested_by ? User::find($run->requested_by) : null;
        $run->update(['status' => 'running', 'started_at' => now(), 'error_message' => null]);

        $disk = Storage::disk('local');
        $path = $run->source_path;

        if (! $path || ! $disk->exists($path)) {
            throw new \RuntimeException('The uploaded import file could not be found on disk.');
        }

        try {
            // Each aspirant the import creates or updates is logged as the
            // uploader's change, as if they had added it by hand.
            $result = AuditAs::run($actor, fn () => $service->importCandidatesFromFile($disk->path($path)));

            $run->update([
                'status' => 'complete',
                'completed_at' => now(),
                'imported_count' => $result['imported'],
                'linked_count' => $result['linked'],
                'duplicate_count' => $result['duplicates'] ?? 0,
                'skipped_count' => count($result['errors']),
                // Skipped rows first, then rows imported with a note (such as a photo that could not be used).
                'errors' => array_slice(array_merge($result['errors'], $result['notes'] ?? []), 0, 100),
                'error_message' => null,
            ]);

            $audits->record('candidates.import_completed', sprintf(
                'Aspirant import completed: %d imported, %d linked to existing aspirants, %d skipped, %d possible duplicates.',
                $run->imported_count, $run->linked_count, $run->skipped_count, $run->duplicate_count
            ), [
                'actor' => $actor,
                'module' => 'candidates',
                'auditable' => $run,
                'batch_id' => (string) $run->id,
                'metadata' => self::auditMetadata($run),
            ]);
        } finally {
            $disk->delete($path);
        }
    }

    public function failed(?Throwable $exception): void
    {
        $run = CandidateTransferRun::find($this->runId);

        if (! $run) {
            return;
        }

        $run->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'completed_at' => now(),
        ]);

        if ($run->source_path) {
            Storage::disk('local')->delete($run->source_path);
        }

        app(AuditService::class)->record('candidates.import_failed', 'Aspirant import failed: '.Str::limit((string) $exception?->getMessage(), 200), [
            'actor' => $run->requested_by ? User::find($run->requested_by) : null,
            'module' => 'candidates',
            'auditable' => $run,
            'status' => 'failure',
            'batch_id' => (string) $run->id,
            'metadata' => self::auditMetadata($run),
        ]);
    }

    /**
     * The details kept with the import's audit entry.
     *
     * @return array<string, mixed>
     */
    private static function auditMetadata(CandidateTransferRun $run): array
    {
        return [
            'import_run_id' => $run->id,
            'file_name' => $run->source_name,
            'imported' => (int) $run->imported_count,
            'linked' => (int) $run->linked_count,
            'skipped' => (int) $run->skipped_count,
            'duplicates' => (int) $run->duplicate_count,
            'records_processed' => (int) $run->imported_count + (int) $run->linked_count + (int) $run->skipped_count,
            'started_at' => $run->started_at?->toIso8601String(),
            'completed_at' => $run->completed_at?->toIso8601String(),
        ];
    }
}