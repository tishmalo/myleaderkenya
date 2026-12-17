<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLinkApprovalRequest;
use App\Http\Requests\Web\StoreUserLinkRequest;
use App\Models\ResourceLink;
use App\Services\Admin\LinkExportService;
use App\Services\Admin\LinkService;
use App\Services\Web\UserLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
            'summary' => $this->links->submitterSummary($filters),
            'filters' => $filters,
        ]);
    }

    /**
     * Downloads every link matching the list's filters as an Excel file.
     */
    public function export(Request $request, LinkExportService $export): BinaryFileResponse
    {
        return $export->links($this->filters($request));
    }

    /**
     * Downloads how many links each person submitted, for the links
     * matching the list's filters, as an Excel file.
     */
    public function exportSubmitters(Request $request, LinkExportService $export): BinaryFileResponse
    {
        return $export->submitters($this->filters($request));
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

        foreach (['date_from', 'date_to'] as $key) {
            $date = $request->query($key);
            if (is_string($date) && self::isDate($date)) {
                $filters[$key] = $date;
            }
        }

        // A reversed range is read the way it was meant.
        if (isset($filters['date_from'], $filters['date_to']) && $filters['date_from'] > $filters['date_to']) {
            [$filters['date_from'], $filters['date_to']] = [$filters['date_to'], $filters['date_from']];
        }

        return $filters;
    }

    private static function isDate(string $value): bool
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value;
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
