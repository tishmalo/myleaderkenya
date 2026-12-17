<?php

namespace App\Contracts\Repositories\Admin;

use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioItem;
use Illuminate\Support\Collection;

interface CampaignToolPortfolioRepositoryInterface
{
    public function activeFor(CampaignTool $campaignTool): Collection;

    public function create(array $data): CampaignToolPortfolioItem;

    public function update(CampaignToolPortfolioItem $item, array $data): bool;

    public function delete(CampaignToolPortfolioItem $item): bool;

    /** Section names already used on this tool, for the admin's suggestions. */
    public function sectionsFor(CampaignTool $campaignTool): Collection;
}
