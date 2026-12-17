<?php

namespace App\Services\Web;

use App\Contracts\Repositories\Admin\SettingRepositoryInterface;
use App\Contracts\Repositories\Web\AspirantFundingRepositoryInterface;
use App\Models\AspirantContribution;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantFundingAgreement;
use App\Models\AspirantWithdrawal;
use App\Models\Candidate;
use App\Models\User;
use App\Notifications\FundingEmailNotification;
use App\Services\Api\OneKittyService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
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

    /**
     * A short contributions summary for the aspirant's public profile, or
     * null when the aspirant does not take contributions.
     *
     * @return array{open: bool, raised: float, contributions: int, goal: ?float, progress: ?int}|null
     */
    /**
     * The redirect_url sent with a checkout payment: ONEKITTY_REDIRECT_URL when
     * set (with our reference and tracking token added), else the contribution's
     * tracking page. It only moves the payer's browser; the callback settles it.
     */
    public function redirectUrlFor(AspirantContribution $contribution): string
    {
        $configured = trim((string) config('services.onekitty.redirect_url'));

        if ($configured === '') {
            return route('contributions.track', $contribution->tracking_token);
        }

        $query = http_build_query(['ref' => $contribution->reference, 'token' => $contribution->tracking_token]);

        return $configured.(str_contains($configured, '?') ? '&' : '?').$query;
    }

    public function profileSummary(Candidate $candidate): ?array
    {
        $account = $this->accountFor($candidate);
        if (! $account || ! in_array($account->status, ['active', 'paused', 'closed'], true)) {
            return null;
        }

        $totals = $this->funding->candidateTotals($candidate->id);
        $goal = (float) ($account->goal_amount ?? 0) > 0 ? (float) $account->goal_amount : null;

        $usage = $this->usageSummary($candidate->id);

        return [
            'open' => $this->acceptsContributions($candidate),
            'raised' => $totals['raised'],
            'contributions' => $totals['contributions'],
            'spent' => $totals['paid_out'],
            'goal' => $goal,
            'progress' => $goal ? min(100, (int) floor($totals['raised'] / $goal * 100)) : null,
            'supporterMonths' => $this->supporterTimeline($this->funding->recentSupporters($candidate->id, 12)),
            'usageMonths' => $this->usageTimeline($usage['recent']),
        ];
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
            'supporters' => $supporters = $this->funding->recentSupporters($candidate->id, 40),
            'supporterMonths' => $this->supporterTimeline($supporters),
            'usage' => $usage = $this->usageSummary($candidate->id),
            'usageMonths' => $this->usageTimeline($usage['recent']),
            'charges' => $this->funding->activeCharges(),
            'presets' => config('funding.preset_amounts', []),
            'channels' => config('funding.channels', []),
            'minAmount' => (int) config('funding.min_contribution', 10),
            'maxAmount' => (int) config('funding.max_contribution', 150000),
        ];
    }

    /**
     * Paid contributions for the public timeline: a section per month and,
     * inside it, one thread per day with that day's contributions.
     *
     * @return Collection<string, array{date: Carbon, days: Collection<int, array{day: Carbon, items: Collection, total: float}>}>
     */
    public function supporterTimeline(Collection $supporters): Collection
    {
        return $this->threadByDay($supporters);
    }

    /**
     * Paid-out withdrawals laid out the same way: what the money was spent on, day by day.
     */
    public function usageTimeline(Collection $withdrawals): Collection
    {
        return $this->threadByDay($withdrawals);
    }

    /**
     * A section per month of the items' paid_at and, inside it, one thread per day.
     */
    private function threadByDay(Collection $items): Collection
    {
        return $items
            ->filter(fn ($item) => $item->paid_at !== null)
            ->sortByDesc('paid_at')
            ->groupBy(fn ($item) => $item->paid_at->format('Y-m'))
            ->map(fn (Collection $month) => [
                'date' => $month->first()->paid_at,
                'days' => $month->groupBy(fn ($item) => $item->paid_at->toDateString())
                    ->map(fn (Collection $day) => [
                        'day' => $day->first()->paid_at,
                        'items' => $day->values(),
                        'total' => (float) $day->sum('amount'),
                    ])->values(),
            ]);
    }

    /**
     * What the platform keeps from a contribution of $gross, per the
     * admin's active charges. Charges never exceed the contribution.
     */
    public function feesFor(float $gross, string $appliesTo = 'contribution'): array
    {
        $breakdown = [];
        $total = 0.0;

        foreach ($this->funding->activeCharges($appliesTo) as $charge) {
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
            $result = $this->onekitty->contribute($contribution, $this->redirectUrlFor($contribution));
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
     * OneKitty's CallbackPayloadOnekitty: the only thing that settles a
     * contribution. result_code "0" or "00" means the money reached the
     * kitty; anything else means the payment failed. Returns a short status
     * for the response.
     */
    public function handleCallback(array $payload, ?string $token, ?string $ip = null): string
    {
        $contribution = null;
        try {
            $result = $this->settleCallback($payload, $token, $contribution);
        } catch (\Throwable $e) {
            Log::error('OneKitty callback could not be recorded', ['error' => $e->getMessage(), 'payload' => $payload]);
            $result = 'error';
        }

        // Every call is logged so an admin can see whether, and how, OneKitty
        // is reaching the site.
        try {
            $this->funding->logCallback([
                'result' => $result,
                'reference' => mb_substr((string) (($payload['third_party_reference'] ?? null) ?: ($payload['request_reference'] ?? null) ?: ($payload['payment_ref'] ?? '')), 0, 120) ?: null,
                'result_code' => mb_substr((string) ($payload['result_code'] ?? ''), 0, 20) ?: null,
                'aspirant_contribution_id' => $contribution?->id,
                'ip_address' => $ip,
                'payload' => $payload,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Could not log a OneKitty callback', ['error' => $e->getMessage()]);
        }

        Log::info('OneKitty callback', ['result' => $result, 'reference' => $payload['third_party_reference'] ?? null, 'ip' => $ip]);

        return $result;
    }

    /**
     * What a GET on the callback URL reports: that the route is live and
     * whether the token in the URL is the one this site expects.
     */
    public function callbackEndpointCheck(?string $token): array
    {
        $expected = $this->onekitty->callbackToken();

        return [
            'endpoint' => 'OneKitty contribution callback',
            'reachable' => true,
            'method' => 'OneKitty must POST CallbackPayloadOnekitty here',
            'token' => match (true) {
                $expected === null => 'not required (ONEKITTY_CALLBACK_TOKEN is empty)',
                blank($token) => 'missing: add ?token=<ONEKITTY_CALLBACK_TOKEN> to the URL',
                hash_equals($expected, (string) $token) => 'accepted',
                default => 'wrong: it does not match ONEKITTY_CALLBACK_TOKEN',
            },
        ];
    }

    private function settleCallback(array $payload, ?string $token, ?AspirantContribution &$contribution): string
    {
        $expected = $this->onekitty->callbackToken();
        if ($expected !== null && ! hash_equals($expected, (string) $token)) {
            return 'forbidden';
        }

        $contribution = $this->contributionForCallback($payload);
        if (! $contribution) {
            Log::info('OneKitty callback for an unknown reference', [
                'reference' => $payload['third_party_reference'] ?? null,
                'request_reference' => $payload['request_reference'] ?? null,
            ]);

            return 'unknown';
        }

        $kittyId = $this->onekitty->kittyId();
        if ($kittyId && isset($payload['kitty_id']) && (int) $payload['kitty_id'] !== $kittyId) {
            Log::warning('OneKitty callback for another kitty', ['reference' => $contribution->reference, 'kitty_id' => $payload['kitty_id']]);

            return 'ignored';
        }

        $succeeded = in_array(trim((string) ($payload['result_code'] ?? '')), ['0', '00'], true);

        return $this->applyResult($contribution, $succeeded ? 'paid' : 'failed', $this->callbackAmount($payload, (float) $contribution->amount), [
            'transaction_code' => ($payload['transaction_code'] ?? null) ?: null,
            'payment_ref' => ($payload['payment_ref'] ?? null) ?: null,
            'result_desc' => ($payload['result_desc'] ?? null) ?: ($succeeded ? null : 'The payment was not completed.'),
            'gateway_charges' => isset($payload['charges_total']) && $payload['charges_total'] !== '' ? (float) $payload['charges_total'] : null,
            'callback' => $payload,
        ]);
    }

    /**
     * The amount a success callback reports, read leniently: a callback with
     * no amount, or one that adds or removes OneKitty's own charges_total,
     * still counts as the amount we asked for. Anything else is returned as
     * is so applyResult flags the mismatch.
     */
    private function callbackAmount(array $payload, float $expected): float
    {
        $raw = $payload['amount'] ?? null;
        if ($raw === null || $raw === '' || ! is_numeric($raw)) {
            return $expected;
        }

        $amount = (float) $raw;
        $charges = is_numeric($payload['charges_total'] ?? null) ? (float) $payload['charges_total'] : 0.0;

        foreach ([$amount, $amount - $charges, $amount + $charges] as $candidate) {
            if (abs($candidate - $expected) < 0.01) {
                return $expected;
            }
        }

        return $amount;
    }

    /**
     * Match a callback by the external_ref we sent (echoed as
     * third_party_reference), then by OneKitty's payment_ref, then by the
     * STK request ID OneKitty gave us when the payment started.
     */
    private function contributionForCallback(array $payload): ?AspirantContribution
    {
        foreach (['third_party_reference', 'payment_ref'] as $field) {
            if (filled($payload[$field] ?? null) && ($found = $this->funding->contributionByReference((string) $payload[$field]))) {
                return $found;
            }
        }

        return filled($payload['request_reference'] ?? null)
            ? $this->funding->contributionByCheckoutRequestId((string) $payload['request_reference'])
            : null;
    }

    /**
     * The contribution as it stands now. Status changes only arrive through
     * the OneKitty callback; this never calls OneKitty.
     */
    public function refresh(AspirantContribution $contribution): AspirantContribution
    {
        return $contribution->refresh();
    }

    /**
     * Contributions still waiting after a day never got a callback: mark
     * them failed so they stop showing as pending. A late success callback
     * still records the payment.
     */
    public function expireStalePending(int $hours = 24): int
    {
        $expired = 0;
        foreach ($this->funding->stalePendingContributions(now()->subHours($hours)) as $contribution) {
            $this->funding->updateContribution($contribution, [
                'status' => 'failed',
                'result_desc' => 'No payment confirmation was received from OneKitty.',
            ]);
            $expired++;
        }

        return $expired;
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
                    ? 'Still waiting for the payment confirmation. If you completed the payment, it will be recorded here automatically and you will get a receipt.'
                    : 'Waiting for payment confirmation…',
            },
        ];
    }

    public function contributionsForUser(User $user): array
    {
        $contributions = $this->funding->contributionsForUser($user->id);
        $paid = $contributions->where('status', 'paid')->filter(fn (AspirantContribution $c) => $c->candidate !== null);

        return [
            'contributions' => $contributions,
            'totalGiven' => round((float) $paid->sum('amount'), 2),
            'aspirants' => $paid->groupBy('candidate_id')
                ->map(function (Collection $mine) {
                    $candidate = $mine->first()->candidate;
                    $totals = $this->funding->candidateTotals($candidate->id);

                    return [
                        'candidate' => $candidate,
                        'given' => round((float) $mine->sum('amount'), 2),
                        'count' => $mine->count(),
                        'lastAt' => $mine->max('paid_at'),
                        'raised' => $totals['raised'],
                        'spent' => $totals['paid_out'],
                        'supporters' => $totals['contributions'],
                    ];
                })
                ->sortByDesc('lastAt')
                ->values(),
        ];
    }

    /**
     * Contributing to an aspirant attaches the contributor to them: they can
     * follow every contribution the aspirant receives and every payment made
     * from the money, laid out like the aspirant's own history.
     */
    public function contributorTrackerData(User $user, Candidate $candidate): ?array
    {
        if (! $this->funding->userHasPaidContribution($user->id, $candidate->id)) {
            return null;
        }

        $mine = $this->funding->contributionsForUser($user->id)
            ->where('candidate_id', $candidate->id)
            ->values();
        $withdrawals = $this->funding->paidWithdrawalsForCandidate($candidate->id, 500);

        return [
            'candidate' => $candidate,
            'account' => $this->accountFor($candidate),
            'totals' => $this->funding->candidateTotals($candidate->id),
            'mine' => $mine,
            'myGiven' => round((float) $mine->where('status', 'paid')->sum('amount'), 2),
            'supporterMonths' => $this->supporterTimeline($this->funding->recentSupporters($candidate->id, 500)),
            'usageMonths' => $this->usageTimeline($withdrawals),
            'byCategory' => $withdrawals->groupBy('usage_category')
                ->map(fn ($group, $key) => [
                    'label' => config('funding.usage_categories.'.$key, ucfirst((string) $key)),
                    'amount' => round((float) $group->sum('amount'), 2),
                ])
                ->sortByDesc('amount')
                ->values(),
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
            'recent' => $withdrawals->take(12),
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
            'withdrawalCharges' => $this->funding->activeCharges('withdrawal'),
            'activity' => $this->activitySeries($candidate->id),
            'minWithdrawal' => (int) config('funding.min_withdrawal', 100),
            'kittyConfigured' => $this->onekitty->isConfigured(),
            'needsAgreement' => $this->needsAgreement($candidate),
            'agreementTerms' => $this->agreementTerms($candidate),
            'agreementVersion' => $this->agreementVersion(),
            'signedAgreement' => $this->latestAgreement($candidate),
        ];
    }

    /**
     * Money in (paid contributions, gross) and money spent (paid withdrawals)
     * per day when the activity spans two months or less, otherwise per
     * month, with running totals for the line chart.
     *
     * @return array{labels: array<int, string>, raised: array<int, float>, spent: array<int, float>, raisedTotal: array<int, float>, spentTotal: array<int, float>, byCategory: array<int, array{label: string, amount: float}>, unit: string}
     */
    public function activitySeries(int $candidateId): array
    {
        $activity = $this->funding->activityForCandidate($candidateId);
        $contributions = $activity['contributions']->filter(fn ($c) => $c->paid_at);
        $withdrawals = $activity['withdrawals']->filter(fn ($w) => $w->paid_at);

        $dates = $contributions->pluck('paid_at')->merge($withdrawals->pluck('paid_at'));
        if ($dates->isEmpty()) {
            return ['labels' => [], 'raised' => [], 'spent' => [], 'raisedTotal' => [], 'spentTotal' => [], 'byCategory' => [], 'unit' => 'day'];
        }

        $tz = 'Africa/Nairobi';
        $first = $dates->min()->copy()->timezone($tz);
        $last = now($tz);
        $daily = $first->diffInDays($last) <= 62;
        $cursor = $daily ? $first->copy()->startOfDay() : $first->copy()->startOfMonth();
        $keyOf = fn ($date) => $date->copy()->timezone($tz)->format($daily ? 'Y-m-d' : 'Y-m');

        $raisedBy = $contributions->groupBy(fn ($c) => $keyOf($c->paid_at))->map(fn ($g) => round((float) $g->sum('amount'), 2));
        $spentBy = $withdrawals->groupBy(fn ($w) => $keyOf($w->paid_at))->map(fn ($g) => round((float) $g->sum('amount'), 2));

        $series = ['labels' => [], 'raised' => [], 'spent' => [], 'raisedTotal' => [], 'spentTotal' => []];
        $raisedRunning = $spentRunning = 0.0;
        while ($cursor->lte($last)) {
            $key = $cursor->format($daily ? 'Y-m-d' : 'Y-m');
            $raised = (float) ($raisedBy[$key] ?? 0);
            $spent = (float) ($spentBy[$key] ?? 0);
            $raisedRunning = round($raisedRunning + $raised, 2);
            $spentRunning = round($spentRunning + $spent, 2);

            $series['labels'][] = $cursor->format($daily ? 'd M' : 'M Y');
            $series['raised'][] = $raised;
            $series['spent'][] = $spent;
            $series['raisedTotal'][] = $raisedRunning;
            $series['spentTotal'][] = $spentRunning;

            $daily ? $cursor->addDay() : $cursor->addMonth();
        }

        $series['byCategory'] = $withdrawals->groupBy('usage_category')
            ->map(fn ($group, $key) => [
                'label' => config('funding.usage_categories.'.$key, ucfirst((string) $key)),
                'amount' => round((float) $group->sum('amount'), 2),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();
        $series['unit'] = $daily ? 'day' : 'month';

        return $series;
    }

    /**
     * Ask for contributions to be switched on, or update what supporters
     * read. A new request carries the signed undertaking (see needsAgreement).
     *
     * @param  array{ip?: string|null, user_agent?: string|null}  $context
     */
    public function requestActivation(Candidate $candidate, User $user, array $data, array $context = []): AspirantFundingAccount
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

        $needsAgreement = $this->needsAgreement($candidate);
        if ($needsAgreement && blank($data['signature_name'] ?? null)) {
            throw ValidationException::withMessages(['signature_name' => 'Sign the Code of Conduct and Funds Undertaking to send your request.']);
        }

        return DB::transaction(function () use ($candidate, $user, $fields, $data, $context, $needsAgreement) {
            $account = $this->funding->saveAccount($candidate->id, $fields + [
                'status' => 'requested',
                'requested_by' => $user->id,
                'requested_at' => now(),
            ]);

            if ($needsAgreement) {
                $body = $this->agreementTerms($candidate);
                $this->funding->createAgreement([
                    'candidate_id' => $candidate->id,
                    'user_id' => $user->id,
                    'funding_account_id' => $account->id,
                    'version' => $this->agreementVersion(),
                    'signed_name' => trim((string) $data['signature_name']),
                    'signed_at' => now(),
                    'ip_address' => $context['ip'] ?? null,
                    'user_agent' => isset($context['user_agent']) ? mb_substr((string) $context['user_agent'], 0, 500) : null,
                    'content_hash' => hash('sha256', $body),
                    'body' => $body,
                ]);
            }

            return $account;
        });
    }

    public function agreementVersion(): string
    {
        return (string) config('funding.agreement.version', '1');
    }

    /**
     * A new request needs the current version of the undertaking signed.
     * Aspirants already receiving contributions are not asked again.
     */
    public function needsAgreement(Candidate $candidate): bool
    {
        $account = $this->accountFor($candidate);
        if ($account && in_array($account->status, ['active', 'paused'], true)) {
            return false;
        }

        return $this->funding->latestAgreement($candidate->id, $this->agreementVersion()) === null;
    }

    public function latestAgreement(Candidate $candidate): ?AspirantFundingAgreement
    {
        return $this->funding->latestAgreement($candidate->id);
    }

    /** The undertaking's terms for this aspirant, as HTML. */
    public function agreementTerms(Candidate $candidate): string
    {
        return view('aspirants.funding.agreement._terms', [
            'candidateName' => $candidate->name,
            'positionLabel' => $candidate->position?->name,
        ])->render();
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

            // Withdrawal fees come out of the amount withdrawn.
            $fees = $this->feesFor($amount, 'withdrawal');
            if ($fees['net'] <= 0) {
                throw ValidationException::withMessages(['amount' => 'After withdrawal fees of KES '.number_format($fees['total'], 2).' nothing would be paid out. Withdraw a larger amount.']);
            }

            return $this->funding->createWithdrawal([
                'candidate_id' => $candidate->id,
                'requested_by' => $user->id,
                'amount' => $amount,
                'fees_total' => $fees['total'],
                'fee_breakdown' => $fees['breakdown'],
                'net_amount' => $fees['net'],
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
