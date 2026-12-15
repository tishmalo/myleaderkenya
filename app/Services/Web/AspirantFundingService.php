<?php

namespace App\Services\Web;

use App\Contracts\Repositories\Admin\SettingRepositoryInterface;
use App\Contracts\Repositories\Web\AspirantFundingRepositoryInterface;
use App\Models\AspirantContribution;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantWithdrawal;
use App\Models\Candidate;
use App\Models\User;
use App\Notifications\FundingEmailNotification;
use App\Services\Api\OneKittyService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Aspirant contributions through the platform's OneKitty kitty: taking
 * contributions, confirming them, the aspirant's balance and withdrawals,
 * and the usage trail contributors can follow.
 */
class AspirantFundingService
{
    public const DEFAULT_SPENDING_NOTICE = 'Kenya\'s election campaign financing rules cap how much an aspirant may spend on a campaign. For aspirants vying for the {position} seat, the spending limit is {limit}.';

    public function __construct(
        private AspirantFundingRepositoryInterface $funding,
        private OneKittyService $onekitty,
        private SettingRepositoryInterface $settings,
    ) {}

    /**
     * What the admin has chosen to show on the public support page.
     *
     * @return array{show_charges: bool, show_spending_limit: bool, spending_notice: string}
     */
    public function displaySettings(): array
    {
        return [
            'show_charges' => $this->settings->getByKey('funding_show_charges') === '1',
            'show_spending_limit' => ($this->settings->getByKey('funding_show_spending_limit') ?? '1') === '1',
            'spending_notice' => filled($notice = $this->settings->getByKey('funding_spending_notice'))
                ? $notice
                : self::DEFAULT_SPENDING_NOTICE,
        ];
    }

    /**
     * The campaign spending limit for the candidate's position, with how much
     * has been raised against it, or null when no limit is set.
     */
    public function spendingLimitFor(Candidate $candidate, array $totals, ?array $display = null): ?array
    {
        $display ??= $this->displaySettings();
        $candidate->loadMissing('position');
        $limit = (float) ($candidate->position?->campaign_spending_limit ?? 0);

        if ($limit <= 0) {
            return null;
        }

        $raised = (float) ($totals['raised'] ?? 0);
        $formatted = 'KES '.number_format($limit, 0);

        return [
            'limit' => $limit,
            'position' => $candidate->position->name,
            'raised' => $raised,
            'remaining' => max(0, round($limit - $raised, 2)),
            'percent' => min(100, (int) floor($raised / $limit * 100)),
            'message' => strtr($display['spending_notice'], [
                '{position}' => $candidate->position->name,
                '{limit}' => $formatted,
                '{aspirant}' => $candidate->name,
            ]),
        ];
    }

    // ── Public ──────────────────────────────────────────────────────────

    public function accountFor(Candidate $candidate): ?AspirantFundingAccount
    {
        return $this->funding->accountForCandidate($candidate->id);
    }

    public function contributionByToken(string $token): ?AspirantContribution
    {
        return strlen($token) === 48 ? $this->funding->contributionByToken($token) : null;
    }

    public function acceptsContributions(Candidate $candidate): bool
    {
        return (bool) $this->accountFor($candidate)?->isActive() && $this->onekitty->isConfigured();
    }

    public function supportPageData(Candidate $candidate): array
    {
        $account = $this->accountFor($candidate);
        $totals = $this->funding->candidateTotals($candidate->id);
        $display = $this->displaySettings();

        return [
            'display' => $display,
            'spendingLimit' => $display['show_spending_limit'] ? $this->spendingLimitFor($candidate, $totals, $display) : null,
            'candidate' => $candidate,
            'account' => $account,
            'open' => $this->acceptsContributions($candidate),
            'totals' => $totals,
            'supporters' => $this->funding->recentSupporters($candidate->id),
            'usage' => $this->usageSummary($candidate->id),
            'charges' => $this->funding->activeCharges(),
            'presets' => config('funding.preset_amounts', []),
            'channels' => config('funding.channels', []),
            'minAmount' => (int) config('funding.min_contribution', 10),
            'maxAmount' => (int) config('funding.max_contribution', 150000),
        ];
    }

    /**
     * What the platform keeps from a contribution of $gross, per the
     * admin's active charges. Charges never exceed the contribution.
     */
    public function feesFor(float $gross): array
    {
        $breakdown = [];
        $total = 0.0;

        foreach ($this->funding->activeCharges() as $charge) {
            $amount = min($charge->amountFor($gross), max(0, round($gross - $total, 2)));
            $breakdown[] = ['name' => $charge->name, 'rate' => $charge->label(), 'amount' => $amount];
            $total = round($total + $amount, 2);
        }

        return ['breakdown' => $breakdown, 'total' => $total, 'net' => round($gross - $total, 2)];
    }

    public function startContribution(Candidate $candidate, ?User $user, array $data): AspirantContribution
    {
        if (! $this->acceptsContributions($candidate)) {
            throw ValidationException::withMessages(['amount' => 'This aspirant is not receiving contributions right now.']);
        }

        $phone = OneKittyService::normalizePhone((string) $data['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => 'Enter a valid Kenyan phone number, e.g. 0712 345 678.']);
        }

        $amount = (float) (int) $data['amount'];
        $fees = $this->feesFor($amount);

        $contribution = $this->funding->createContribution([
            'candidate_id' => $candidate->id,
            'user_id' => $user?->id,
            'reference' => $this->newReference(),
            'tracking_token' => Str::random(48),
            'contributor_name' => trim((string) ($data['name'] ?? '')) ?: ($user?->name ?? 'Supporter'),
            'contributor_phone' => $phone,
            'contributor_email' => ($data['email'] ?? null) ?: $user?->email,
            'is_anonymous' => (bool) ($data['anonymous'] ?? false),
            'message' => ($data['message'] ?? null) ?: null,
            'channel' => $data['channel'],
            'amount' => $amount,
            'fees_total' => $fees['total'],
            'net_amount' => $fees['net'],
            'fee_breakdown' => $fees['breakdown'],
            'currency' => config('funding.currency', 'KES'),
            'status' => 'pending',
        ]);

        try {
            $result = $this->onekitty->contribute($contribution, route('contributions.track', $contribution->tracking_token));
        } catch (ValidationException $e) {
            $this->funding->updateContribution($contribution, [
                'status' => 'failed',
                'result_desc' => Str::limit(collect($e->errors())->flatten()->first() ?? 'Payment could not be started.', 250),
            ]);
            throw $e;
        }

        $this->funding->updateContribution($contribution, [
            'payment_ref' => $result['payment_ref'],
            'checkout_request_id' => $result['checkout_request_id'] ?? null,
            'checkout_url' => $result['checkout_url'],
            'gateway_response' => ['request' => $result['raw']],
        ]);

        return $contribution->refresh();
    }

    /**
     * OneKitty callback. Returns a short status for the log/response.
     */
    public function handleCallback(array $payload, ?string $token): string
    {
        $expected = $this->onekitty->callbackToken();
        if ($expected !== null && ! hash_equals($expected, (string) $token)) {
            return 'forbidden';
        }

        $reference = (string) ($payload['third_party_reference'] ?? '');
        $contribution = $reference !== '' ? $this->funding->contributionByReference($reference) : null;
        if (! $contribution && filled($payload['payment_ref'] ?? null)) {
            $contribution = $this->funding->contributionByReference((string) $payload['payment_ref']);
        }
        if (! $contribution && filled($payload['request_reference'] ?? null)) {
            $contribution = $this->funding->contributionByCheckoutRequestId((string) $payload['request_reference']);
        }
        if (! $contribution) {
            Log::info('OneKitty callback for an unknown reference', ['reference' => $reference]);

            return 'unknown';
        }

        $kittyId = $this->onekitty->kittyId();
        if ($kittyId && isset($payload['kitty_id']) && (int) $payload['kitty_id'] !== $kittyId) {
            Log::warning('OneKitty callback for another kitty', ['reference' => $reference, 'kitty_id' => $payload['kitty_id']]);

            return 'ignored';
        }

        $resultCode = (string) ($payload['result_code'] ?? '');
        $claimsSuccess = in_array($resultCode, ['0', '00'], true);
        $details = [
            'transaction_code' => $payload['transaction_code'] ?? null,
            'payment_ref' => $payload['payment_ref'] ?? null,
            'result_desc' => $payload['result_desc'] ?? null,
            'gateway_charges' => isset($payload['charges_total']) ? (float) $payload['charges_total'] : null,
            'callback' => $payload,
        ];

        // The callback is not signed: when we can, take OneKitty's own record
        // of the transaction over what the callback says.
        if ($this->onekitty->canVerify()) {
            $lookup = $this->onekitty->lookupTransaction($contribution->reference, $contribution->checkout_request_id);
            $verified = $lookup['transaction'];
            if ($verified) {
                return $this->applyResult($contribution, $verified['status'], $verified['amount'], array_merge($details, [
                    'transaction_code' => $verified['transaction_code'] ?: $details['transaction_code'],
                    'gateway_charges' => $verified['charges'] ?? $details['gateway_charges'],
                    'verification' => $verified['raw'],
                ]));
            }
            // OneKitty could not be asked (e.g. a rejected secret key). A callback
            // that carried our secret callback token is then trusted, so a real
            // payment is not left pending for ever.
            if (! $lookup['checked'] && $expected !== null) {
                return $this->applyResult($contribution, $claimsSuccess ? 'paid' : 'failed', (float) ($payload['amount'] ?? 0), $details);
            }
            if ($claimsSuccess) {
                // Not visible yet; leave pending for the reconcile run.
                $this->funding->updateContribution($contribution, ['gateway_response' => array_merge((array) $contribution->gateway_response, ['callback' => $payload])]);

                return 'unverified';
            }
        }

        return $this->applyResult($contribution, $claimsSuccess ? 'paid' : 'failed', (float) ($payload['amount'] ?? 0), $details);
    }

    /**
     * Re-checks a pending contribution with OneKitty (rate-limited per row).
     */
    public function refresh(AspirantContribution $contribution, bool $force = false): AspirantContribution
    {
        if ($contribution->status !== 'pending' || ! $this->onekitty->canVerify()) {
            return $contribution;
        }
        if (! $force && $contribution->last_checked_at && $contribution->last_checked_at->gt(now()->subSeconds(15))) {
            return $contribution;
        }

        $this->funding->updateContribution($contribution, ['last_checked_at' => now()]);
        $lookup = $this->onekitty->lookupTransaction($contribution->reference, $contribution->checkout_request_id);
        $verified = $lookup['transaction'];
        if ($verified && $verified['status'] !== 'pending') {
            $this->applyResult($contribution, $verified['status'], $verified['amount'], [
                'transaction_code' => $verified['transaction_code'],
                'payment_ref' => $verified['payment_ref'],
                'gateway_charges' => $verified['charges'],
                'verification' => $verified['raw'],
            ]);
        } elseif ($lookup['checked'] && ! $verified && $contribution->created_at->lt(now()->subDay())) {
            // Only when OneKitty answered and has no such payment; a failed
            // check never marks money that may have been paid as failed.
            $this->funding->updateContribution($contribution, ['status' => 'failed', 'result_desc' => 'No payment was received.']);
        }

        return $contribution->refresh();
    }

    public function reconcilePending(int $limit = 50): int
    {
        $settled = 0;
        foreach ($this->funding->pendingContributionsToCheck($limit) as $contribution) {
            if ($this->refresh($contribution, true)->status !== 'pending') {
                $settled++;
            }
        }

        return $settled;
    }

    private function applyResult(AspirantContribution $contribution, string $status, float $amount, array $details): string
    {
        $outcome = DB::transaction(function () use ($contribution, $status, $amount, $details): string {
            $row = $this->funding->lockedContributionByReference($contribution->reference);
            if (! $row || $row->status === 'paid') {
                return 'already-paid';
            }

            $gateway = array_merge((array) $row->gateway_response, array_filter([
                'callback' => $details['callback'] ?? null,
                'verification' => $details['verification'] ?? null,
            ]));
            $update = array_filter([
                'transaction_code' => $details['transaction_code'] ?? null,
                'payment_ref' => $details['payment_ref'] ?? null,
                'result_desc' => isset($details['result_desc']) ? Str::limit((string) $details['result_desc'], 250) : null,
                'gateway_charges' => $details['gateway_charges'] ?? null,
            ], fn ($value) => $value !== null && $value !== '') + ['gateway_response' => $gateway];

            if ($status === 'pending') {
                $this->funding->updateContribution($row, $update);

                return 'pending';
            }

            if ($status === 'paid' && abs($amount - (float) $row->amount) >= 0.01) {
                Log::warning('OneKitty amount mismatch', ['reference' => $row->reference, 'expected' => $row->amount, 'received' => $amount]);
                $this->funding->updateContribution($row, array_merge($update, ['status' => 'failed', 'result_desc' => 'The amount received did not match the contribution.']));

                return 'mismatch';
            }

            $this->funding->updateContribution($row, array_merge($update, [
                'status' => $status,
                'paid_at' => $status === 'paid' ? now() : null,
            ]));

            return $status;
        });

        if ($outcome === 'paid') {
            $this->notifyContributionPaid($contribution->refresh());
        }

        return $outcome;
    }

    private function notifyContributionPaid(AspirantContribution $contribution): void
    {
        if ($contribution->notified_at) {
            return;
        }
        $this->funding->updateContribution($contribution, ['notified_at' => now()]);
        $candidate = $contribution->candidate;
        $money = fn ($value) => 'KES '.number_format((float) $value, 2);

        $this->notifyAspirant($candidate, new FundingEmailNotification('aspirant-contribution-received', [
            '{candidate_name}' => $candidate->name,
            '{contributor_name}' => $contribution->displayName(),
            '{amount}' => $money($contribution->amount),
            '{net_amount}' => $money($contribution->net_amount),
            '{message}' => $contribution->message ?? '',
            '{dashboard_url}' => route('aspirant.support.index'),
        ]));

        $receipt = new FundingEmailNotification('contribution-receipt', [
            '{contributor_name}' => $contribution->contributor_name,
            '{candidate_name}' => $candidate->name,
            '{amount}' => $money($contribution->amount),
            '{fees}' => $money($contribution->fees_total),
            '{net_amount}' => $money($contribution->net_amount),
            '{reference}' => $contribution->reference,
            '{tracking_url}' => route('contributions.track', $contribution->tracking_token),
        ]);
        $this->notifyContributor($contribution, $receipt);
    }

    public function notifyAspirant(Candidate $candidate, FundingEmailNotification $notification): void
    {
        if ($candidate->user) {
            $candidate->user->notify($notification);
        } elseif (filled($candidate->email)) {
            Notification::route('mail', $candidate->email)->notify($notification);
        }
    }

    public function notifyContributor(AspirantContribution $contribution, FundingEmailNotification $notification): void
    {
        if ($contribution->user) {
            $contribution->user->notify($notification);
        } elseif (filled($contribution->contributor_email)) {
            Notification::route('mail', $contribution->contributor_email)->notify($notification);
        }
    }

    public function trackingData(AspirantContribution $contribution): array
    {
        $contribution->load(['allocations.withdrawal.receipts']);
        $spent = round((float) $contribution->allocations->sum('amount'), 2);

        return [
            'contribution' => $contribution,
            'candidate' => $contribution->candidate,
            'allocations' => $contribution->allocations->sortByDesc(fn ($a) => $a->withdrawal?->paid_at)->values(),
            'spent' => $spent,
            'unspent' => max(0, round((float) $contribution->net_amount - $spent, 2)),
        ];
    }

    /**
     * A guest contribution joins the account of a signed-in user with the
     * same email when they open its tracking link.
     */
    public function claimForUser(AspirantContribution $contribution, ?User $user): void
    {
        if ($user && ! $contribution->user_id && filled($contribution->contributor_email)
            && strcasecmp((string) $contribution->contributor_email, (string) $user->email) === 0) {
            $this->funding->updateContribution($contribution, ['user_id' => $user->id]);
        }
    }

    public function statusPayload(AspirantContribution $contribution): array
    {
        return [
            'status' => $contribution->status,
            'message' => match ($contribution->status) {
                'paid' => 'Payment received. Thank you!',
                'failed' => $contribution->result_desc ?: 'The payment was not completed.',
                default => $contribution->created_at->lt(now()->subMinutes(2))
                    ? 'Still confirming your payment with OneKitty. If you have paid, it will be recorded here automatically, and you will get a receipt.'
                    : 'Waiting for payment confirmation…',
            },
        ];
    }

    public function contributionsForUser(User $user): array
    {
        $contributions = $this->funding->contributionsForUser($user->id);

        return [
            'contributions' => $contributions,
            'totalGiven' => round((float) $contributions->where('status', 'paid')->sum('amount'), 2),
        ];
    }

    private function usageSummary(int $candidateId): array
    {
        $withdrawals = $this->funding->paidWithdrawalsForCandidate($candidateId, 100);

        return [
            'byCategory' => $withdrawals->groupBy('usage_category')
                ->map(fn ($group, $key) => [
                    'label' => config('funding.usage_categories.'.$key, ucfirst((string) $key)),
                    'amount' => round((float) $group->sum('amount'), 2),
                ])
                ->sortByDesc('amount')
                ->values(),
            'recent' => $withdrawals->take(6),
        ];
    }

    private function newReference(): string
    {
        do {
            $reference = 'MLK'.now()->format('ymd').Str::upper(Str::random(8));
        } while ($this->funding->referenceExists($reference));

        return $reference;
    }

    // ── Aspirant dashboard ──────────────────────────────────────────────

    public function dashboardData(Candidate $candidate): array
    {
        $totals = $this->funding->candidateTotals($candidate->id);

        return [
            'account' => $this->accountFor($candidate),
            'totals' => $totals,
            'spendingLimit' => $this->spendingLimitFor($candidate, $totals),
            'contributions' => $this->funding->contributionsForCandidate($candidate->id),
            'withdrawals' => $this->funding->withdrawalsForCandidate($candidate->id),
            'usageCategories' => config('funding.usage_categories', []),
            'payoutMethods' => config('funding.payout_methods', []),
            'charges' => $this->funding->activeCharges(),
            'minWithdrawal' => (int) config('funding.min_withdrawal', 100),
            'kittyConfigured' => $this->onekitty->isConfigured(),
        ];
    }

    public function requestActivation(Candidate $candidate, User $user, array $data): AspirantFundingAccount
    {
        $account = $this->accountFor($candidate);
        $fields = [
            'pitch' => $data['pitch'],
            'goal_amount' => $data['goal_amount'] ?? null,
        ];

        if ($account && in_array($account->status, ['active', 'paused'], true)) {
            $account->update($fields);

            return $account;
        }

        return $this->funding->saveAccount($candidate->id, $fields + [
            'status' => 'requested',
            'requested_by' => $user->id,
            'requested_at' => now(),
        ]);
    }

    public function requestWithdrawal(Candidate $candidate, User $user, array $data): AspirantWithdrawal
    {
        return DB::transaction(function () use ($candidate, $user, $data) {
            // Serialise withdrawals per aspirant so two requests cannot both
            // spend the same balance.
            $account = AspirantFundingAccount::query()->where('candidate_id', $candidate->id)->lockForUpdate()->first();
            if (! $account || $account->status === 'requested') {
                throw ValidationException::withMessages(['amount' => 'Contributions are not enabled for your profile yet.']);
            }

            $amount = round((float) $data['amount'], 2);
            $available = $this->funding->candidateTotals($candidate->id)['available'];
            if ($amount > $available) {
                throw ValidationException::withMessages(['amount' => 'You can withdraw at most KES '.number_format($available, 2).'.']);
            }

            return $this->funding->createWithdrawal([
                'candidate_id' => $candidate->id,
                'requested_by' => $user->id,
                'amount' => $amount,
                'usage_category' => $data['usage_category'],
                'usage_description' => $data['usage_description'],
                'payout_method' => $data['payout_method'],
                'payout_account' => $data['payout_account'],
                'status' => 'pending',
            ]);
        });
    }

    public function cancelWithdrawal(Candidate $candidate, int $withdrawalId): void
    {
        $withdrawal = $this->funding->findWithdrawalForCandidate($withdrawalId, $candidate->id) ?? abort(404);
        if ($withdrawal->status !== 'pending') {
            throw ValidationException::withMessages(['withdrawal' => 'Only a pending withdrawal can be cancelled.']);
        }

        $this->funding->updateWithdrawal($withdrawal, ['status' => 'cancelled']);
    }

    public function addReceipt(Candidate $candidate, User $user, int $withdrawalId, ?UploadedFile $file, ?string $note): void
    {
        $withdrawal = $this->funding->findWithdrawalForCandidate($withdrawalId, $candidate->id) ?? abort(404);
        if (! in_array($withdrawal->status, ['approved', 'paid'], true)) {
            throw ValidationException::withMessages(['receipt' => 'Receipts can be added once a withdrawal is approved.']);
        }

        $this->funding->createReceipt([
            'aspirant_withdrawal_id' => $withdrawal->id,
            'file_path' => $file?->store('funding/receipts', 'public'),
            'original_name' => $file ? Str::limit($file->getClientOriginalName(), 200, '') : null,
            'note' => $note ?: null,
            'uploaded_by' => $user->id,
        ]);
    }
}
