<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\HeroBannerRepositoryInterface;
use App\Models\HeroBanner;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * The home page banner's background pictures: uploaded and ordered under
 * Public Content. With none switched on, the built-in pictures are shown.
 */
class HeroBannerService
{
    private const CACHE_KEY = 'hero_banners.slides';

    private const DIRECTORY = 'hero-banners';

    /** Shipped with the site in public/images. */
    public const DEFAULT_IMAGES = ['images/ml1.jpg', 'images/ml2.jpg', 'images/ml3.jpg', 'images/ml4.jpg', 'images/ml5.jpg'];

    public function __construct(private HeroBannerRepositoryInterface $banners) {}

    /** @return Collection<int, HeroBanner> */
    public function all(): Collection
    {
        return $this->banners->all();
    }

    /**
     * What the home page slides through, cached until an admin changes the list.
     *
     * @return list<array{url: string, alt: string}>
     */
    public function slides(): array
    {
        $uploaded = Cache::rememberForever(self::CACHE_KEY, fn () => Schema::hasTable('hero_banners')
            ? $this->banners->shown()->map(fn (HeroBanner $b) => ['url' => $b->imageUrl(), 'alt' => (string) $b->alt_text])->values()->all()
            : []);

        return $uploaded ?: array_map(fn ($path) => ['url' => asset($path), 'alt' => ''], self::DEFAULT_IMAGES);
    }

    public function usingDefaults(): bool
    {
        return $this->banners->shown()->isEmpty();
    }

    public function add(UploadedFile $image, ?string $altText): HeroBanner
    {
        $banner = $this->banners->create([
            'image_path' => $image->store(self::DIRECTORY, 'public'),
            'alt_text' => filled($altText) ? trim($altText) : null,
            'is_active' => true,
            'sort_order' => $this->banners->nextSortOrder(),
        ]);
        $this->forget();

        return $banner;
    }

    /** @param array<int|string, array{alt_text?: ?string, is_active?: bool|string, sort_order?: int|string}> $rows keyed by id */
    public function saveAll(array $rows): void
    {
        $clean = [];
        foreach ($rows as $id => $row) {
            $clean[(int) $id] = [
                'alt_text' => filled($row['alt_text'] ?? null) ? trim((string) $row['alt_text']) : null,
                'is_active' => (bool) ($row['is_active'] ?? false),
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ];
        }

        $this->banners->updateMany($clean);
        $this->forget();
    }

    public function delete(HeroBanner $banner): void
    {
        Storage::disk('public')->delete($banner->image_path);
        $this->banners->delete($banner);
        $this->forget();
    }

    private function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
