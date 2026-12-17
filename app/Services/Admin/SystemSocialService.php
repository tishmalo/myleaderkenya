<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\SystemSocialRepositoryInterface;
use App\Models\SystemSocial;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/** The site's own social accounts: managed under Public Content, shown on the home page. */
class SystemSocialService
{
    private const CACHE_KEY = 'system_socials.shown';

    public function __construct(private SystemSocialRepositoryInterface $socials) {}

    /** @return Collection<int, SystemSocial> */
    public function all(): Collection
    {
        return $this->socials->all();
    }

    /**
     * What the home page shows, cached until an admin changes the list.
     *
     * @return Collection<int, array{platform:string, label:string, url:string, icon:string}>
     */
    public function shown(): Collection
    {
        return collect(Cache::rememberForever(self::CACHE_KEY, fn () => $this->socials->shown()
            ->map(fn (SystemSocial $s) => [
                'platform' => $s->platform,
                'label' => $s->label,
                'url' => $s->url,
                'icon' => $s->icon(),
            ])->values()->all()));
    }

    /** @return array<string, array{label:string, icon:string}> */
    public function platforms(): array
    {
        return config('socials.platforms', []);
    }

    /** @param array<int|string, array{label?:string, url?:?string, is_active?:bool, sort_order?:int}> $rows keyed by id */
    public function saveAll(array $rows): void
    {
        $clean = [];
        foreach ($rows as $id => $row) {
            $url = trim((string) ($row['url'] ?? ''));
            $clean[(int) $id] = [
                'label' => trim((string) ($row['label'] ?? '')),
                'url' => $url !== '' ? $url : null,
                // Nothing to show without a link.
                'is_active' => (bool) ($row['is_active'] ?? false) && $url !== '',
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ];
        }

        $this->socials->updateMany($clean);
        $this->forget();
    }

    public function add(string $platform, ?string $label, string $url): SystemSocial
    {
        $social = $this->socials->create([
            'platform' => $platform,
            'label' => filled($label) ? trim($label) : (string) config("socials.platforms.$platform.label", 'Link'),
            'url' => trim($url),
            'is_active' => true,
            'sort_order' => $this->socials->nextSortOrder(),
        ]);
        $this->forget();

        return $social;
    }

    public function delete(SystemSocial $social): void
    {
        $this->socials->delete($social);
        $this->forget();
    }

    private function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
