<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CampaignToolPortfolioSectionRequest;
use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioSection;
use App\Services\Admin\CampaignToolPortfolioService;
use Illuminate\Http\RedirectResponse;

class CampaignToolPortfolioSectionController extends Controller
{
    public function __construct(private CampaignToolPortfolioService $portfolio) {}

    public function store(CampaignToolPortfolioSectionRequest $request, CampaignTool $campaignTool): RedirectResponse
    {
        $section = $this->portfolio->addSection($campaignTool, $request->validated());

        return $this->back($campaignTool)->with('success', "Section \"{$section->name}\" added. Pick it when you add a website.");
    }

    public function update(CampaignToolPortfolioSectionRequest $request, CampaignTool $campaignTool, CampaignToolPortfolioSection $section): RedirectResponse
    {
        abort_unless($section->campaign_tool_id === $campaignTool->id, 404);
        $this->portfolio->updateSection($section, $request->validated());

        return $this->back($campaignTool)->with('success', 'Section saved.');
    }

    public function destroy(CampaignTool $campaignTool, CampaignToolPortfolioSection $section): RedirectResponse
    {
        abort_unless($section->campaign_tool_id === $campaignTool->id, 404);

        if (! $this->portfolio->deleteSection($section)) {
            return $this->back($campaignTool)->with('error', "\"{$section->name}\" still has websites. Move them to another section first.");
        }

        return $this->back($campaignTool)->with('success', "Section \"{$section->name}\" removed.");
    }

    private function back(CampaignTool $campaignTool): RedirectResponse
    {
        return redirect()->to(route('campaign-tools.edit', $campaignTool).'#portfolio-sections');
    }
}
