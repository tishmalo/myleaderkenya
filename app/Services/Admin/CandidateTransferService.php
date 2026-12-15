<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\CandidateTransferRunRepositoryInterface;
use App\Jobs\ExportCandidates;
use App\Jobs\ImportCandidates;
use App\Models\CandidateTransferRun;
use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Queues and reports on the background Excel import and export runs.
 */
class CandidateTransferService
{
    private const TEMPLATE_COLUMNS = [
        'name', 'nick_name', 'phone', 'email', 'political_party',
        'position', 'county', 'constituency', 'ward', 'about',
    ];

    private const TEMPLATE_SAMPLE_ROW = [
        'Jane Doe', 'JD', '0712345678', 'jane@example.com', 'UDA',
        'Governor', 'Nairobi', '', '', 'About text',
    ];

    public function __construct(
        private CandidateTransferRunRepositoryInterface $runs
    ) {}

    public function recentRuns(int $limit = 10): Collection
    {
        return $this->runs->recent($limit);
    }

    public function queueImport(UploadedFile $file, int $requestedBy): CandidateTransferRun
    {
        $run = $this->runs->create([
            'type' => 'import',
            'status' => 'pending',
            'source_path' => $file->store('imports'),
            'requested_by' => $requestedBy,
        ]);

        ImportCandidates::dispatch($run->id);

        return $run;
    }

    public function queueExport(array $filters, int $requestedBy, ?string $downloadName = null, bool $includeImages = true): CandidateTransferRun
    {
        $run = $this->runs->create([
            'type' => 'export',
            'status' => 'pending',
            'filters' => $filters,
            'include_images' => $includeImages,
            'download_name' => $downloadName,
            'requested_by' => $requestedBy,
        ]);

        ExportCandidates::dispatch($run->id);

        return $run;
    }

    /**
     * Every aspirant whose account has been claimed, whatever the list filters.
     */
    public function queueClaimedAccountsExport(int $requestedBy, bool $includeImages = true): CandidateTransferRun
    {
        return $this->queueExport(
            ['account_claim' => 'claimed'],
            $requestedBy,
            'claimed-aspirant-accounts-'.now()->format('Y-m-d-Hi').'.xlsx',
            $includeImages
        );
    }

    /**
     * Stop an export that is queued or running. A running job notices within a
     * couple of seconds and quits without writing a file.
     */
    public function cancelExport(CandidateTransferRun $run): bool
    {
        if ($run->type !== 'export') {
            return false;
        }

        return CandidateTransferRun::whereKey($run->id)
            ->whereIn('status', CandidateTransferRun::ACTIVE_STATUSES)
            ->update([
                'status' => 'cancelled',
                'error_message' => null,
                'completed_at' => now(),
            ]) > 0;
    }

    public function downloadResponse(CandidateTransferRun $run): StreamedResponse|BinaryFileResponse
    {
        abort_unless($this->isDownloadable($run), 404);

        return Storage::disk('local')->download($run->result_path, $run->download_name ?? 'aspirants.'.(pathinfo((string) $run->result_path, PATHINFO_EXTENSION) ?: 'xlsx'));
    }

    /**
     * @return array<string, mixed>
     */
    public function statusPayload(CandidateTransferRun $run): array
    {
        return [
            'id' => $run->id,
            'type' => $run->type,
            'status' => $run->status,
            'imported_count' => $run->imported_count,
            'linked_count' => $run->linked_count,
            'skipped_count' => $run->skipped_count,
            'duplicate_count' => (int) $run->duplicate_count,
            'duplicates_url' => route('candidate-duplicates.index', ['source' => 'imported']),
            'exported_count' => $run->exported_count,
            'include_images' => $run->include_images,
            'can_cancel' => $run->type === 'export' && $run->isActive(),
            'error_message' => $run->error_message,
            'errors' => $run->errors,
            'download_url' => $this->isDownloadable($run)
                ? route('candidates.export.download', $run)
                : null,
            'waiting_for_worker' => $this->waitingForWorker($run),
        ];
    }

    /**
     * A job still pending a minute after it was queued has not been picked up:
     * no queue worker is running on the server.
     */
    public function waitingForWorker(CandidateTransferRun $run): bool
    {
        return $run->status === 'pending' && $run->created_at?->lt(now()->subMinute());
    }

    public function importTemplateResponse(): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl');
        $writer = new XlsxWriter($path, 'Aspirants');
        $writer->setColumns(array_map(fn (string $header) => [
            'header' => $header,
            'width' => in_array($header, ['about', 'email', 'name', 'political_party'], true) ? 28 : 16,
            'text' => $header === 'phone',
        ], self::TEMPLATE_COLUMNS));
        $writer->addRow(self::TEMPLATE_SAMPLE_ROW);
        $writer->close();

        return response()->download($path, 'aspirants_import_template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function isDownloadable(CandidateTransferRun $run): bool
    {
        return $run->type === 'export'
            && $run->status === 'complete'
            && filled($run->result_path);
    }
}
