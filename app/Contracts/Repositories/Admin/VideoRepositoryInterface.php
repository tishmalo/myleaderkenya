<?php

namespace App\Contracts\Repositories\Admin;

use App\Models\Video;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface VideoRepositoryInterface
{
    public function paginateForAdmin(array $filters, int $perPage = 20): LengthAwarePaginator;

    public function create(array $data): Video;

    public function update(Video $video, array $data): bool;

    public function delete(Video $video): bool;

    public function syncTags(Video $video, array $candidateIds, array $politicalPartyIds): void;

    public function slugExists(string $slug, ?int $exceptId = null): bool;

    /**
     * Published videos, newest first, narrowed by candidate_id,
     * political_party_id, year, month and search.
     */
    public function publishedTimeline(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * Published video counts per month: [{year, month, total}], newest first.
     */
    public function publishedArchive(): Collection;

    public function relatedTo(Video $video, int $limit = 6): Collection;

    public function latestPublishedYoutube(int $limit): Collection;
}
