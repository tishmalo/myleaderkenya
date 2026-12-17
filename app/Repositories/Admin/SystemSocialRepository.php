<?php

namespace App\Repositories\Admin;

use App\Contracts\Repositories\Admin\SystemSocialRepositoryInterface;
use App\Models\SystemSocial;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SystemSocialRepository implements SystemSocialRepositoryInterface
{
    public function all(): Collection
    {
        return SystemSocial::query()->ordered()->get();
    }

    public function shown(): Collection
    {
        return SystemSocial::query()->shown()->ordered()->get();
    }

    public function updateMany(array $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach (SystemSocial::query()->whereKey(array_keys($rows))->get() as $social) {
                // Saved one by one so each change lands in the audit trail.
                $social->fill($rows[$social->id])->save();
            }
        });
    }

    public function create(array $attributes): SystemSocial
    {
        return SystemSocial::create($attributes);
    }

    public function delete(SystemSocial $social): void
    {
        $social->delete();
    }

    public function nextSortOrder(): int
    {
        return (int) SystemSocial::query()->max('sort_order') + 1;
    }
}
