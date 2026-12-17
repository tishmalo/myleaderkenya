<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSystemSocialRequest;
use App\Http\Requests\Admin\UpdateSystemSocialsRequest;
use App\Models\SystemSocial;
use App\Services\Admin\SystemSocialService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SystemSocialController extends Controller
{
    public function __construct(private SystemSocialService $socials) {}

    public function index(): View
    {
        return view('settings.system-socials.index', [
            'socials' => $this->socials->all(),
            'platforms' => $this->socials->platforms(),
        ]);
    }

    public function update(UpdateSystemSocialsRequest $request): RedirectResponse
    {
        $this->socials->saveAll($request->validated('socials'));

        return redirect()->route('system-socials.index')->with('success', 'Socials saved. The home page shows the ones switched on.');
    }

    public function store(StoreSystemSocialRequest $request): RedirectResponse
    {
        $social = $this->socials->add($request->validated('platform'), $request->validated('label'), $request->validated('url'));

        return redirect()->route('system-socials.index')->with('success', $social->label.' added and shown on the home page.');
    }

    public function destroy(SystemSocial $systemSocial): RedirectResponse
    {
        $label = $systemSocial->label;
        $this->socials->delete($systemSocial);

        return redirect()->route('system-socials.index')->with('success', $label.' removed.');
    }
}
