<?php

namespace App\Repositories\Admin;

use App\Contracts\Repositories\Admin\HeroBannerRepositoryInterface;
use App\Models\HeroBanner;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class HeroBannerRepository implements HeroBannerRepositoryInterface
{
    public function all(): Collection
    {
        return HeroBanner::query()->ordered()->get();
    }

    public function shown(): Collection
    {
        return HeroBanner::query()->shown()->ordered()->get();
    }

    public function create(array $data): HeroBanner
    {
        return HeroBanner::create($data);
    }

    public function updateMany(array $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach (HeroBanner::query()->whereKey(array_keys($rows))->get() as $banner) {
                // One by one so each change lands in the audit trail.
                $banner->fill($rows[$banner->id])->save();
            }
        });
    }

    public function delete(HeroBanner $banner): bool
    {
        return (bool) $banner->delete();
    }

    public function nextSortOrder(): int
    {
        return (int) HeroBanner::query()->max('sort_order') + 1;
    }
}
