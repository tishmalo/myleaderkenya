<?php

namespace App\Contracts\Repositories\Admin;

use App\Models\SystemSocial;
use Illuminate\Support\Collection;

interface SystemSocialRepositoryInterface
{
    /** @return Collection<int, SystemSocial> every entry, in display order */
    public function all(): Collection;

    /** @return Collection<int, SystemSocial> switched on and with a link, in display order */
    public function shown(): Collection;

    /** @param array<int, array{label:string, url:?string, is_active:bool, sort_order:int}> $rows keyed by id */
    public function updateMany(array $rows): void;

    public function create(array $attributes): SystemSocial;

    public function delete(SystemSocial $social): void;

    public function nextSortOrder(): int;
}
