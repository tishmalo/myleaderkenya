<?php

namespace App\Contracts\Repositories\Admin;

use App\Models\HeroBanner;
use Illuminate\Support\Collection;

interface HeroBannerRepositoryInterface
{
    public function all(): Collection;

    public function shown(): Collection;

    public function create(array $data): HeroBanner;

    /** @param array<int, array{alt_text: ?string, is_active: bool, sort_order: int}> $rows keyed by id */
    public function updateMany(array $rows): void;

    public function delete(HeroBanner $banner): bool;

    public function nextSortOrder(): int;
}
