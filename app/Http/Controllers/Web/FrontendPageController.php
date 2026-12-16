<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Web\StoreContactMessageRequest;
use App\Services\Admin\SettingService;
use App\Services\Web\ContactMessageService;
use App\Services\Web\LandingService;
use App\Services\Web\RecaptchaService;
use Illuminate\Http\RedirectResponse;

class FrontendPageController extends Controller
{
    public function __construct(
        private SettingService $settingService,
        private LandingService $landingService,
        private ContactMessageService $contactMessages,
        private RecaptchaService $recaptcha,
    ) {}

    public function about()
    {
        return $this->show('about-us');
    }

    public function liveStats()
    {
        return $this->show('live-stats', $this->landingService->getLandingData());
    }

    public function downloadApp()
    {
        return $this->show('download-app');
    }

    public function contact()
    {
        return $this->show('contact-us', [
            'recaptchaSiteKey' => $this->recaptcha->enabled() ? $this->recaptcha->siteKey() : '',
        ]);
    }

    public function storeContactMessage(StoreContactMessageRequest $request): RedirectResponse
    {
        $this->contactMessages->submit($request->validated(), $request);

        return redirect(route('contact.public').'#contact-form')
            ->with('contact_success', 'Thank you. Your message has been sent and our team will get back to you.');
    }

    private function show(string $page, array $extra = [])
    {
        $pageData = $this->settingService->getFrontendPage($page);

        return view('frontend-pages.show', array_merge(['pageData' => $pageData], $extra));
    }
}
