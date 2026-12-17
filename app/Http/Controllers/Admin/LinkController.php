<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLinkApprovalRequest;
use App\Http\Requests\Web\StoreUserLinkRequest;
use App\Models\ResourceLink;
use App\Services\Admin\LinkService;
use App\Services\Web\UserLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LinkController extends Controller
{
    public function __construct(private LinkService $links, private UserLinkService $userLinks) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('admin.links.index', [
            'links' => $this->links->paginate($filters),
            'statuses' => $this->links->statuses(),
            'submitters' => $this->links->submitters(),
            'activeStatus' => $filters['status'] ?? null,
            'activeSubmitter' => $filters['submitted_by'] ?? null,
            'activeSubmitterName' => $filters['submitter_name'] ?? null,
            'filters' => $filters,
        ]);
    }

    /**
     * Downloads every link matching the list's filters as a CSV file that
     * opens in Excel.
     */
    public function export(Request $request): StreamedResponse
    {
        $rows = $this->links->exportRows($this->filters($request));

        $filename = 'pages-and-links-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8

            fputcsv($out, [
                'Title', 'Platform', 'URL', 'Scope', 'Aspirant', 'Party', 'County',
                'Constituency', 'Ward', 'Followers', 'Comment', 'Submitted by',
                'Submitted at', 'Approval', 'Reviewed by', 'Reviewed at',
            ]);

            foreach ($rows as $link) {
                fputcsv($out, array_map([$this, 'csvCell'], [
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
                ]));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * The list's filters, with unknown values dropped rather than rejected
     * so a stale or edited URL still shows the list.
     */
    private function filters(Request $request): array
    {
        $filters = [];

        $status = $request->query('status');
        if (is_string($status) && $this->links->statuses()->has($status)) {
            $filters['status'] = $status;
        }

        $submitter = $request->query('submitted_by');
        if (is_scalar($submitter) && ctype_digit((string) $submitter) && (int) $submitter > 0) {
            $filters['submitted_by'] = (int) $submitter;
        }

        $name = $request->query('submitter_name');
        if (is_string($name) && ($name = trim(mb_substr($name, 0, 100))) !== '') {
            $filters['submitter_name'] = $name;
        }

        return $filters;
    }

    /**
     * Submitted text could start with = + - or @, which a spreadsheet would
     * run as a formula; a leading apostrophe keeps it as plain text.
     */
    private function csvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    public function create(Request $request): View
    {
        return view('admin.links.create', $this->userLinks->formData(
            array_values(array_filter((array) $request->old('candidate_id')))
        ) + [
            'form' => [
                'action' => route('links.store'),
                'method' => 'POST',
                'submit_label' => 'Submit for review',
                'note' => 'It stays private until an administrator approves it.',
            ],
        ]);
    }

    public function store(StoreUserLinkRequest $request): RedirectResponse
    {
        $this->userLinks->submit($request->user(), $request->validated());

        return redirect()->route('links.index')
            ->with('success', 'Link submitted and awaiting approval.');
    }

    public function edit(Request $request, ResourceLink $resourceLink): View
    {
        $selected = array_values(array_filter((array) $request->old('candidate_id')));

        return view('admin.links.edit', $this->userLinks->formData(
            $selected !== [] ? $selected : array_filter([$resourceLink->candidate_id])
        ) + [
            'link' => $resourceLink,
            'form' => [
                'action' => route('links.update', $resourceLink),
                'method' => 'PUT',
                'submit_label' => 'Save changes',
                'note' => 'The approval status stays exactly as it is.',
            ],
        ]);
    }

    public function update(StoreUserLinkRequest $request, ResourceLink $resourceLink): RedirectResponse
    {
        $this->links->update($resourceLink, $request->validated());

        return redirect()->route('links.index')
            ->with('success', 'Link updated successfully.');
    }

    public function updateApproval(UpdateLinkApprovalRequest $request, ResourceLink $resourceLink): RedirectResponse
    {
        $status = $request->status();

        $this->links->review($resourceLink, $status, $request->user()->getKey());

        return redirect()->back()->with('success', $status === 'approved'
            ? 'Link approved and published.'
            : 'Link rejected.');
    }

    public function destroy(ResourceLink $resourceLink)
    {
        $this->links->delete($resourceLink);

        return response()->json([
            'success' => true,
            'message' => 'Link deleted successfully.',
        ]);
    }
}
