<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CampaignToolPortfolioItemRequest;
use App\Models\CampaignTool;
use App\Models\CampaignToolPortfolioItem;
use App\Services\Admin\CampaignToolPortfolioService;
use Illuminate\Http\RedirectResponse;

class CampaignToolPortfolioController extends Controller
{
    public function __construct(private CampaignToolPortfolioService $portfolio) {}

    public function store(CampaignToolPortfolioItemRequest $request, CampaignTool $campaignTool): RedirectResponse
    {
        $this->portfolio->add($campaignTool, $request->validated(), $request->file('preview_image'));

        return redirect()->to(route('campaign-tools.edit', $campaignTool).'#portfolio')->with('success', 'Portfolio website added.');
    }

    public function update(CampaignToolPortfolioItemRequest $request, CampaignTool $campaignTool, CampaignToolPortfolioItem $item): RedirectResponse
    {
        abort_unless($item->campaign_tool_id === $campaignTool->id, 404);
        $this->portfolio->update($item, $request->validated(), $request->file('preview_image'), $request->boolean('remove_image'));

        return redirect()->to(route('campaign-tools.edit', $campaignTool).'#portfolio')->with('success', 'Portfolio website updated.');
    }

    public function destroy(CampaignTool $campaignTool, CampaignToolPortfolioItem $item): RedirectResponse
    {
        abort_unless($item->campaign_tool_id === $campaignTool->id, 404);
        $this->portfolio->delete($item);

        return redirect()->to(route('campaign-tools.edit', $campaignTool).'#portfolio')->with('success', 'Portfolio website removed.');
    }
}
