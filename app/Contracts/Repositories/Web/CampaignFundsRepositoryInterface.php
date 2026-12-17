<?php

namespace App\Contracts\Repositories\Web;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Contributions and campaign spending across every approved aspirant, for the
 * public tracker. Every method takes the same filters so the figures agree:
 * since (?Carbon), position_id (?int) and county (?string).
 */
interface CampaignFundsRepositoryInterface
{
    /** @return array{raised: float, contributions: int, aspirants: int, spent: float, payments: int} */
    public function totals(array $filters): array;

    /** Paid contributions as (paid_at, amount), oldest first, for the charts. */
    public function contributionPoints(array $filters): Collection;

    /** Paid-out spending as (paid_at, amount, usage_category), oldest first. */
    public function expenditurePoints(array $filters): Collection;

    /** Per aspirant: candidate_id, raised, net, contributions, last_paid_at. */
    public function raisedByAspirant(array $filters): Collection;

    /** Per aspirant: candidate_id => spent. */
    public function spentByAspirant(array $filters): Collection;

    /** The aspirants named in $ids, with position, keyed by id. */
    public function aspirants(array $ids): Collection;

    public function contributionHistory(array $filters, int $perPage, string $pageName): LengthAwarePaginator;

    public function expenditureHistory(array $filters, int $perPage, string $pageName): LengthAwarePaginator;

    /** Counties of aspirants who have received contributions, for the filter. */
    public function fundedCounties(): Collection;
}
