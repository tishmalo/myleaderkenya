<?php

namespace App\Jobs;

use App\Models\CandidateTransferRun;
use App\Services\Admin\CandidateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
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

    public function handle(CandidateService $service): void
    {
        $run = CandidateTransferRun::findOrFail($this->runId);
        $run->update(['status' => 'running', 'started_at' => now(), 'error_message' => null]);

        $disk = Storage::disk('local');
        $path = $run->source_path;

        if (! $path || ! $disk->exists($path)) {
            throw new \RuntimeException('The uploaded import file could not be found on disk.');
        }

        try {
            $result = $service->importCandidatesFromFile($disk->path($path));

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
    }
}