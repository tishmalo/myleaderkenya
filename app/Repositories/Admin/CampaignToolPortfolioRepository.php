<?php

namespace App\Repositories\Admin;

use App\Contracts\Repositories\Admin\CampaignToolPortfolioRepositoryInterface;
use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioItem;
use App\Models\CampaignToolPortfolioSection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

class CampaignToolPortfolioRepository implements CampaignToolPortfolioRepositoryInterface
{
    public function activeFor(CampaignTool $campaignTool): Collection
    {
        return $campaignTool->portfolioItems()->active()->get();
    }

    public function create(array $data): CampaignToolPortfolioItem
    {
        return CampaignToolPortfolioItem::create($data);
    }

    public function update(CampaignToolPortfolioItem $item, array $data): bool
    {
        return $item->update($data);
    }

    public function delete(CampaignToolPortfolioItem $item): bool
    {
        return (bool) $item->delete();
    }

    public function sectionsFor(CampaignTool $campaignTool): Collection
    {
        return $campaignTool->portfolioSections()->get();
    }

    public function createSection(array $data): CampaignToolPortfolioSection
    {
        return CampaignToolPortfolioSection::create($data);
    }

    public function updateSection(CampaignToolPortfolioSection $section, array $data): bool
    {
        return DB::transaction(function () use ($section, $data) {
            $oldName = $section->name;
            $saved = $section->update($data);

            if ($saved && $section->name !== $oldName) {
                CampaignToolPortfolioItem::query()
                    ->where('campaign_tool_id', $section->campaign_tool_id)
                    ->where('section', $oldName)
                    ->update(['section' => $section->name]);
            }

            return $saved;
        });
    }

    public function deleteSection(CampaignToolPortfolioSection $section): bool
    {
        return (bool) $section->delete();
    }

    public function websitesInSection(CampaignToolPortfolioSection $section): int
    {
        return CampaignToolPortfolioItem::query()
            ->where('campaign_tool_id', $section->campaign_tool_id)
            ->where('section', $section->name)
            ->count();
    }
}
