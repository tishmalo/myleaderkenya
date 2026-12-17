<?php

namespace App\Repositories\Web;

use App\Contracts\Repositories\Web\AspirantFundingRepositoryInterface;
use App\Models\AspirantContribution;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantWithdrawal;
use App\Models\AspirantWithdrawalReceipt;
use App\Models\ContributionAllocation;
use App\Models\FundingCharge;
use App\Models\OnekittyCallbackLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class AspirantFundingRepository implements AspirantFundingRepositoryInterface
{
    public function accountForCandidate(int $candidateId): ?AspirantFundingAccount
    {
        return AspirantFundingAccount::query()->where('candidate_id', $candidateId)->first();
    }

    public function latestAgreement(int $candidateId, ?string $version = null): ?\App\Models\AspirantFundingAgreement
    {
        return \App\Models\AspirantFundingAgreement::query()
            ->where('candidate_id', $candidateId)
            ->when($version, fn ($q) => $q->where('version', $version))
            ->latest('signed_at')
            ->latest('id')
            ->first();
    }

    public function createAgreement(array $data): \App\Models\AspirantFundingAgreement
    {
        return \App\Models\AspirantFundingAgreement::create($data);
    }

    public function saveAccount(int $candidateId, array $data): AspirantFundingAccount
    {
        return AspirantFundingAccount::query()->updateOrCreate(['candidate_id' => $candidateId], $data);
    }

    public function paginateAccounts(array $filters, int $perPage = 25): LengthAwarePaginator
    {
        $sums = fn (string $column) => AspirantContribution::query()
            ->selectRaw('COALESCE(SUM('.$column.'), 0)')
            ->whereColumn('aspirant_contributions.candidate_id', 'aspirant_funding_accounts.candidate_id')
            ->where('status', 'paid');

        return AspirantFundingAccount::query()
            ->with(['candidate:id,name,slug,position_id', 'candidate.position:id,name', 'latestAgreement:id,aspirant_funding_agreements.candidate_id,signed_at,signed_name,version'])
            ->select('aspirant_funding_accounts.*')
            ->selectSub($sums('amount'), 'raised_total')
            ->selectSub($sums('net_amount'), 'net_total')
            ->selectSub(AspirantWithdrawal::query()->selectRaw('COALESCE(SUM(amount), 0)')
                ->whereColumn('aspirant_withdrawals.candidate_id', 'aspirant_funding_accounts.candidate_id')
                ->whereIn('status', AspirantWithdrawal::COMMITTED), 'withdrawn_total')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->whereHas('candidate', fn ($c) => $c->where('name', 'like', '%'.$search.'%')))
            ->orderByRaw("CASE status WHEN 'requested' THEN 0 WHEN 'active' THEN 1 WHEN 'paused' THEN 2 ELSE 3 END")
            ->latest('updated_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function accountCounts(): array
    {
        return AspirantFundingAccount::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    public function activeCharges(string $appliesTo = 'contribution'): Collection
    {
        return FundingCharge::query()->active()->for($appliesTo)->get();
    }

    public function allCharges(): Collection
    {
        return FundingCharge::query()->orderBy('sort_order')->orderBy('id')->get();
    }

    public function createCharge(array $data): FundingCharge
    {
        return FundingCharge::query()->create($data);
    }

    public function updateCharge(FundingCharge $charge, array $data): bool
    {
        return $charge->update($data);
    }

    public function deleteCharge(FundingCharge $charge): void
    {
        $charge->delete();
    }

    public function createContribution(array $data): AspirantContribution
    {
        return AspirantContribution::query()->create($data);
    }

    public function updateContribution(AspirantContribution $contribution, array $data): bool
    {
        return $contribution->update($data);
    }

    public function contributionByReference(string $reference): ?AspirantContribution
    {
        return AspirantContribution::query()->where('reference', $reference)->first();
    }

    public function contributionByCheckoutRequestId(string $checkoutRequestId): ?AspirantContribution
    {
        return AspirantContribution::query()->where('checkout_request_id', $checkoutRequestId)->first();
    }

    public function lockedContributionByReference(string $reference): ?AspirantContribution
    {
        return AspirantContribution::query()->where('reference', $reference)->lockForUpdate()->first();
    }

    public function contributionByToken(string $token): ?AspirantContribution
    {
        return AspirantContribution::query()
            ->with(['candidate.position', 'candidate.politicalParty'])
            ->where('tracking_token', $token)
            ->first();
    }

    public function referenceExists(string $reference): bool
    {
        return AspirantContribution::query()->where('reference', $reference)->exists();
    }

    public function stalePendingContributions(\DateTimeInterface $before): Collection
    {
        return AspirantContribution::query()
            ->where('status', 'pending')
            ->where('created_at', '<', $before)
            ->orderBy('id')
            ->limit(500)
            ->get();
    }

    public function paginateContributions(array $filters, int $perPage = 30): LengthAwarePaginator
    {
        return AspirantContribution::query()
            ->with('candidate:id,name,slug')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['candidate_id'] ?? null, fn ($q, $id) => $q->where('candidate_id', $id))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($w) => $w
                ->where('reference', 'like', '%'.$search.'%')
                ->orWhere('contributor_name', 'like', '%'.$search.'%')
                ->orWhere('contributor_phone', 'like', '%'.$search.'%')
                ->orWhere('transaction_code', 'like', '%'.$search.'%')))
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function contributionsForCandidate(int $candidateId, int $perPage = 8): LengthAwarePaginator
    {
        return AspirantContribution::query()
            ->where('candidate_id', $candidateId)
            ->withSum('allocations as spent_amount', 'amount')
            ->latest('id')
            ->paginate($perPage, ['*'], 'contributions_page');
    }

    public function contributionsForUser(int $userId, int $limit = 100): Collection
    {
        return AspirantContribution::query()
            ->with(['candidate:id,name,slug,position_id,county,constituency,ward,country,profile_picture', 'candidate.position:id,name'])
            ->withSum('allocations as spent_amount', 'amount')
            ->where('user_id', $userId)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function userHasPaidContribution(int $userId, int $candidateId): bool
    {
        return AspirantContribution::query()
            ->where('user_id', $userId)
            ->where('candidate_id', $candidateId)
            ->paid()
            ->exists();
    }

    public function recentSupporters(int $candidateId, int $limit = 8): Collection
    {
        return AspirantContribution::query()
            ->where('candidate_id', $candidateId)
            ->paid()
            ->latest('paid_at')
            ->limit($limit)
            ->get(['id', 'contributor_name', 'is_anonymous', 'amount', 'message', 'paid_at']);
    }

    public function candidateTotals(int $candidateId): array
    {
        $paid = AspirantContribution::query()->where('candidate_id', $candidateId)->paid()
            ->selectRaw('COUNT(*) as contributions, COALESCE(SUM(amount), 0) as raised, COALESCE(SUM(fees_total), 0) as fees, COALESCE(SUM(net_amount), 0) as net')
            ->first();
        $withdrawals = AspirantWithdrawal::query()->where('candidate_id', $candidateId)
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END), 0) as paid_out, COALESCE(SUM(CASE WHEN status IN ('pending', 'approved') THEN amount ELSE 0 END), 0) as in_review")
            ->first();

        $net = round((float) $paid->net, 2);
        $paidOut = round((float) $withdrawals->paid_out, 2);
        $inReview = round((float) $withdrawals->in_review, 2);

        return [
            'contributions' => (int) $paid->contributions,
            'raised' => round((float) $paid->raised, 2),
            'fees' => round((float) $paid->fees, 2),
            'net' => $net,
            'paid_out' => $paidOut,
            'in_review' => $inReview,
            'available' => max(0, round($net - $paidOut - $inReview, 2)),
        ];
    }

    public function platformTotals(): array
    {
        $paid = AspirantContribution::query()->paid()
            ->selectRaw('COUNT(*) as contributions, COALESCE(SUM(amount), 0) as raised, COALESCE(SUM(fees_total), 0) as fees, COALESCE(SUM(net_amount), 0) as net')
            ->first();

        return [
            'contributions' => (int) $paid->contributions,
            'raised' => round((float) $paid->raised, 2),
            'fees' => round((float) $paid->fees, 2),
            'net' => round((float) $paid->net, 2),
            'paid_out' => round((float) AspirantWithdrawal::query()->where('status', 'paid')->sum('amount'), 2),
            'withdrawal_fees' => round((float) AspirantWithdrawal::query()->where('status', 'paid')->sum('fees_total'), 2),
            'pending_withdrawals' => AspirantWithdrawal::query()->whereIn('status', ['pending', 'approved'])->count(),
            'pending_contributions' => AspirantContribution::query()->where('status', 'pending')->count(),
        ];
    }

    public function activityForCandidate(int $candidateId): array
    {
        return [
            'contributions' => AspirantContribution::query()
                ->where('candidate_id', $candidateId)
                ->paid()
                ->orderBy('paid_at')
                ->get(['id', 'amount', 'net_amount', 'paid_at']),
            'withdrawals' => AspirantWithdrawal::query()
                ->where('candidate_id', $candidateId)
                ->where('status', 'paid')
                ->orderBy('paid_at')
                ->get(['id', 'amount', 'usage_category', 'paid_at']),
        ];
    }

    public function logCallback(array $data): void
    {
        OnekittyCallbackLog::query()->create($data);
    }

    public function recentCallbackLogs(int $limit = 20): Collection
    {
        return OnekittyCallbackLog::query()->latest('id')->limit($limit)->get();
    }

    public function createWithdrawal(array $data): AspirantWithdrawal
    {
        return AspirantWithdrawal::query()->create($data);
    }

    public function updateWithdrawal(AspirantWithdrawal $withdrawal, array $data): bool
    {
        return $withdrawal->update($data);
    }

    public function withdrawalsForCandidate(int $candidateId, int $limit = 50): Collection
    {
        return AspirantWithdrawal::query()
            ->with('receipts')
            ->where('candidate_id', $candidateId)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function findWithdrawalForCandidate(int $withdrawalId, int $candidateId): ?AspirantWithdrawal
    {
        return AspirantWithdrawal::query()->where('candidate_id', $candidateId)->whereKey($withdrawalId)->first();
    }

    public function lockedWithdrawal(int $withdrawalId): ?AspirantWithdrawal
    {
        return AspirantWithdrawal::query()->whereKey($withdrawalId)->lockForUpdate()->first();
    }

    public function paginateWithdrawals(array $filters, int $perPage = 30): LengthAwarePaginator
    {
        return AspirantWithdrawal::query()
            ->with(['candidate:id,name,slug', 'requester:id,name,email', 'reviewer:id,name', 'receipts'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['candidate_id'] ?? null, fn ($q, $id) => $q->where('candidate_id', $id))
            ->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function paidWithdrawalsForCandidate(int $candidateId, int $limit = 20): Collection
    {
        return AspirantWithdrawal::query()
            ->with('receipts')
            ->where('candidate_id', $candidateId)
            ->where('status', 'paid')
            ->latest('paid_at')
            ->limit($limit)
            ->get();
    }

    public function contributionsWithUnspentMoney(int $candidateId): Collection
    {
        return AspirantContribution::query()
            ->where('candidate_id', $candidateId)
            ->paid()
            ->withSum('allocations as spent_amount', 'amount')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->filter(fn (AspirantContribution $c) => round((float) $c->net_amount - (float) $c->spent_amount, 2) > 0)
            ->values();
    }

    public function createAllocation(array $data): ContributionAllocation
    {
        return ContributionAllocation::query()->create($data);
    }

    public function createReceipt(array $data): AspirantWithdrawalReceipt
    {
        return AspirantWithdrawalReceipt::query()->create($data);
    }
}
