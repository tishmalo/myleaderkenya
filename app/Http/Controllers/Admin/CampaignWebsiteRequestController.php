<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReviewCampaignWebsiteRequest;
use App\Models\CampaignWebsiteRequest;
use App\Services\Web\CandidateWebsiteService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CampaignWebsiteRequestController extends Controller
{
    public function index()
    {
        $requests = CampaignWebsiteRequest::with(['candidate.position', 'user'])
            ->when(request('status'), fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(20);

        return view('campaign-websites.requests.index', compact('requests'));
    }

    public function update(ReviewCampaignWebsiteRequest $request, CampaignWebsiteRequest $campaignWebsiteRequest, CandidateWebsiteService $websites): RedirectResponse
    {
        $campaignWebsiteRequest->update($request->validated());
        $published = $websites->publishBuiltSite($campaignWebsiteRequest->load('candidate'));

        return redirect()->route('campaign-website-requests.index')
            ->with('success', $published
                ? 'Website request updated. The live website now shows on '.$campaignWebsiteRequest->candidate->name."'s profile."
                : 'Website request updated.');
    }
}


