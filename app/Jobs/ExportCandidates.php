<?php

namespace App\Jobs;

use App\Exceptions\ExportCancelled;
use App\Models\CandidateTransferRun;
use App\Services\Admin\CandidateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ExportCandidates implements ShouldQueue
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

        // Stopped before a worker reached it.
        if ($run->status !== 'pending') {
            return;
        }

        $run->update(['status' => 'running', 'started_at' => now(), 'error_message' => null]);

        $filters = $run->filters ?? [];
        $downloadName = $run->download_name ?: 'aspirants-'.now()->format('Y-m-d-Hi').'.xlsx';

        try {
            $result = $service->exportCandidatesToXlsx(
                $filters,
                $downloadName,
                $run->include_images ?? true,
                fn () => CandidateTransferRun::whereKey($run->id)->value('status') === 'cancelled'
            );
        } catch (ExportCancelled) {
            // The Stop button already marked the run cancelled.
            return;
        }

        // Stopped in the moment between the last check and the file closing.
        if ($run->fresh()?->status === 'cancelled') {
            Storage::disk('local')->delete($result['path']);

            return;
        }

        $run->update([
            'status' => 'complete',
            'completed_at' => now(),
            'result_path' => $result['path'],
            'download_name' => $downloadName,
            'exported_count' => $result['count'],
            'error_message' => null,
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        CandidateTransferRun::whereKey($this->runId)->where('status', '!=', 'cancelled')->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'completed_at' => now(),
        ]);
    }
}