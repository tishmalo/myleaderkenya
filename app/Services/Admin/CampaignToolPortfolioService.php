<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\CampaignToolPortfolioRepositoryInterface;
use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * The websites a showcase campaign tool presents: managed by the admin,
 * shown on the public page in sections, with the banner picks on top.
 */
class CampaignToolPortfolioService
{
    private const IMAGE_DIRECTORY = 'campaign-tools/portfolio';

    public function __construct(private CampaignToolPortfolioRepositoryInterface $items) {}

    public function add(CampaignTool $campaignTool, array $data, ?UploadedFile $image): CampaignToolPortfolioItem
    {
        $data = $this->prepare($data);
        $data['campaign_tool_id'] = $campaignTool->id;
        $data['preview_image'] = $image?->store(self::IMAGE_DIRECTORY, 'public');

        return $this->items->create($data);
    }

    public function update(CampaignToolPortfolioItem $item, array $data, ?UploadedFile $image, bool $removeImage = false): bool
    {
        $data = $this->prepare($data);

        if ($image || $removeImage) {
            $this->deleteImage($item);
            $data['preview_image'] = $image?->store(self::IMAGE_DIRECTORY, 'public');
        }

        return $this->items->update($item, $data);
    }

    public function delete(CampaignToolPortfolioItem $item): bool
    {
        $this->deleteImage($item);

        return $this->items->delete($item);
    }

    public function sectionsFor(CampaignTool $campaignTool): Collection
    {
        return $this->items->sectionsFor($campaignTool);
    }

    /**
     * The public page: banner slides (picked websites with a picture) and the
     * active websites grouped by section, sections in the order of their
     * first website.
     *
     * @return array{banners: Collection, sections: Collection, all: Collection}
     */
    public function showcaseFor(CampaignTool $campaignTool): array
    {
        $all = $this->items->activeFor($campaignTool);

        return [
            'all' => $all,
            'banners' => $all->filter(fn (CampaignToolPortfolioItem $item) => $item->in_banner && $item->preview_image)->values(),
            'sections' => $all->groupBy('section'),
        ];
    }

    private function prepare(array $data): array
    {
        return [
            'section' => trim((string) $data['section']),
            'title' => trim((string) $data['title']),
            'website_url' => trim((string) $data['website_url']),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'in_banner' => (bool) ($data['in_banner'] ?? false),
            'is_active' => (bool) ($data['is_active'] ?? false),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }

    private function deleteImage(CampaignToolPortfolioItem $item): void
    {
        if ($item->preview_image) {
            Storage::disk('public')->delete($item->preview_image);
        }
    }
}
