<?php

namespace App\Contracts\Repositories\Web;

use App\Models\AspirantContribution;
use App\Models\AspirantFundingAccount;
use App\Models\AspirantWithdrawal;
use App\Models\AspirantWithdrawalReceipt;
use App\Models\ContributionAllocation;
use App\Models\FundingCharge;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface AspirantFundingRepositoryInterface
{
    // Accounts
    public function accountForCandidate(int $candidateId): ?AspirantFundingAccount;
    public function saveAccount(int $candidateId, array $data): AspirantFundingAccount;

    /** The newest agreement the aspirant signed, optionally of one version. */
    public function latestAgreement(int $candidateId, ?string $version = null): ?\App\Models\AspirantFundingAgreement;

    public function createAgreement(array $data): \App\Models\AspirantFundingAgreement;
    public function paginateAccounts(array $filters, int $perPage = 25): LengthAwarePaginator;
    public function accountCounts(): array;

    // Charges
    public function activeCharges(string $appliesTo = 'contribution'): Collection;
    public function allCharges(): Collection;
    public function createCharge(array $data): FundingCharge;
    public function updateCharge(FundingCharge $charge, array $data): bool;
    public function deleteCharge(FundingCharge $charge): void;

    // Contributions
    public function createContribution(array $data): AspirantContribution;
    public function updateContribution(AspirantContribution $contribution, array $data): bool;
    public function contributionByReference(string $reference): ?AspirantContribution;

    public function contributionByCheckoutRequestId(string $checkoutRequestId): ?AspirantContribution;
    public function lockedContributionByReference(string $reference): ?AspirantContribution;
    public function contributionByToken(string $token): ?AspirantContribution;
    public function referenceExists(string $reference): bool;

    public function stalePendingContributions(\DateTimeInterface $before): Collection;
    public function paginateContributions(array $filters, int $perPage = 30): LengthAwarePaginator;
    public function contributionsForCandidate(int $candidateId, int $perPage = 8): LengthAwarePaginator;
    public function contributionsForUser(int $userId, int $limit = 100): Collection;
    public function userHasPaidContribution(int $userId, int $candidateId): bool;
    public function recentSupporters(int $candidateId, int $limit = 8): Collection;
    public function candidateTotals(int $candidateId): array;
    public function platformTotals(): array;

    /**
     * Every paid contribution and every paid or in-review withdrawal of an
     * aspirant, oldest first, for the activity charts and timeline.
     *
     * @return array{contributions: Collection, withdrawals: Collection}
     */
    public function activityForCandidate(int $candidateId): array;

    public function logCallback(array $data): void;

    public function recentCallbackLogs(int $limit = 20): Collection;

    // Withdrawals
    public function createWithdrawal(array $data): AspirantWithdrawal;
    public function updateWithdrawal(AspirantWithdrawal $withdrawal, array $data): bool;
    public function withdrawalsForCandidate(int $candidateId, int $limit = 50): Collection;
    public function findWithdrawalForCandidate(int $withdrawalId, int $candidateId): ?AspirantWithdrawal;
    public function lockedWithdrawal(int $withdrawalId): ?AspirantWithdrawal;
    public function paginateWithdrawals(array $filters, int $perPage = 30): LengthAwarePaginator;
    public function paidWithdrawalsForCandidate(int $candidateId, int $limit = 20): Collection;
    public function contributionsWithUnspentMoney(int $candidateId): Collection;
    public function createAllocation(array $data): ContributionAllocation;
    public function createReceipt(array $data): AspirantWithdrawalReceipt;
}
