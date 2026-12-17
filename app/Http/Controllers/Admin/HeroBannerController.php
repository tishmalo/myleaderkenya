<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreHeroBannerRequest;
use App\Http\Requests\Admin\UpdateHeroBannersRequest;
use App\Models\HeroBanner;
use App\Services\Admin\HeroBannerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HeroBannerController extends Controller
{
    public function __construct(private HeroBannerService $banners) {}

    public function index(): View
    {
        return view('settings.hero-banners.index', [
            'banners' => $this->banners->all(),
            'usingDefaults' => $this->banners->usingDefaults(),
            'defaultImages' => HeroBannerService::DEFAULT_IMAGES,
        ]);
    }

    public function store(StoreHeroBannerRequest $request): RedirectResponse
    {
        $this->banners->add($request->file('image'), $request->validated('alt_text'));

        return redirect()->route('hero-banners.index')->with('success', 'Banner picture added. It now shows on the home page.');
    }

    public function update(UpdateHeroBannersRequest $request): RedirectResponse
    {
        $this->banners->saveAll($request->validated('banners'));

        return redirect()->route('hero-banners.index')->with('success', 'Banner pictures saved.');
    }

    public function destroy(HeroBanner $heroBanner): RedirectResponse
    {
        $this->banners->delete($heroBanner);

        return redirect()->route('hero-banners.index')->with('success', 'Banner picture removed.');
    }
}
