<?php

namespace App\Contracts\Repositories\Admin;

use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioItem;
use App\Models\CampaignToolPortfolioSection;
use Illuminate\Support\Collection;

interface CampaignToolPortfolioRepositoryInterface
{
    public function activeFor(CampaignTool $campaignTool): Collection;

    public function create(array $data): CampaignToolPortfolioItem;

    public function update(CampaignToolPortfolioItem $item, array $data): bool;

    public function delete(CampaignToolPortfolioItem $item): bool;

    /** The tool's defined sections, in page order. */
    public function sectionsFor(CampaignTool $campaignTool): Collection;

    public function createSection(array $data): CampaignToolPortfolioSection;

    /** Saves the section; a new name moves its websites with it. */
    public function updateSection(CampaignToolPortfolioSection $section, array $data): bool;

    public function deleteSection(CampaignToolPortfolioSection $section): bool;

    /** How many of the tool's websites are filed under the section. */
    public function websitesInSection(CampaignToolPortfolioSection $section): int;
}
