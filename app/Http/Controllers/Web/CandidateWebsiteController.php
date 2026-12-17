<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\UpdateCandidateWebsiteRequest;
use App\Models\Candidate;
use App\Services\Web\CandidateWebsiteService;
use Illuminate\Http\RedirectResponse;

class CandidateWebsiteController extends Controller
{
    public function __construct(private CandidateWebsiteService $websites) {}

    public function update(UpdateCandidateWebsiteRequest $request, Candidate $candidate): RedirectResponse
    {
        abort_unless($this->websites->canManage($request->user(), $candidate), 403);
        $this->websites->update($candidate, $request->validated('website_url'));

        return redirect()->to(route('aspirants.show', $candidate).'#campaign-website')
            ->with('success', filled($request->validated('website_url')) ? 'Campaign website saved.' : 'Campaign website removed.');
    }
}
