<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CandidateDuplicateFilterRequest;
use App\Http\Requests\Admin\MergeCandidateDuplicatesRequest;
use App\Models\Candidate;
use App\Models\CandidateDuplicateScanGroup;
use App\Models\Position;
use App\Services\Admin\CandidateDuplicateScanService;
use App\Services\Admin\CandidateDuplicateService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CandidateDuplicateController extends Controller
{
    public function __construct(
        private CandidateDuplicateService $duplicates,
        private CandidateDuplicateScanService $scanner,
    ) {}

    public function index(CandidateDuplicateFilterRequest $request): View
    {
        $filters = $request->filters();
        $scan = $this->scanner->latest();
        $onScan = ($filters['view'] ?? null) === 'scan';

        return view('candidate-duplicates.index', [
            'onScan' => $onScan,
            'groups' => $onScan ? null : $this->duplicates->groups($filters),
            'groupCount' => $this->duplicates->groupCount(),
            'scan' => $scan,
            'scanGroups' => $onScan && $scan ? $this->scanner->groups($scan, $filters) : null,
            'scanCount' => $scan ? $this->scanner->openCount($scan) : null,
            'reasons' => CandidateDuplicateScanGroup::REASONS,
            'positions' => Position::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** Check every aspirant in the database for duplicates, then show what was found. */
    public function scan(Request $request): RedirectResponse
    {
        $scan = $this->scanner->scan($request->user());
        $open = $this->scanner->openCount($scan);

        return redirect()->route('candidate-duplicates.index', ['view' => 'scan'])->with(
            'success',
            sprintf('Checked %s aspirants: %s.', number_format($scan->checked_count),
                $open > 0 ? number_format($open).' possible duplicate '.($open === 1 ? 'group' : 'groups').' to review' : 'no other duplicates found')
        );
    }

    public function dismissScanGroup(Request $request, CandidateDuplicateScanGroup $group): RedirectResponse
    {
        $this->scanner->dismiss($group, $request->user());

        return back()->with('success', 'Marked as different people. Later scans will not pair these aspirants again.');
    }

    public function merge(MergeCandidateDuplicatesRequest $request): RedirectResponse
    {
        $keep = Candidate::findOrFail($request->integer('keep_id'));
        $result = $this->duplicates->merge($keep, $request->validated('merge_ids'), $request->user());

        return back()->with('success', sprintf(
            '%d duplicate%s merged into %s #%d. Their claims, contributions and other records now belong to this profile.',
            $result['merged'],
            $result['merged'] === 1 ? '' : 's',
            $keep->name,
            $keep->id
        ));
    }

    public function dismiss(Candidate $candidate): RedirectResponse
    {
        $this->duplicates->markNotDuplicates($candidate);

        return back()->with('success', 'Marked as different people: the "'.$candidate->name.'" group is hidden until another aspirant with this name is added.');
    }

    public function destroy(Candidate $candidate): RedirectResponse
    {
        $label = $candidate->name.' #'.$candidate->id;
        $this->duplicates->delete($candidate);

        return back()->with('success', $label.' deleted.');
    }
}
