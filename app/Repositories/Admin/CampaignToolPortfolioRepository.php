<?php

namespace App\Repositories\Admin;

use App\Contracts\Repositories\Admin\CampaignToolPortfolioRepositoryInterface;
use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioItem;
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
        return CampaignToolPortfolioItem::query()
            ->where('campaign_tool_id', $campaignTool->id)
            ->distinct()
            ->orderBy('section')
            ->pluck('section');
    }
}
