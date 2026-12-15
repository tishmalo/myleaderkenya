<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CandidateDuplicateFilterRequest;
use App\Http\Requests\Admin\MergeCandidateDuplicatesRequest;
use App\Models\Candidate;
use App\Models\Position;
use App\Services\Admin\CandidateDuplicateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CandidateDuplicateController extends Controller
{
    public function __construct(private CandidateDuplicateService $duplicates) {}

    public function index(CandidateDuplicateFilterRequest $request): View
    {
        return view('candidate-duplicates.index', [
            'groups' => $this->duplicates->groups($request->filters()),
            'groupCount' => $this->duplicates->groupCount(),
            'positions' => Position::query()->orderBy('name')->get(['id', 'name']),
        ]);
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
