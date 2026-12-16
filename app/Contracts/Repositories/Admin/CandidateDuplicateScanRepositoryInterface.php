<?php

namespace App\Contracts\Repositories\Admin;

use App\Models\CandidateDuplicateScan;
use App\Models\CandidateDuplicateScanGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\LazyCollection;

interface CandidateDuplicateScanRepositoryInterface
{
    /** Every live aspirant with the fields a scan compares, lowest id first. */
    public function scannableCandidates(): LazyCollection;

    /** @return array<string, true> "smallerId-largerId" => true */
    public function distinctPairs(): array;

    /**
     * Save a finished scan in place of the previous one.
     *
     * @param  array<int, array{ids: array<int, int>, reasons: array<int, string>, score: int}>  $groups
     * @param  array<int, string>  $notes
     */
    public function saveScan(?int $userId, int $checked, array $groups, array $notes): CandidateDuplicateScan;

    public function latestScan(): ?CandidateDuplicateScan;

    /** Open groups of $scan that still hold two or more aspirants, strongest first. */
    public function openGroups(CandidateDuplicateScan $scan, array $filters, int $perPage = 20): LengthAwarePaginator;

    public function openGroupCount(CandidateDuplicateScan $scan): int;

    /** Whether one open group of the latest scan holds $keepId and every one of $otherIds. */
    public function foundTogether(int $keepId, array $otherIds): bool;

    /** Record every pair in the group as different people and hide the group. */
    public function dismiss(CandidateDuplicateScanGroup $group, ?int $userId): int;
}
