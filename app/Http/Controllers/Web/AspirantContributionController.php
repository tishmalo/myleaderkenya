<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreContributionRequest;
use App\Models\Candidate;
use App\Services\Web\AspirantFundingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AspirantContributionController extends Controller
{
    public function __construct(private AspirantFundingService $funding) {}

    public function create(Candidate $candidate): View|RedirectResponse
    {
        abort_unless($candidate->approval_status === 'approved', 404);
        $account = $this->funding->accountFor($candidate);
        if (! $account || $account->status === 'requested') {
            return redirect()->route('aspirants.show', $candidate);
        }

        return view('aspirants.funding.support', $this->funding->supportPageData($candidate->loadMissing(['position', 'politicalParty'])));
    }

    public function store(StoreContributionRequest $request, Candidate $candidate): RedirectResponse
    {
        abort_unless($candidate->approval_status === 'approved', 404);
        $contribution = $this->funding->startContribution($candidate, $request->user(), $request->validated());

        if ($contribution->channel === 'checkout' && $contribution->checkout_url) {
            return redirect()->away($contribution->checkout_url);
        }

        return redirect()->route('contributions.track', $contribution->tracking_token)
            ->with('success', 'Check your phone and enter your PIN to complete the payment.');
    }

    public function track(Request $request, string $token): View
    {
        $contribution = $this->funding->contributionByToken($token) ?? abort(404);
        $this->funding->claimForUser($contribution, $request->user());
        $contribution = $this->funding->refresh($contribution);

        return view('aspirants.funding.track', $this->funding->trackingData($contribution));
    }

    public function status(string $token): JsonResponse
    {
        $contribution = $this->funding->contributionByToken($token) ?? abort(404);

        return response()->json($this->funding->statusPayload($this->funding->refresh($contribution)));
    }

    public function callback(Request $request): JsonResponse
    {
        $result = $this->funding->handleCallback($request->json()->all() ?: $request->except('token'), $request->query('token'), $request->ip());

        return response()->json(['received' => $result !== 'forbidden', 'result' => $result], $result === 'forbidden' ? 403 : 200);
    }

    public function mine(Request $request): View
    {
        return view('account.contributions.index', $this->funding->contributionsForUser($request->user()));
    }
}
