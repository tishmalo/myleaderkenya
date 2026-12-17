<?php

namespace App\Services\Admin;

use App\Support\Spreadsheet\XlsxWriter;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The two Excel downloads on the admin Pages & Links list. Both follow the
 * list's filters.
 */
class LinkExportService
{
    public const SUBMITTER_COLUMNS = ['Submitted by', 'Links submitted', 'Approved', 'Pending', 'Rejected', 'First submitted', 'Last submitted'];

    public const LINK_COLUMNS = [
        'Title', 'Platform', 'URL', 'Scope', 'Aspirant', 'Party', 'County', 'Constituency', 'Ward',
        'Followers', 'Comment', 'Submitted by', 'Submitted at', 'Approval', 'Reviewed by', 'Reviewed at',
    ];

    public function __construct(private LinkService $links) {}

    /**
     * One row per person: how many links they submitted, and how many of
     * those are approved, pending and rejected.
     */
    public function submitters(array $filters = []): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'linksub');
        $writer = new XlsxWriter($path, 'Links by submitter');
        $writer->setColumns(array_map(fn (string $header) => [
            'header' => $header,
            'width' => match ($header) {
                'Submitted by' => 34,
                'First submitted', 'Last submitted' => 20,
                'Links submitted' => 16,
                default => 12,
            },
        ], self::SUBMITTER_COLUMNS));

        $summary = $this->links->submitterSummary($filters);

        foreach ($summary as $row) {
            $writer->addRow([
                $row->name,
                $row->total,
                $row->approved,
                $row->pending,
                $row->rejected,
                $row->first_at?->format('Y-m-d H:i'),
                $row->last_at?->format('Y-m-d H:i'),
            ]);
        }

        if ($summary->isNotEmpty()) {
            $writer->addRow([
                'Total ('.$summary->count().' '.Str::plural('submitter', $summary->count()).')',
                $summary->sum('total'),
                $summary->sum('approved'),
                $summary->sum('pending'),
                $summary->sum('rejected'),
            ]);
        }

        $writer->close();

        return $this->download($path, 'links_by_submitter', $filters);
    }

    /**
     * Every link matching the filters, one per row.
     */
    public function links(array $filters = []): BinaryFileResponse
    {
        $path = tempnam(sys_get_temp_dir(), 'links');
        $writer = new XlsxWriter($path, 'Pages and links');
        $writer->setColumns(array_map(fn (string $header) => [
            'header' => $header,
            'width' => match ($header) {
                'Title', 'URL', 'Comment' => 40,
                'Submitted by', 'Reviewed by', 'Aspirant', 'Party' => 26,
                'Followers', 'Scope' => 12,
                default => 18,
            },
        ], self::LINK_COLUMNS));

        foreach ($this->links->exportRows($filters) as $link) {
            $writer->addRow([
                $link->display_title,
                $link->platform_label,
                $link->url,
                $link->isNational() ? 'National' : 'Local',
                $link->candidate?->name,
                $link->politicalParty?->name,
                $link->county?->name,
                $link->constituency?->name,
                $link->ward?->name,
                $link->followers,
                $link->comment,
                $link->creator?->name ?? 'Deleted user',
                $link->created_at?->format('Y-m-d H:i'),
                ucfirst((string) $link->approval_status),
                $link->reviewer?->name,
                $link->reviewed_at?->format('Y-m-d H:i'),
            ]);
        }

        $writer->close();

        return $this->download($path, 'pages_and_links', $filters);
    }

    /**
     * The file name carries the date range, so downloads for different
     * periods don't overwrite each other.
     */
    private function download(string $path, string $base, array $filters): BinaryFileResponse
    {
        $name = $base
            .(! empty($filters['date_from']) ? '_from_'.$filters['date_from'] : '')
            .(! empty($filters['date_to']) ? '_to_'.$filters['date_to'] : '')
            .'_'.now()->format('Y-m-d_His')
            .'.xlsx';

        return response()->download($path, $name, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }
}
