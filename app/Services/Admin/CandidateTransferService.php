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
        'photo', 'name', 'nick_name', 'phone', 'email', 'political_party',
        'position', 'county', 'constituency', 'ward', 'about', 'photo_url',
    ];

    private const TEMPLATE_SAMPLE_ROW = [
        null, 'Jane Doe', 'JD', '0712345678', 'jane@example.com', '',
        '', 'Nairobi', '', '', 'About text', '',
    ];

    /** The example portrait placed in the template's Photo column. */
    private const TEMPLATE_PHOTO = 'images/import-template-photo.jpg';

    public function __construct(
        private CandidateTransferRunRepositoryInterface $runs
    ) {}

    public function recentRuns(int $limit = 10, bool $includeExports = true): Collection
    {
        return $this->runs->recent($limit, $includeExports);
    }

    public function queueImport(UploadedFile $file, int $requestedBy): CandidateTransferRun
    {
        $run = $this->runs->create([
            'type' => 'import',
            'status' => 'pending',
            'source_path' => $file->store('imports'),
            'source_name' => mb_substr(basename((string) $file->getClientOriginalName()), 0, 255) ?: null,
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

    /**
     * The Excel file admins fill in to import aspirants: the columns the
     * importer reads with example rows, then a Guide sheet and the exact
     * position and party names it accepts.
     *
     * @param  iterable<\App\Models\Position>  $positions
     * @param  iterable<\App\Models\PoliticalParty>  $parties
     */
    public function importTemplateResponse(iterable $positions = [], iterable $parties = []): BinaryFileResponse
    {
        $positions = collect($positions);
        $parties = collect($parties);

        $path = tempnam(sys_get_temp_dir(), 'tpl');
        $writer = new XlsxWriter($path, 'Aspirants');
        $writer->setColumns(array_map(fn (string $header) => [
            'header' => $header,
            'width' => match ($header) {
                'photo' => 12,
                'about', 'email', 'name', 'political_party', 'photo_url' => 28,
                default => 16,
            },
            'text' => $header === 'phone',
        ], self::TEMPLATE_COLUMNS));
        // Example rows use this site's own position and party names, so they import as they are.
        $photo = resource_path(self::TEMPLATE_PHOTO);
        $county = $positions->first(fn ($p) => ($n = CandidateService::importLocationNeeds((string) $p->name))['county'] && ! $n['constituency'])
            ?? $positions->first();
        $party = $parties->first();
        $first = self::TEMPLATE_SAMPLE_ROW;
        if ($county) {
            $needs = CandidateService::importLocationNeeds((string) $county->name);
            $first[6] = $county->name;
            $first[8] = $needs['constituency'] ? 'Westlands' : '';
            $first[9] = $needs['ward'] ? 'Parklands/Highridge' : '';
        }
        $first[5] = $party ? $party->name : '';
        $writer->addRow($first, is_file($photo) ? [0 => $photo] : []);

        // A second example showing the location an MCA needs.
        $mca = $positions->first(fn ($p) => CandidateService::importLocationNeeds((string) $p->name)['ward']);
        if ($mca && $mca->isNot($county)) {
            $writer->addRow([null, 'John Kamau', '', '0722000111', '', '', $mca->name, 'Nakuru', 'Gilgil', 'Elementaita', 'Example row: delete before importing', '']);
        }

        // The position and party cells are dropdowns limited to what is on this site.
        $writer->addListValidation(6, 'Positions', $positions->count(), 'Unknown position',
            'Pick a position from the list. Only positions set up on the site can be imported.');
        $writer->addListValidation(5, 'Parties', $parties->count(), 'Unknown party',
            'Pick a party from the list, or leave the cell blank.');

        $writer->addInfoSheet('Guide', [18, 14, 80, 30], [
            ['Column', 'Required?', 'What to enter', 'Example'],
            ['name', 'Yes', 'Full name as it should appear on the profile. A name already on the site is listed on the Duplicates page.', 'Jane Doe'],
            ['nick_name', 'No', 'Name supporters know them by.', 'JD'],
            ['phone', 'No', 'Kenyan number. The column is text, so the leading 0 is kept.', '0712345678'],
            ['email', 'No', 'Email address for the claim link.', 'jane@example.com'],
            ['political_party', 'No', $parties->isEmpty()
                ? 'No parties are set up on the site yet. Leave blank, or add parties under Political Parties and download the template again.'
                : 'Pick from the dropdown in the cell. It lists only the parties on the site (also on the Parties sheet). Leave blank if none.', (string) ($party?->name ?? '')],
            ['position', 'Yes', $positions->isEmpty()
                ? 'No positions are set up on the site yet. Add them under Positions and download the template again.'
                : 'Pick from the dropdown in the cell. It lists only the positions on the site (also on the Positions sheet, with the location each one needs).', (string) ($county?->name ?? '')],
            ['county', 'Depends', 'Required where the Positions sheet says Required in the county column.', 'Nairobi'],
            ['constituency', 'Depends', 'Required where the Positions sheet says Required in the constituency column.', 'Westlands'],
            ['ward', 'Depends', 'Required where the Positions sheet says Required in the ward column.', 'Parklands/Highridge'],
            ['about', 'No', 'A short biography.', ''],
            ['photo', 'No', 'The aspirant\'s profile photo. Click the photo cell of the row, then Insert > Picture > Place in Cell (or Place over Cells and drag it onto the row). JPG, PNG, GIF or WebP, up to 5 MB. Replace the example picture with the real one.', '(picture)'],
            ['photo_url', 'No', 'Instead of a picture: a web link to the photo (https://...). Used only when the row has no picture. A link that does not open as an image is skipped and the aspirant is imported without a photo.', 'https://example.com/photo.jpg'],
            ['', '', '', ''],
            ['Before importing', '', 'Keep the header row as it is. Delete the example rows. One aspirant per row. Save as .xlsx (or .csv), up to 20 MB.', ''],
            ['After importing', '', 'Imported aspirants wait as "Not published" until you publish them. Rows with problems are skipped and listed in the Import / Export Jobs panel.', ''],
        ]);

        $writer->addInfoSheet('Positions', [34, 12, 14, 10], array_merge(
            [['position', 'county', 'constituency', 'ward']],
            $positions->map(function ($p) {
                $needs = CandidateService::importLocationNeeds((string) $p->name);

                return [$p->name, $needs['county'] ? 'Required' : '', $needs['constituency'] ? 'Required' : '', $needs['ward'] ? 'Required' : ''];
            })->values()->all()
        ));

        $writer->addInfoSheet('Parties', [44, 18], array_merge(
            [['political_party', 'abbreviation']],
            $parties->map(fn ($p) => [$p->name, (string) ($p->abbreviation ?? '')])->values()->all()
        ));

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
