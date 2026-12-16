<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\FundingActivationRequest;
use App\Http\Requests\Web\ReplyAspirantSupportRequest;
use App\Http\Requests\Web\StoreWithdrawalRequest;
use App\Http\Requests\Web\WithdrawalReceiptRequest;
use App\Models\AspirantSupportPayment;
use App\Models\AspirantWithdrawal;
use App\Services\Web\AspirantFundingService;
use App\Services\Web\AspirantSupportService;
use App\Services\Web\AspirantWorkspaceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AspirantSupportController extends Controller
{
    public function __construct(
        private AspirantWorkspaceService $workspaces,
        private AspirantSupportService $supports,
        private AspirantFundingService $funding
    ) {}

    public function index(Request $request): View
    {
        $candidate = $this->workspaces->candidateForUser($request->user()) ?? abort(404);

        return view('aspirants.support.index', ['candidate' => $candidate]
            + $this->funding->dashboardData($candidate)
            + $this->supports->dataForCandidate($candidate->id));
    }

    public function requestActivation(FundingActivationRequest $request): RedirectResponse
    {
        $candidate = $this->workspaces->candidateForUser($request->user()) ?? abort(404);
        $account = $this->funding->requestActivation($candidate, $request->user(), $request->validated(), [
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', $account->status === 'requested'
            ? 'Your request and signed undertaking were sent. An admin will review them and switch on contributions.'
            : 'Your support page details were updated.');
    }

    /** The aspirant's own signed undertaking, ready to print or save as PDF. */
    public function agreement(Request $request): View
    {
        $candidate = $this->workspaces->candidateForUser($request->user()) ?? abort(404);
        $agreement = $this->funding->latestAgreement($candidate) ?? abort(404);

        return view('aspirants.funding.agreement.show', [
            'agreement' => $agreement->loadMissing(['candidate.position', 'user']),
            'backUrl' => route('aspirant.support.index'),
        ]);
    }

    public function storeWithdrawal(StoreWithdrawalRequest $request): RedirectResponse
    {
        $candidate = $this->workspaces->candidateForUser($request->user()) ?? abort(404);
        $this->funding->requestWithdrawal($candidate, $request->user(), $request->validated());

        return back()->with('success', 'Withdrawal requested. It will be paid once an admin approves it.');
    }

    public function cancelWithdrawal(Request $request, AspirantWithdrawal $withdrawal): RedirectResponse
    {
        $candidate = $this->workspaces->candidateForUser($request->user()) ?? abort(404);
        $this->funding->cancelWithdrawal($candidate, $withdrawal->id);

        return back()->with('success', 'Withdrawal request cancelled.');
    }

    public function storeReceipt(WithdrawalReceiptRequest $request, AspirantWithdrawal $withdrawal): RedirectResponse
    {
        $candidate = $this->workspaces->candidateForUser($request->user()) ?? abort(404);
        $this->funding->addReceipt($candidate, $request->user(), $withdrawal->id, $request->file('receipt'), $request->validated('note'));

        return back()->with('success', 'Receipt added. Your contributors can now see it.');
    }

    public function reply(ReplyAspirantSupportRequest $request, AspirantSupportPayment $aspirantSupportPayment): RedirectResponse
    {
        $candidate = $this->workspaces->candidateForUser($request->user()) ?? abort(404);
        $this->supports->reply($request->user(), $candidate->id, $aspirantSupportPayment->id, $request->validated('reply'));

        return back()->with('success', 'Your reply was sent to the supporter.');
    }
}
