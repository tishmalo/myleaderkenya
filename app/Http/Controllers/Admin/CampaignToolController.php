<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\CampaignToolPortfolioService;
use App\Http\Requests\Admin\CampaignToolStoreRequest;
use App\Http\Requests\Admin\CampaignToolUpdateRequest;
use App\Http\Requests\Web\StoreCampaignToolFeatureRequest;
use App\Models\CampaignTool;
use App\Services\Admin\CampaignToolService;
use App\Services\Web\AspirantWorkspaceService;
use App\Services\Web\CampaignToolFeatureRequestService;
use App\Services\Web\CampaignToolPublicService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class CampaignToolController extends Controller
{
    public function __construct(
        private CampaignToolService $campaignToolService,
        private AspirantWorkspaceService $workspaceService,
        private CampaignToolFeatureRequestService $featureRequestService,
        private CampaignToolPublicService $publicService
    ) {}

    public function index()
    {
        $filters = request()->only(['status', 'search']);
        $campaignTools = $this->campaignToolService->getPaginatedTools($filters);

        return view('campaign-tools.index', compact('campaignTools'));
    }

    public function create()
    {
        return view('campaign-tools.create');
    }

    public function store(CampaignToolStoreRequest $request)
    {
        $this->campaignToolService->createTool(
            $request->except(['featured_image']),
            $request->file('featured_image')
        );

        return redirect()->route('campaign-tools.index')
            ->with('success', 'Campaign tool created successfully!');
    }

    public function edit(CampaignTool $campaignTool, CampaignToolPortfolioService $portfolio)
    {
        $campaignTool = $this->campaignToolService->getToolForEdit($campaignTool);
        $portfolioSections = $campaignTool->is_showcase ? $portfolio->sectionsFor($campaignTool) : collect();

        return view('campaign-tools.edit', compact('campaignTool', 'portfolioSections'));
    }

    public function update(CampaignToolUpdateRequest $request, CampaignTool $campaignTool)
    {
        $this->campaignToolService->updateTool(
            $campaignTool,
            $request->except(['featured_image']),
            $request->file('featured_image')
        );

        return redirect()->route('campaign-tools.index')
            ->with('success', 'Campaign tool updated successfully!');
    }

    public function destroy(CampaignTool $campaignTool)
    {
        $this->campaignToolService->deleteTool($campaignTool);

        return response()->json([
            'success' => true,
            'message' => 'Campaign tool deleted successfully.',
        ]);
    }

    public function publicIndex()
    {
        return view('campaign-tools.public.index', $this->publicService->indexData());
    }

    public function publicShow(string $slug)
    {
        return view('campaign-tools.public.show', $this->publicService->showData($slug));
    }

    public function storeFeatureRequest(StoreCampaignToolFeatureRequest $request, CampaignTool $campaignTool): RedirectResponse
    {
        abort_unless($campaignTool->status === 'published', 404);

        try {
            $user = $request->user();
            $candidate = $user ? $this->workspaceService->candidateForUser($user) : null;

            $this->featureRequestService->submit($campaignTool, $request->validated(), $user, $candidate);
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return redirect()->back()
            ->with('success', 'Feature request submitted. The admin team will review it.');
    }
}
