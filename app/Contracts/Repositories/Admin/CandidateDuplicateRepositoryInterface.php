<?php

namespace App\Contracts\Repositories\Admin;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;

interface CandidateDuplicateRepositoryInterface
{
    /**
     * Name keys shared by two or more live aspirants. Unless $includeReviewed,
     * groups an admin marked as different people are left out.
     */
    public function duplicateKeysQuery(bool $includeReviewed = false): Builder;

    /**
     * One page of duplicate groups, newest duplicate first: each item has
     * name_key, total and the group's aspirants.
     */
    public function groups(array $filters, int $perPage = 20): LengthAwarePaginator;

    public function groupCount(): int;

    /** @return Collection<int, \App\Models\Candidate> */
    public function membersOf(string $nameKey): Collection;

    /** @param array<int, string> $nameKeys */
    public function keysNeedingReview(array $nameKeys): array;

    public function markReviewed(string $nameKey): int;

    /** Other live aspirants already holding this name key. */
    public function existsOtherThan(string $nameKey, int $candidateId): bool;
}
