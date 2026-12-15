<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\SettingRepositoryInterface;
use App\Contracts\Repositories\Web\AspirantFundingRepositoryInterface;
use App\Models\AspirantContribution;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantWithdrawal;
use App\Models\Candidate;
use App\Models\FundingCharge;
use App\Models\Position;
use App\Models\User;
use App\Notifications\FundingEmailNotification;
use App\Services\Api\OneKittyService;
use App\Services\Web\AspirantFundingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FundingAdminService
{
    public function __construct(
        private AspirantFundingRepositoryInterface $funding,
        private AspirantFundingService $aspirantFunding,
        private OneKittyService $onekitty,
        private SettingRepositoryInterface $settings,
    ) {}

    public function overview(array $filters): array
    {
        return [
            'totals' => $this->funding->platformTotals(),
            'counts' => $this->funding->accountCounts(),
            'accounts' => $this->funding->paginateAccounts($filters),
            'kitty' => [
                'configured' => $this->onekitty->isConfigured(),
                'verifies' => $this->onekitty->canVerify(),
                'kitty_id' => $this->onekitty->kittyId(),
                'callback_url' => route('onekitty.callback', array_filter(['token' => $this->onekitty->callbackToken()])),
            ],
            'charges' => $this->funding->activeCharges(),
            'statuses' => AspirantFundingAccount::STATUSES,
        ];
    }

    public function enable(int $candidateId, User $admin, array $data): AspirantFundingAccount
    {
        Candidate::query()->findOrFail($candidateId);

        return $this->funding->saveAccount($candidateId, array_filter([
            'status' => 'active',
            'admin_note' => $data['admin_note'] ?? null,
            'goal_amount' => $data['goal_amount'] ?? null,
        ], fn ($value) => $value !== null) + [
            'activated_by' => $admin->id,
            'activated_at' => now(),
        ]);
    }

    public function updateAccount(AspirantFundingAccount $account, User $admin, array $data): void
    {
        $update = [
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
            'goal_amount' => $data['goal_amount'] ?? $account->goal_amount,
        ];
        if ($data['status'] === 'active' && $account->status !== 'active') {
            $update += ['activated_by' => $admin->id, 'activated_at' => now()];
        }

        $account->update($update);
    }

    public function contributions(array $filters): array
    {
        return [
            'contributions' => $this->funding->paginateContributions($filters),
            'totals' => $this->funding->platformTotals(),
            'verificationProblem' => $this->onekitty->canVerify()
                ? $this->onekitty->verificationProblem()
                : 'ONEKITTY_KITTY_ID and ONEKITTY_AUTH_CODE are not set, so payments cannot be checked with OneKitty.',
        ];
    }

    public function recheck(AspirantContribution $contribution): AspirantContribution
    {
        if (! $this->onekitty->canVerify()) {
            throw ValidationException::withMessages(['contribution' => 'Set ONEKITTY_KITTY_ID and ONEKITTY_AUTH_CODE to check payments with OneKitty.']);
        }

        $contribution = $this->aspirantFunding->refresh($contribution, true);

        if ($contribution->status === 'pending' && ($problem = $this->onekitty->verificationProblem())) {
            throw ValidationException::withMessages(['contribution' => $problem]);
        }

        return $contribution;
    }

    public function withdrawals(array $filters): array
    {
        return [
            'withdrawals' => $this->funding->paginateWithdrawals($filters),
            'totals' => $this->funding->platformTotals(),
        ];
    }

    /**
     * approve: pending → approved
     * reject: pending|approved → rejected (money returns to the balance)
     * pay: pending|approved → paid, with the payout reference; the amount is
     *      then drawn from the aspirant's oldest unspent contributions.
     */
    public function reviewWithdrawal(int $withdrawalId, User $admin, array $data): AspirantWithdrawal
    {
        $action = $data['action'];

        $withdrawal = DB::transaction(function () use ($withdrawalId, $admin, $data, $action) {
            $withdrawal = $this->funding->lockedWithdrawal($withdrawalId) ?? abort(404);
            $allowed = [
                'approve' => ['pending'],
                'reject' => ['pending', 'approved'],
                'pay' => ['pending', 'approved'],
            ];
            if (! in_array($withdrawal->status, $allowed[$action] ?? [], true)) {
                throw ValidationException::withMessages(['action' => 'This withdrawal is already '.$withdrawal->status.'.']);
            }

            $update = [
                'admin_note' => $data['admin_note'] ?? $withdrawal->admin_note,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ];

            if ($action === 'approve') {
                $update['status'] = 'approved';
            } elseif ($action === 'reject') {
                $update['status'] = 'rejected';
            } else {
                $this->allocate($withdrawal);
                $update += [
                    'status' => 'paid',
                    'payout_reference' => $data['payout_reference'],
                    'paid_at' => now(),
                ];
            }

            $this->funding->updateWithdrawal($withdrawal, $update);

            return $withdrawal->refresh();
        });

        $this->notifyWithdrawal($withdrawal);

        return $withdrawal;
    }

    private function allocate(AspirantWithdrawal $withdrawal): void
    {
        $remaining = round((float) $withdrawal->amount, 2);

        foreach ($this->funding->contributionsWithUnspentMoney($withdrawal->candidate_id) as $contribution) {
            if ($remaining <= 0) {
                break;
            }
            $unspent = round((float) $contribution->net_amount - (float) $contribution->spent_amount, 2);
            $take = min($unspent, $remaining);
            $this->funding->createAllocation([
                'aspirant_contribution_id' => $contribution->id,
                'aspirant_withdrawal_id' => $withdrawal->id,
                'amount' => $take,
            ]);
            $remaining = round($remaining - $take, 2);
        }

        if ($remaining > 0) {
            throw ValidationException::withMessages(['action' => 'The aspirant does not have enough confirmed contributions to cover this withdrawal.']);
        }
    }

    private function notifyWithdrawal(AspirantWithdrawal $withdrawal): void
    {
        $candidate = $withdrawal->candidate;
        $money = fn ($value) => 'KES '.number_format((float) $value, 2);

        $this->aspirantFunding->notifyAspirant($candidate, new FundingEmailNotification('aspirant-withdrawal-update', [
            '{candidate_name}' => $candidate->name,
            '{amount}' => $money($withdrawal->amount),
            '{status}' => $withdrawal->status,
            '{usage}' => $withdrawal->usageLabel(),
            '{admin_note}' => $withdrawal->admin_note ?? '',
            '{payout_reference}' => $withdrawal->payout_reference ?? '—',
            '{dashboard_url}' => route('aspirant.support.index'),
        ]));

        if ($withdrawal->status !== 'paid') {
            return;
        }

        foreach ($withdrawal->allocations()->with('contribution.user')->get() as $allocation) {
            $contribution = $allocation->contribution;
            $this->aspirantFunding->notifyContributor($contribution, new FundingEmailNotification('contribution-usage-update', [
                '{contributor_name}' => $contribution->contributor_name,
                '{candidate_name}' => $candidate->name,
                '{amount_used}' => $money($allocation->amount),
                '{usage}' => $withdrawal->usageLabel(),
                '{usage_description}' => $withdrawal->usage_description,
                '{tracking_url}' => route('contributions.track', $contribution->tracking_token),
            ]));
        }
    }

    /**
     * Support page display switches, the spending-limit notice and the
     * campaign spending limit for each position.
     */
    public function pageSettings(): array
    {
        return [
            'display' => $this->aspirantFunding->displaySettings(),
            'defaultNotice' => AspirantFundingService::DEFAULT_SPENDING_NOTICE,
            'positions' => Position::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'campaign_spending_limit']),
        ];
    }

    public function updatePageSettings(array $data): void
    {
        DB::transaction(function () use ($data): void {
            $this->settings->updateOrCreate('funding_show_charges', ! empty($data['show_charges']) ? '1' : '0');
            $this->settings->updateOrCreate('funding_show_spending_limit', ! empty($data['show_spending_limit']) ? '1' : '0');
            $this->settings->updateOrCreate('funding_spending_notice', trim((string) ($data['spending_notice'] ?? '')));

            foreach ((array) ($data['limits'] ?? []) as $positionId => $limit) {
                Position::query()->whereKey((int) $positionId)->update([
                    'campaign_spending_limit' => filled($limit) ? round((float) $limit, 2) : null,
                ]);
            }
        });
    }

    public function charges(): array
    {
        return ['charges' => $this->funding->allCharges()];
    }

    public function createCharge(array $data): FundingCharge
    {
        return $this->funding->createCharge($this->chargeFields($data));
    }

    public function updateCharge(FundingCharge $charge, array $data): void
    {
        $this->funding->updateCharge($charge, $this->chargeFields($data));
    }

    public function deleteCharge(FundingCharge $charge): void
    {
        $this->funding->deleteCharge($charge);
    }

    private function chargeFields(array $data): array
    {
        return [
            'name' => $data['name'],
            'type' => $data['type'],
            'value' => $data['value'],
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }
}
