<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FundingAccountRequest;
use App\Http\Requests\Admin\FundingChargeRequest;
use App\Http\Requests\Admin\FundingPageSettingsRequest;
use App\Http\Requests\Admin\WithdrawalReviewRequest;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantFundingAgreement;
use App\Models\AspirantWithdrawal;
use App\Models\Candidate;
use App\Models\FundingCharge;
use App\Services\Admin\FundingAdminService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FundingController extends Controller
{
    public function __construct(private FundingAdminService $funding) {}

    public function index(Request $request): View
    {
        return view('funding.index', $this->funding->overview($request->only(['status', 'search'])) + [
            'candidates' => Candidate::query()->where('approval_status', 'approved')
                ->whereDoesntHave('fundingAccount', fn ($q) => $q->where('status', 'active'))
                ->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** A signed Code of Conduct and Funds Undertaking, ready to print. */
    public function agreement(AspirantFundingAgreement $agreement): View
    {
        return view('aspirants.funding.agreement.show', [
            'agreement' => $agreement->loadMissing(['candidate.position', 'user']),
            'backUrl' => route('funding.index'),
        ]);
    }

    public function storeAccount(FundingAccountRequest $request): RedirectResponse
    {
        $this->funding->enable((int) $request->validated('candidate_id'), $request->user(), $request->validated());

        return back()->with('success', 'Contributions are now open for this aspirant.');
    }

    public function updateAccount(FundingAccountRequest $request, AspirantFundingAccount $account): RedirectResponse
    {
        $this->funding->updateAccount($account, $request->user(), $request->validated());

        return back()->with('success', 'Funding account updated.');
    }

    public function contributions(Request $request): View
    {
        return view('funding.contributions', $this->funding->contributions($request->only(['status', 'search', 'candidate_id'])));
    }

    public function withdrawals(Request $request): View
    {
        return view('funding.withdrawals', $this->funding->withdrawals($request->only(['status', 'candidate_id'])));
    }

    public function reviewWithdrawal(WithdrawalReviewRequest $request, AspirantWithdrawal $withdrawal): RedirectResponse
    {
        $withdrawal = $this->funding->reviewWithdrawal($withdrawal->id, $request->user(), $request->validated());

        return back()->with('success', 'Withdrawal marked '.$withdrawal->status.'.');
    }

    public function settings(): View
    {
        return view('funding.settings', $this->funding->pageSettings());
    }

    public function updateSettings(FundingPageSettingsRequest $request): RedirectResponse
    {
        $this->funding->updatePageSettings($request->validated());

        return back()->with('success', 'Support page settings saved.');
    }

    public function charges(): View
    {
        return view('funding.charges', $this->funding->charges());
    }

    public function storeCharge(FundingChargeRequest $request): RedirectResponse
    {
        $this->funding->createCharge($request->validated());

        return back()->with('success', 'Charge added.');
    }

    public function updateCharge(FundingChargeRequest $request, FundingCharge $charge): RedirectResponse
    {
        $this->funding->updateCharge($charge, $request->validated());

        return back()->with('success', 'Charge updated.');
    }

    public function destroyCharge(FundingCharge $charge): RedirectResponse
    {
        $this->funding->deleteCharge($charge);

        return back()->with('success', 'Charge removed. Past contributions keep the charges they were made with.');
    }
}
