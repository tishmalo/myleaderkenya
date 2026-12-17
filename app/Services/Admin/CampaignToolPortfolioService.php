<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\CampaignToolPortfolioRepositoryInterface;
use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioItem;
use App\Models\CampaignToolPortfolioSection;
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

    /** The defined sections, in page order, with how many websites each holds. */
    public function sectionsFor(CampaignTool $campaignTool): Collection
    {
        return $this->items->sectionsFor($campaignTool)
            ->each(fn (CampaignToolPortfolioSection $section) => $section->setAttribute('websites_count', $this->items->websitesInSection($section)));
    }

    /** @return list<string> the names a website can be filed under */
    public function sectionNames(CampaignTool $campaignTool): array
    {
        return $this->items->sectionsFor($campaignTool)->pluck('name')->all();
    }

    public function addSection(CampaignTool $campaignTool, array $data): CampaignToolPortfolioSection
    {
        return $this->items->createSection([
            'campaign_tool_id' => $campaignTool->id,
            'name' => trim((string) $data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? ($this->items->sectionsFor($campaignTool)->max('sort_order') + 1)),
        ]);
    }

    /** Renaming a section renames it on its websites too. */
    public function updateSection(CampaignToolPortfolioSection $section, array $data): bool
    {
        return $this->items->updateSection($section, [
            'name' => trim((string) $data['name']),
            'sort_order' => (int) ($data['sort_order'] ?? $section->sort_order),
        ]);
    }

    /** Refused (false) while websites are still filed under the section. */
    public function deleteSection(CampaignToolPortfolioSection $section): bool
    {
        if ($this->items->websitesInSection($section) > 0) {
            return false;
        }

        return $this->items->deleteSection($section);
    }

    /**
     * The public page: banner slides (picked websites with a picture) and the
     * active websites grouped by section, in the admin's section order
     * (a section no longer on the list comes last).
     *
     * @return array{banners: Collection, sections: Collection, all: Collection}
     */
    public function showcaseFor(CampaignTool $campaignTool): array
    {
        $all = $this->items->activeFor($campaignTool);
        $order = array_flip($this->sectionNames($campaignTool));

        return [
            'all' => $all,
            'banners' => $all->filter(fn (CampaignToolPortfolioItem $item) => $item->in_banner && $item->preview_image)->values(),
            'sections' => $all->groupBy('section')
                ->sortBy(fn (Collection $items, string $name) => $order[$name] ?? PHP_INT_MAX),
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
