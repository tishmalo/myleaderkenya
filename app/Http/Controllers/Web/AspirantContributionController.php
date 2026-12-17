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

        // Always shown: before an admin activates contributions the page says
        // the aspirant is not taking support and offers adoption instead.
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
        $payload = $request->json()->all() ?: $request->except('token');

        // Opening the callback URL in a browser confirms it is deployed and
        // that its token is right, without touching any contribution.
        if ($request->isMethod('GET') && ! isset($payload['result_code'])) {
            return response()->json($this->funding->callbackEndpointCheck($request->query('token')));
        }

        $result = $this->funding->handleCallback($payload, $request->query('token'), $request->ip());

        $status = match ($result) {
            'forbidden' => 403,
            'error' => 500, // OneKitty may retry; the log keeps the payload.
            default => 200,
        };

        return response()->json(['received' => ! in_array($result, ['forbidden', 'error'], true), 'result' => $result], $status);
    }

    public function mine(Request $request): View
    {
        return view('account.contributions.index', $this->funding->contributionsForUser($request->user()));
    }

    /** Everything an aspirant the user contributed to raised and spent. */
    public function mineFor(Request $request, Candidate $candidate): View
    {
        $data = $this->funding->contributorTrackerData($request->user(), $candidate->loadMissing(['position', 'politicalParty'])) ?? abort(404);

        return view('account.contributions.show', $data);
    }
}
