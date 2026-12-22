<?php

use App\Http\Controllers\Admin\AspirantImpersonationController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\BlocController;
use App\Http\Controllers\Admin\CampaignPriorityCategoryController;
use App\Http\Controllers\Admin\CampaignToolController;
use App\Http\Controllers\Admin\CampaignToolPackageController;
use App\Http\Controllers\Admin\CampaignToolPortfolioController;
use App\Http\Controllers\Admin\CampaignToolPortfolioSectionController;
use App\Http\Controllers\Admin\CampaignToolRequestController;
use App\Http\Controllers\Admin\CampaignWebsiteRequestController;
use App\Http\Controllers\Admin\CampaignWebsiteSampleController;
use App\Http\Controllers\Admin\CandidateCampaignPriorityReviewController;
use App\Http\Controllers\Admin\CandidateClaimRequestController as AdminCandidateClaimRequestController;
use App\Http\Controllers\Admin\CandidateController;
use App\Http\Controllers\Admin\CandidateDuplicateController;
use App\Http\Controllers\Admin\CandidateTokenLedgerController;
use App\Http\Controllers\Admin\CandidateTokenPackageController;
use App\Http\Controllers\Admin\CandidateTokenPurchaseController;
use App\Http\Controllers\Admin\CandidateTokenRateController;
use App\Http\Controllers\Admin\CoalitionController;
use App\Http\Controllers\Admin\ConstituencyController;
use App\Http\Controllers\Admin\CountyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DonorController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\ContactMessageController;
use App\Http\Controllers\Admin\FrontendPageController as AdminFrontendPageController;
use App\Http\Controllers\Admin\GroupController;
use App\Http\Controllers\Admin\KittyTypeController;
use App\Http\Controllers\Admin\LinkController;
use App\Http\Controllers\Admin\LiveStatFigureController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\NewsArticleController;
use App\Http\Controllers\Admin\NewsCommentController;
use App\Http\Controllers\Admin\NotificationEmailController;
use App\Http\Controllers\Admin\ParliamentMemberController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PoliticalPartyController;
use App\Http\Controllers\Admin\PoliticalPartyManagementController;
use App\Http\Controllers\Admin\PollController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\PublicPulseController;
use App\Http\Controllers\Admin\PublicPulseJobController;
use App\Http\Controllers\Admin\PublicPulseSourceAccountController;
use App\Http\Controllers\Admin\RecaptchaSettingController;
use App\Http\Controllers\Admin\SeoPageController;
use App\Http\Controllers\Admin\SystemSocialController;
use App\Http\Controllers\Admin\HeroBannerController;
use App\Http\Controllers\Admin\SitemapController as AdminSitemapController;
use App\Http\Controllers\Admin\SmsBalanceRequestController;
use App\Http\Controllers\Admin\SmtpController;
use App\Http\Controllers\Admin\SpamFilterController;
use App\Http\Controllers\Admin\SupportGroupTypeController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\TrackingSettingController;
use App\Http\Controllers\Admin\OutreachController;
use App\Http\Controllers\Admin\PopularContentController;
use App\Http\Controllers\Admin\CoordinatorsGuideController;
use App\Http\Controllers\Admin\UserAccessController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VideoController;
use App\Http\Controllers\Admin\FundingController;
use App\Http\Controllers\Admin\WardController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Web\AspirantAuditController;
use App\Http\Controllers\Web\AspirantDashboardController;
use App\Http\Controllers\Web\AspirantEventController;
use App\Http\Controllers\Web\AspirantNewsArticleController;
use App\Http\Controllers\Web\AspirantRegistrationController;
use App\Http\Controllers\Web\AspirantSmsBalanceRequestController;
use App\Http\Controllers\Web\AspirantSupportController;
use App\Http\Controllers\Web\AspirantContributionController;
use App\Http\Controllers\Web\CampaignFundsController;
use App\Http\Controllers\Web\AccountPasswordController;
use App\Http\Controllers\Web\ForcedPasswordChangeController;
use App\Http\Controllers\Web\AspirantTokenController;
use App\Http\Controllers\Web\AspirantToolActivationRequestController;
use App\Http\Controllers\Web\AspirantToolController;
use App\Http\Controllers\Web\BotVerifyController;
use App\Http\Controllers\Web\CampaignToolPaymentController;
use App\Http\Controllers\Web\CandidateCampaignPriorityController;
use App\Http\Controllers\Web\CandidateClaimController;
use App\Http\Controllers\Web\CandidateWebsiteController;
use App\Http\Controllers\Web\CandidateClaimRequestController;
use App\Http\Controllers\Web\CoordinatorsGuideController as PublicCoordinatorsGuideController;
use App\Http\Controllers\Web\DonorToolboxController;
use App\Http\Controllers\Web\EventController as WebEventController;
use App\Http\Controllers\Web\FrontendPageController as PublicFrontendPageController;
use App\Http\Controllers\Web\LandingController;
use App\Http\Controllers\Web\MyAccountController;
use App\Http\Controllers\Web\NewsCommentController as WebNewsCommentController;
use App\Http\Controllers\Web\PoliticalPartyAccountRequestController;
use App\Http\Controllers\Web\PoliticalPartyDashboardController;
use App\Http\Controllers\Web\PollCommentController;
use App\Http\Controllers\Web\PollController as WebPollController;
use App\Http\Controllers\Web\PollVoteController;
use App\Http\Controllers\Web\PublicCountyController;   
use App\Http\Controllers\Web\SitemapController as WebSitemapController;
use App\Http\Controllers\Web\UserEventController;
use App\Http\Controllers\Web\UserLinkController;
use App\Http\Controllers\Web\UserNewsArticleController;
use App\Http\Controllers\Web\UserProfileController;
use App\Http\Controllers\Web\VideoController as PublicVideoController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:web')->group(function () {
    Route::get('/', [LandingController::class, 'index'])->name('landing');
    Route::get('/featured-aspirants', [LandingController::class, 'featuredAspirants'])->middleware('throttle:public-data')->name('landing.featured-aspirants');
    Route::get('/about-us', [PublicFrontendPageController::class, 'about'])->name('about.public');
    Route::get('/live-stats', [PublicFrontendPageController::class, 'liveStats'])->name('live-stats.public');
    Route::get('/download-app', [PublicFrontendPageController::class, 'downloadApp'])->name('download-app.public');
    Route::get('/contact-us', [PublicFrontendPageController::class, 'contact'])->name('contact.public');
    Route::post('/contact-us', [PublicFrontendPageController::class, 'storeContactMessage'])->middleware('throttle:5,10')->name('contact.public.store');
    Route::get('/coordinators-guide', [PublicCoordinatorsGuideController::class, 'index'])->name('coordinators-guide.public');

    Route::get('/privacy', function () {
        return view('privacy');
    })->name('privacy');

    Route::get('/campaign-tools', [CampaignToolController::class, 'publicIndex'])->name('campaign-tools.public');
    Route::post('/campaign-tools/{campaignTool}/requests', [CampaignToolController::class, 'storeFeatureRequest'])->middleware('throttle:campaignToolRequests')->name('campaign-tools.requests.store');
    Route::get('/campaign-tools/{slug}', [CampaignToolController::class, 'publicShow'])->name('campaign-tools.show');

    // Bot IP challenge verification (must stay reachable for blocked IPs).
    Route::post('/bot-verify', [BotVerifyController::class, 'verify'])->name('bot.verify');

    Route::get('/parties', [PoliticalPartyController::class, 'publicIndex'])->name('parties.public');
    Route::get('/parties/{slug}', [PoliticalPartyController::class, 'publicShow'])->middleware('throttle:public-data')->name('parties.show');
    Route::get('/parties/{politicalParty}/request-access', [PoliticalPartyAccountRequestController::class, 'create'])->name('parties.access.create');
    Route::post('/parties/{politicalParty}/request-access', [PoliticalPartyAccountRequestController::class, 'store'])->middleware('throttle:3,10')->name('parties.access.store');
    Route::get('/coalitions', [CoalitionController::class, 'publicIndex'])->name('coalitions.public');
    Route::get('/coalitions/{slug}', [CoalitionController::class, 'publicShow'])->name('coalitions.show');

    Route::get('/news', [NewsArticleController::class, 'publicIndex'])->name('news.public');
    Route::get('/news/{slug}', [NewsArticleController::class, 'publicShow'])->name('news.public.show');

    // Video library: a timeline with readable filter paths.
    Route::middleware('throttle:public-data')->group(function () {
        Route::get('/videos', [PublicVideoController::class, 'index'])->name('videos.public');
        Route::get('/videos/aspirant/{candidate}', [PublicVideoController::class, 'aspirant'])->name('videos.public.aspirant');
        Route::get('/videos/party/{party}', [PublicVideoController::class, 'party'])->name('videos.public.party');
        Route::get('/videos/{year}/{month?}', [PublicVideoController::class, 'period'])
            ->where(['year' => '[0-9]{4}', 'month' => '[0-9]{1,2}'])
            ->name('videos.public.period');
        Route::get('/videos/{video}', [PublicVideoController::class, 'show'])->name('videos.public.show');
    });

    Route::get('/campaign-contributions', [CampaignFundsController::class, 'index'])->middleware('throttle:public-data')->name('campaign-funds.public');
    Route::get('/polls', [WebPollController::class, 'index'])->middleware('throttle:public-data')->name('polls.public');
    // A poll's stable, shareable URL. The homepage sections are the same
    // polls, but this page carries per-poll SEO metadata for social sharing.
    Route::get('/polls/{slug}', [WebPollController::class, 'show'])->middleware('throttle:public-data')->name('poll.show');

    // Legacy alias so the old /events/create admin URL keeps working.
    Route::get('/events/create', fn () => redirect()->route('events.create'));

    Route::get('/events', [WebEventController::class, 'index'])->name('events.public');
    Route::get('/events/{slug}', [WebEventController::class, 'show'])->name('events.show');
    Route::post('/events/{slug}/register', [WebEventController::class, 'register'])->middleware('throttle:6,10')->name('events.register');
    Route::get('/events/tickets/{code}', [WebEventController::class, 'ticket'])->name('events.ticket');

    Route::get('/aspirants/search', [AspirantRegistrationController::class, 'search'])
        ->middleware(['throttle:30,1', 'cache.headers:no_store;private'])
        ->name('aspirants.search');
    Route::post('/aspirants/email-availability', [AspirantRegistrationController::class, 'emailAvailability'])
        ->middleware(['throttle:20,1', 'cache.headers:no_store;private'])
        ->name('aspirants.email-availability');
    Route::get('/aspirants/register', [AspirantRegistrationController::class, 'create'])
        ->middleware('cache.headers:no_store;private')
        ->name('aspirants.register');
    Route::post('/aspirants/register', [AspirantRegistrationController::class, 'store'])->middleware(['throttle:3,10', 'cache.headers:no_store;private'])->name('aspirants.register.store');
    Route::get('/aspirants/claim/{candidate}/{token}', [CandidateClaimController::class, 'show'])->middleware('cache.headers:no_store;private')->name('aspirants.claim.show');
    Route::post('/aspirants/claim/{candidate}/{token}', [CandidateClaimController::class, 'store'])->middleware(['throttle:6,1', 'cache.headers:no_store;private'])->name('aspirants.claim.store');
    // Contributions to an aspirant through the platform's OneKitty kitty.
    Route::get('/aspirants/{candidate}/support', [AspirantContributionController::class, 'create'])->middleware('throttle:public-data')->name('aspirants.support');
    Route::post('/aspirants/{candidate}/support', [AspirantContributionController::class, 'store'])->middleware(['throttle:6,10', 'cache.headers:no_store;private'])->name('aspirants.support.store');
    Route::get('/support/contributions/{token}', [AspirantContributionController::class, 'track'])->middleware('cache.headers:no_store;private')->name('contributions.track');
    Route::get('/support/contributions/{token}/status', [AspirantContributionController::class, 'status'])->middleware(['throttle:40,1', 'cache.headers:no_store;private'])->name('contributions.status');
    Route::post('/aspirants/{candidate}/claim-requests', [CandidateClaimRequestController::class, 'store'])->middleware(['throttle:3,10', 'cache.headers:no_store;private'])->name('aspirants.claim-requests.store');
    Route::get('/aspirants', [CandidateController::class, 'publicIndex'])->middleware('throttle:public-data')->name('aspirants.public');
    // Readable county listing URLs: /aspirants/county/nairobi,
    // /aspirants/county/nairobi/dagoretti-north and a ward below it.
    Route::get('/aspirants/county/{county}/{constituency?}/{ward?}', [CandidateController::class, 'publicCountyArea'])
        ->middleware('throttle:public-data')
        ->name('aspirants.public.county');
    // Readable region (bloc) listing URLs: /aspirants/region/mt-kenya and
    // /aspirants/governor/region/mt-kenya. Registered before the position
    // listing so "region" is not read as a county.
    Route::get('/aspirants/region/{bloc}', [CandidateController::class, 'publicRegion'])
        ->middleware('throttle:public-data')
        ->name('aspirants.public.region');
    Route::get('/aspirants/{position}/region/{bloc}', [CandidateController::class, 'publicPositionRegion'])
        ->whereIn('position', \App\Support\AspirantUrl::POSITION_SLUGS)
        ->middleware('throttle:public-data')
        ->name('aspirants.public.position-region');
    // Readable listing URLs, e.g. /aspirants/mp/nairobi/dagoretti-north. The
    // position slug is constrained so candidate profile slugs still match.
    Route::get('/aspirants/{position}/{county?}/{constituency?}/{ward?}', [CandidateController::class, 'publicArea'])
        ->whereIn('position', \App\Support\AspirantUrl::POSITION_SLUGS)
        ->middleware('throttle:public-data')
        ->name('aspirants.public.area');
    Route::get('/aspirants/{candidate}', [CandidateController::class, 'publicShow'])->middleware('throttle:public-data')->name('aspirants.show');

    Route::get('/counties', [PublicCountyController::class, 'index'])->middleware('throttle:public-data')->name('counties.public');
    Route::get('/counties/{county}', [PublicCountyController::class, 'show'])->middleware('throttle:public-data')->name('county.show');

    Route::get('/sitemap.xml', [WebSitemapController::class, 'index'])->middleware('throttle:public-data')->name('sitemap.xml');
    Route::get('/sitemaps/{file}.xml', [WebSitemapController::class, 'file'])->middleware('throttle:public-data')->where('file', '[a-z0-9-]+')->name('sitemap.file');
});

Route::get('/payments/ipay/callback', [AspirantTokenController::class, 'ipayCallback'])->name('payments.ipay.callback');
Route::get('/party/payments/ipay/callback', [PoliticalPartyDashboardController::class, 'callback'])->name('party.payments.ipay.callback');
Route::get('/toolbox/payments/ipay/callback', [DonorToolboxController::class, 'callback'])->name('toolbox.payments.ipay.callback');
Route::get('/toolbox/supports/ipay/callback', [DonorToolboxController::class, 'supportCallback'])->name('toolbox.supports.ipay.callback');
Route::match(['get', 'post'], '/webhooks/onekitty/contributions', [AspirantContributionController::class, 'callback'])->middleware('throttle:120,1')->name('onekitty.callback');
Route::get('/events/payment/callback', [WebEventController::class, 'callback'])->name('events.payment.callback');

Route::middleware('auth')->group(function () {
    Route::get('/my-account/change-password', [ForcedPasswordChangeController::class, 'edit'])->name('account.password.force.edit');
    Route::put('/my-account/change-password', [ForcedPasswordChangeController::class, 'update'])->middleware('throttle:10,1')->name('account.password.force.update');
    Route::get('/my-account/password', [AccountPasswordController::class, 'edit'])->name('account.password.edit');
    Route::put('/my-account/password', [AccountPasswordController::class, 'update'])->middleware('throttle:6,1')->name('account.password.update');
    Route::get('/my-account/profile', [UserProfileController::class, 'edit'])->name('account.profile.edit');
    Route::put('/my-account/profile', [UserProfileController::class, 'update'])->middleware('throttle:10,1')->name('account.profile.update');
    Route::post('/news/{slug}/comments', [WebNewsCommentController::class, 'store'])->middleware('throttle:5,10')->name('news.comments.store');

    // Homepage poll. Voting and commenting require a logged-in account; the
    // auth modal is offered to guests instead of a redirect.
    Route::post('/polls/{poll}/vote', [PollVoteController::class, 'store'])->middleware('throttle:10,1')->name('poll.vote');
    Route::post('/polls/{poll}/comments', [PollCommentController::class, 'store'])->middleware('throttle:5,10')->name('poll.comments.store');

    Route::middleware('profile.complete')->group(function () {
        Route::get('/my-account', [MyAccountController::class, 'index'])->name('my-account');
        Route::post('/my-account/aspirants/select', [MyAccountController::class, 'select'])->middleware('throttle:20,1')->name('my-account.aspirants.select');
        Route::get('/my-account/toolbox', [DonorToolboxController::class, 'index'])->name('account.toolbox.index');
        Route::get('/my-account/contributions', [AspirantContributionController::class, 'mine'])->name('account.contributions.index');
        Route::patch('/aspirants/{candidate}/website', [CandidateWebsiteController::class, 'update'])->middleware('throttle:20,1')->name('aspirants.website.update');
        Route::get('/my-account/contributions/{candidate}', [AspirantContributionController::class, 'mineFor'])->middleware('cache.headers:no_store;private')->name('account.contributions.show');
        Route::post('/my-account/toolbox/purchase', [DonorToolboxController::class, 'purchase'])->middleware('throttle:6,10')->name('account.toolbox.purchase');
        Route::post('/my-account/toolbox/adoptions/{campaignToolRequest}/pay', [DonorToolboxController::class, 'pay'])->middleware('throttle:10,1')->name('account.toolbox.adoptions.pay');
        Route::post('/my-account/toolbox/tools/{campaignToolRequest}/redeem', [CampaignToolPaymentController::class, 'redeem'])->middleware('throttle:10,1')->name('account.toolbox.tools.redeem');
        Route::get('/my-account/news', [UserNewsArticleController::class, 'index'])->name('account.news.index');
        Route::get('/my-account/news/submit', [UserNewsArticleController::class, 'create'])->name('account.news.create');
        Route::get('/my-account/news/candidates/search', [UserNewsArticleController::class, 'searchCandidates'])->middleware('throttle:30,1')->name('account.news.candidates.search');
        Route::post('/my-account/news', [UserNewsArticleController::class, 'store'])->middleware('throttle:3,10')->name('account.news.store');
        Route::get('/my-account/events', [UserEventController::class, 'index'])->name('account.events.index');
        Route::get('/my-account/events/submit', [UserEventController::class, 'create'])->name('account.events.create');
        Route::post('/my-account/events', [UserEventController::class, 'store'])->middleware('throttle:3,10')->name('account.events.store');
        Route::get('/my-account/links', [UserLinkController::class, 'index'])->name('account.links.index');
        Route::get('/my-account/links/submit', [UserLinkController::class, 'create'])->name('account.links.create');
        Route::post('/my-account/links', [UserLinkController::class, 'store'])->middleware('throttle:3,10')->name('account.links.store');
        Route::middleware(['aspirant', 'aspirant.owner'])->group(function () {
            Route::get('/aspirant/audits', [AspirantAuditController::class, 'index'])->name('aspirant.audits.index');
            Route::get('/aspirant/audits/{audit}', [AspirantAuditController::class, 'show'])->name('aspirant.audits.show');
        });
        Route::middleware('aspirant')->group(function () {
            Route::get('/aspirant/dashboard', AspirantDashboardController::class)->name('aspirant.dashboard');
            Route::get('/aspirant/password', [AccountPasswordController::class, 'editAspirant'])->name('aspirant.password.edit');
            Route::get('/aspirant/news', [AspirantNewsArticleController::class, 'index'])->name('aspirant.news.index');
            Route::get('/aspirant/news/submit', [AspirantNewsArticleController::class, 'create'])->name('aspirant.news.create');
            Route::get('/aspirant/news/candidates/search', [AspirantNewsArticleController::class, 'searchCandidates'])->middleware('throttle:30,1')->name('aspirant.news.candidates.search');
            Route::post('/aspirant/news', [AspirantNewsArticleController::class, 'store'])->middleware('throttle:3,10')->name('aspirant.news.store');
            Route::get('/aspirant/events', [AspirantEventController::class, 'index'])->name('aspirant.events.index');
            Route::get('/aspirant/events/create', [AspirantEventController::class, 'create'])->name('aspirant.events.create');
            Route::post('/aspirant/events', [AspirantEventController::class, 'store'])->middleware('throttle:3,10')->name('aspirant.events.store');
            Route::post('/aspirant/cover-photo', [AspirantDashboardController::class, 'updateCoverPhoto'])->middleware('throttle:6,10')->name('aspirant.cover-photo.update');
            Route::patch('/aspirant/social-links', [AspirantDashboardController::class, 'updateSocialLinks'])->middleware('throttle:20,1')->name('aspirant.social-links.update');
            Route::patch('/aspirant/media', [AspirantDashboardController::class, 'updateMedia'])->middleware('throttle:10,10')->name('aspirant.media.update');
            Route::put('/aspirant/campaign-priorities', [CandidateCampaignPriorityController::class, 'update'])->middleware('throttle:10,10')->name('aspirant.campaign-priorities.update');
            Route::delete('/aspirant/team/{member}', [AspirantDashboardController::class, 'removeTeamMember'])->middleware('throttle:20,1')->name('aspirant.team.destroy');
            Route::get('/aspirant/tools/{key}', [AspirantToolController::class, 'show'])->name('aspirant.tools.show');
            Route::post('/aspirant/tool-activation-requests', [AspirantToolActivationRequestController::class, 'store'])->middleware('throttle:6,10')->name('aspirant.tool-activation-requests.store');
            Route::get('/aspirant/tokens', [AspirantTokenController::class, 'index'])->name('aspirant.tokens.index');
            Route::get('/aspirant/support', [AspirantSupportController::class, 'index'])->name('aspirant.support.index');
            Route::post('/aspirant/support/activation', [AspirantSupportController::class, 'requestActivation'])->middleware('throttle:6,10')->name('aspirant.support.activation');
            Route::get('/aspirant/support/agreement', [AspirantSupportController::class, 'agreement'])->name('aspirant.support.agreement');
            Route::post('/aspirant/support/withdrawals', [AspirantSupportController::class, 'storeWithdrawal'])->middleware('throttle:6,10')->name('aspirant.support.withdrawals.store');
            Route::post('/aspirant/support/withdrawals/{withdrawal}/cancel', [AspirantSupportController::class, 'cancelWithdrawal'])->middleware('throttle:10,1')->name('aspirant.support.withdrawals.cancel');
            Route::post('/aspirant/support/withdrawals/{withdrawal}/receipts', [AspirantSupportController::class, 'storeReceipt'])->middleware('throttle:20,10')->name('aspirant.support.withdrawals.receipts');
            Route::post('/aspirant/support/{aspirantSupportPayment}/reply', [AspirantSupportController::class, 'reply'])->middleware('throttle:10,1')->name('aspirant.support.reply');
            Route::post('/aspirant/tokens/purchase', [AspirantTokenController::class, 'purchase'])->name('aspirant.tokens.purchase');
            Route::post('/aspirant/sms-balance-requests', [AspirantSmsBalanceRequestController::class, 'store'])->middleware('throttle:6,10')->name('aspirant.sms-balance-requests.store');
            Route::get('/aspirant/campaign-website/samples', [AspirantToolController::class, 'websiteSamples'])->name('aspirant.campaign-website.samples');
            Route::post('/aspirant/tools/bulk-sms/send', [AspirantToolController::class, 'sendBulkSms'])->name('aspirant.tools.bulk-sms.send');
            Route::post('/aspirant/tools/bulk-sms/contacts/import', [AspirantToolController::class, 'importBulkSmsContacts'])->middleware('throttle:6,10')->name('aspirant.tools.bulk-sms.contacts.import');
            Route::post('/aspirant/tools/opinion-polls/polls', [AspirantToolController::class, 'storePoll'])->name('aspirant.tools.polls.store');
            Route::post('/aspirant/tools/call-center/script', [AspirantToolController::class, 'saveCallScript'])->middleware('throttle:10,10')->name('aspirant.tools.call-center.script');
            Route::post('/aspirant/tools/call-center/calls', [AspirantToolController::class, 'storeCallLog'])->middleware('throttle:60,1')->name('aspirant.tools.call-center.calls');
            Route::post('/aspirant/tools/campaign-website/request', [AspirantToolController::class, 'storeWebsiteRequest'])->middleware('throttle:3,10')->name('aspirant.tools.campaign-website.request');
            Route::post('/aspirant/tools/support-groups/contacts', [AspirantToolController::class, 'storeSupportContact'])->middleware('throttle:30,1')->name('aspirant.tools.support-groups.contacts.store');
            Route::post('/aspirant/tools/support-groups/contacts/import', [AspirantToolController::class, 'importSupportContacts'])->middleware('throttle:6,10')->name('aspirant.tools.support-groups.contacts.import');
            Route::patch('/aspirant/tools/support-groups/contacts/{candidateSupportContact}', [AspirantToolController::class, 'updateSupportContact'])->middleware('throttle:30,1')->name('aspirant.tools.support-groups.contacts.update');
            Route::delete('/aspirant/tools/support-groups/contacts/{candidateSupportContact}', [AspirantToolController::class, 'destroySupportContact'])->middleware('throttle:30,1')->name('aspirant.tools.support-groups.contacts.destroy');
        });

        Route::middleware('party')->prefix('party')->name('party.')->group(function () {
            Route::get('/dashboard', [PoliticalPartyDashboardController::class, 'index'])->name('dashboard');
            Route::get('/aspirants/search/{context}', [PoliticalPartyDashboardController::class, 'searchCandidates'])->middleware('throttle:30,1')->name('candidates.search');
            Route::get('/aspirants/create', [PoliticalPartyDashboardController::class, 'createCandidate'])->name('candidates.create');
            Route::post('/aspirants', [PoliticalPartyDashboardController::class, 'storeCandidate'])->name('candidates.store');
            Route::get('/aspirants/{candidate}/edit', [PoliticalPartyDashboardController::class, 'editCandidate'])->name('candidates.edit');
            Route::put('/aspirants/{candidate}', [PoliticalPartyDashboardController::class, 'updateCandidate'])->name('candidates.update');
            Route::post('/aspirant-claims', [PoliticalPartyDashboardController::class, 'claim'])->name('claims.store');
            Route::post('/officials', [PoliticalPartyDashboardController::class, 'invite'])->name('officials.store');
            Route::delete('/officials/{user}', [PoliticalPartyDashboardController::class, 'removeOfficial'])->name('officials.destroy');
            Route::post('/tokens/purchase', [PoliticalPartyDashboardController::class, 'purchase'])->name('tokens.purchase');
            Route::post('/tokens/distribute', [PoliticalPartyDashboardController::class, 'distribute'])->name('tokens.distribute');
        });
        Route::middleware(['admin', 'superadmin'])->group(function () {
            Route::get('/admin/audits', [AuditController::class, 'index'])->name('audits.index');
            Route::get('/admin/audits/contributors/export', [AuditController::class, 'exportContributors'])->name('audits.contributors.export');
            Route::get('/admin/audits/{audit}', [AuditController::class, 'show'])->name('audits.show');
            Route::get('/admin/political-parties/export', [PoliticalPartyController::class, 'export'])
                        ->middleware('permission:parties.view')
                        ->name('political-parties.export');
            Route::get('/admin/coalitions/export', [CoalitionController::class, 'export'])
                        ->middleware('permission:parties.view')
                        ->name('coalitions.export');
        });
        Route::middleware('admin')->group(function () {
            Route::get('candidates/import/template', [CandidateController::class, 'importTemplate'])
                ->middleware('permission:aspirants.create')
                ->name('candidates.import.template');
            Route::post('candidates/import', [CandidateController::class, 'import'])
                ->middleware('permission:aspirants.create')
                ->name('candidates.import');
            Route::post('candidates/{candidate}/import/publish', [CandidateController::class, 'publishImport'])
                ->middleware('permission:aspirants.approve')
                ->name('candidates.import.publish');
            Route::post('candidates/{candidate}/import/discard', [CandidateController::class, 'discardImport'])
                ->middleware('permission:aspirants.delete')
                ->name('candidates.import.discard');
            Route::post('candidates/export', [CandidateController::class, 'export'])
                ->middleware(['superadmin', 'permission:aspirants.create'])
                ->name('candidates.export');
            Route::post('candidates/export/claimed', [CandidateController::class, 'exportClaimed'])
                ->middleware(['superadmin', 'permission:aspirants.create'])
                ->name('candidates.export.claimed');
            Route::get('candidates/export/{run}/download', [CandidateController::class, 'exportDownload'])
                ->middleware(['superadmin', 'permission:aspirants.view'])
                ->name('candidates.export.download');
            Route::get('candidate-duplicates', [CandidateDuplicateController::class, 'index'])
                ->middleware('permission:aspirants.view')
                ->name('candidate-duplicates.index');
            Route::post('candidate-duplicates/scan', [CandidateDuplicateController::class, 'scan'])
                ->middleware('permission:aspirants.update')
                ->name('candidate-duplicates.scan');
            Route::post('candidate-duplicates/scan-groups/{group}/dismiss', [CandidateDuplicateController::class, 'dismissScanGroup'])
                ->middleware('permission:aspirants.update')
                ->name('candidate-duplicates.scan.dismiss');
            Route::post('candidate-duplicates/merge', [CandidateDuplicateController::class, 'merge'])
                ->middleware('permission:aspirants.delete')
                ->name('candidate-duplicates.merge');
            Route::post('candidate-duplicates/{candidate}/dismiss', [CandidateDuplicateController::class, 'dismiss'])
                ->middleware('permission:aspirants.update')
                ->name('candidate-duplicates.dismiss');
            Route::delete('candidate-duplicates/{candidate}', [CandidateDuplicateController::class, 'destroy'])
                ->middleware('permission:aspirants.delete')
                ->name('candidate-duplicates.destroy');
            Route::post('candidates/export/{run}/cancel', [CandidateController::class, 'cancelExport'])
                ->middleware(['superadmin', 'permission:aspirants.create'])
                ->name('candidates.export.cancel');
            Route::get('candidates/transfer/{run}/status', [CandidateController::class, 'transferStatus'])
                ->middleware('permission:aspirants.view')
                ->name('candidates.transfer.status');

            Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view')->name('dashboard');
            Route::get('/dashboard/stats', [DashboardController::class, 'stats'])->middleware('permission:voters.view')->name('dashboard.stats');
            Route::get('/dashboard/stations', [DashboardController::class, 'stations'])->middleware('permission:data.view')->name('dashboard.stations');
            Route::post('/stations', [DashboardController::class, 'storeStation'])->middleware('permission:data.create')->name('stations.store');
            Route::put('/stations/{station}', [DashboardController::class, 'updateStation'])->middleware('permission:data.update')->name('stations.update');
            Route::delete('/stations/{station}', [DashboardController::class, 'destroyStation'])->middleware('permission:data.delete')->name('stations.destroy');
            Route::get('/dashboard/messages', [DashboardController::class, 'messages'])->middleware('permission:messages.view')->name('dashboard.messages');
            Route::get('/live-stat-figures', [LiveStatFigureController::class, 'index'])->middleware('permission:live-stats.view')->name('live-stat-figures.index');
            Route::post('/live-stat-figures', [LiveStatFigureController::class, 'store'])->middleware('permission:live-stats.create')->name('live-stat-figures.store');
            Route::delete('/live-stat-figures/batches/{batchId}', [LiveStatFigureController::class, 'destroyBatch'])->middleware('permission:live-stats.delete')->name('live-stat-figures.batches.destroy');
            Route::delete('/live-stat-figures/{liveStatFigure}', [LiveStatFigureController::class, 'destroy'])->middleware('permission:live-stats.delete')->name('live-stat-figures.destroy');

            Route::get('/smtp', [SmtpController::class, 'index'])->middleware('permission:settings.view')->name('admin.smtp');
            Route::post('/smtp', [SmtpController::class, 'update'])->middleware('permission:settings.update')->name('admin.smtp.update');
            Route::get('/recaptcha', [RecaptchaSettingController::class, 'index'])->middleware('permission:settings.view')->name('admin.recaptcha');
            Route::post('/recaptcha', [RecaptchaSettingController::class, 'update'])->middleware('permission:settings.update')->name('admin.recaptcha.update');
            Route::get('/tracking', [TrackingSettingController::class, 'index'])->middleware('permission:settings.view')->name('admin.tracking');
            Route::post('/tracking', [TrackingSettingController::class, 'update'])->middleware('permission:settings.update')->name('admin.tracking.update');

            Route::get('/admin/spam-filter', [SpamFilterController::class, 'index'])->middleware('permission:settings.view')->name('spam-filter.index');
            Route::post('/admin/spam-filter/analyze', [SpamFilterController::class, 'analyze'])->middleware('permission:settings.update')->name('spam-filter.analyze');
            Route::post('/admin/spam-filter/samples', [SpamFilterController::class, 'storeSample'])->middleware('permission:settings.update')->name('spam-filter.samples.store');
            Route::delete('/admin/spam-filter/samples/{spamSample}', [SpamFilterController::class, 'destroySample'])->middleware('permission:settings.update')->name('spam-filter.samples.destroy');
            Route::post('/admin/spam-filter/samples/{spamSample}/block-ip', [SpamFilterController::class, 'blockIp'])->middleware('permission:settings.update')->name('spam-filter.samples.block-ip');
            Route::post('/admin/spam-filter/rules', [SpamFilterController::class, 'storeRule'])->middleware('permission:settings.update')->name('spam-filter.rules.store');
            Route::patch('/admin/spam-filter/rules/{spamRule}', [SpamFilterController::class, 'toggleRule'])->middleware('permission:settings.update')->name('spam-filter.rules.toggle');
            Route::delete('/admin/spam-filter/rules/{spamRule}', [SpamFilterController::class, 'destroyRule'])->middleware('permission:settings.update')->name('spam-filter.rules.destroy');
            Route::get('/admin/sitemap', [AdminSitemapController::class, 'index'])->middleware('permission:sitemap.view')->name('sitemap.admin');
            Route::post('/admin/sitemap/regenerate', [AdminSitemapController::class, 'regenerate'])->middleware(['permission:sitemap.regenerate', 'throttle:6,10'])->name('sitemap.regenerate');
            Route::get('/admin/popular', [PopularContentController::class, 'index'])->middleware('permission:frontend-pages.view')->name('admin.popular');
            Route::get('/admin/coordinators-guide', [CoordinatorsGuideController::class, 'index'])->middleware('permission:guide.view')->name('coordinators-guide.index');
            Route::put('/admin/coordinators-guide', [CoordinatorsGuideController::class, 'update'])->middleware('permission:guide.update')->name('coordinators-guide.update');
            Route::get('/admin/send-emails', [OutreachController::class, 'emailIndex'])->middleware('permission:messages.view')->name('outreach.email');
            Route::get('/admin/send-sms', [OutreachController::class, 'smsIndex'])->middleware('permission:messages.view')->name('outreach.sms');
            Route::post('/admin/outreach', [OutreachController::class, 'store'])->middleware(['permission:messages.create', 'throttle:20,1'])->name('outreach.store');
            Route::get('/admin/outreach/{campaign}', [OutreachController::class, 'show'])->middleware('permission:messages.view')->name('outreach.show');
            Route::get('/notifications/emails', [NotificationEmailController::class, 'index'])->middleware('permission:settings.view')->name('notification-emails.index');
            Route::get('/notifications/emails/{key}/edit', [NotificationEmailController::class, 'edit'])->middleware('permission:settings.view')->name('notification-emails.edit');
            Route::put('/notifications/emails/{key}', [NotificationEmailController::class, 'update'])->middleware('permission:settings.update')->name('notification-emails.update');
            Route::post('/notifications/emails/{key}/toggle', [NotificationEmailController::class, 'toggle'])->middleware('permission:settings.update')->name('notification-emails.toggle');
            Route::post('/notifications/emails/{key}/test', [NotificationEmailController::class, 'sendTest'])->middleware('permission:settings.update')->name('notification-emails.test');

            Route::resource('positions', PositionController::class)->except(['show'])->middleware('permission:aspirants.view');
            Route::get('/campaign-priority-categories', [CampaignPriorityCategoryController::class, 'index'])->middleware('permission:aspirants.view')->name('campaign-priority-categories.index');
            Route::post('/campaign-priority-categories', [CampaignPriorityCategoryController::class, 'store'])->middleware('permission:aspirants.create')->name('campaign-priority-categories.store');
            Route::put('/campaign-priority-categories/{campaignPriorityCategory}', [CampaignPriorityCategoryController::class, 'update'])->middleware('permission:aspirants.update')->name('campaign-priority-categories.update');
            Route::delete('/campaign-priority-categories/{campaignPriorityCategory}', [CampaignPriorityCategoryController::class, 'destroy'])->middleware('permission:aspirants.delete')->name('campaign-priority-categories.destroy');
            Route::patch('/candidates/{candidate}/campaign-priorities/{candidateCampaignPriority}', [CandidateCampaignPriorityReviewController::class, 'update'])->middleware(['permission:aspirants.approve', 'throttle:30,1'])->name('candidate-campaign-priorities.review');
            Route::get('/candidates/search', [CandidateController::class, 'search'])->middleware('permission:aspirants.view')->name('candidates.search');
            Route::patch('/candidates/{candidate}/featured', [CandidateController::class, 'toggleFeatured'])->middleware('permission:aspirants.update')->name('candidates.featured');
            Route::patch('/candidates/approval/bulk', [CandidateController::class, 'bulkApprove'])->middleware('permission:aspirants.approve')->name('candidates.approval.bulk');
            Route::patch('/candidates/{candidate}/approval', [CandidateController::class, 'updateApproval'])->middleware('permission:aspirants.approve')->name('candidates.approval');
            Route::post('/candidates/{candidate}/claim-link', [CandidateController::class, 'sendClaimLink'])->middleware(['permission:aspirants.update', 'throttle:30,1'])->name('candidates.claim-link');
            Route::post('/candidates/{candidate}/account', [CandidateController::class, 'storeAccount'])->middleware(['permission:aspirants.update', 'throttle:20,1'])->name('candidates.account.store');
            Route::post('/candidates/{candidate}/password', [CandidateController::class, 'updatePassword'])->middleware(['permission:aspirants.update', 'throttle:20,1'])->name('candidates.password.update');
            Route::post('/candidates/{candidate}/password-reset', [CandidateController::class, 'sendPasswordReset'])->middleware(['permission:aspirants.update', 'throttle:10,1'])->name('candidates.password.reset');
            Route::post('/candidates/{candidate}/login-as/{user}', [AspirantImpersonationController::class, 'start'])->middleware(['permission:aspirants.update', 'throttle:20,1'])->name('candidates.login-as');
            Route::patch('/candidate-claim-requests/{claimRequest}', [AdminCandidateClaimRequestController::class, 'update'])->middleware(['permission:aspirants.update', 'throttle:30,1'])->name('candidate-claim-requests.update');
            Route::patch('/candidate-claim-requests/{claimRequest}/dashboard-access', [AdminCandidateClaimRequestController::class, 'updateDashboardAccess'])->middleware(['permission:aspirants.update', 'throttle:30,1'])->name('candidate-claim-requests.dashboard-access');
            Route::get('/admin/parliament-members', [ParliamentMemberController::class, 'index'])->middleware('permission:aspirants.view')->name('parliament-members.index');
            Route::post('/admin/parliament-members/import', [ParliamentMemberController::class, 'import'])->middleware(['permission:aspirants.approve', 'throttle:3,10'])->name('parliament-members.import');
            Route::patch('/admin/parliament-members/{parliamentMember}/link', [ParliamentMemberController::class, 'link'])->middleware(['permission:aspirants.update', 'throttle:30,1'])->name('parliament-members.link');
            Route::patch('/admin/parliament-members/{parliamentMember}/publish', [ParliamentMemberController::class, 'publish'])->middleware(['permission:aspirants.approve', 'throttle:30,1'])->name('parliament-members.publish');
            Route::post('/admin/parliament-members/{parliamentMember}/retry', [ParliamentMemberController::class, 'retry'])->middleware(['permission:aspirants.update', 'throttle:30,1'])->name('parliament-members.retry');
            Route::resource('candidates', CandidateController::class)->except(['show'])->middleware('permission:aspirants.view');
            Route::get('/tags', [TagController::class, 'index'])->middleware('permission:tags.view')->name('tags.index');
            Route::post('/tags', [TagController::class, 'store'])->middleware('permission:tags.create')->name('tags.store');
            Route::delete('/tags/{tag}', [TagController::class, 'destroy'])->middleware('permission:tags.delete')->name('tags.destroy');
            Route::get('/admin/party-management', [PoliticalPartyManagementController::class, 'index'])->middleware('permission:parties.view')->name('party-management.index');
            Route::post('/admin/party-management/officials', [PoliticalPartyManagementController::class, 'storeOfficial'])->middleware('permission:parties.update')->name('party-management.officials.store');
            Route::patch('/admin/party-management/parties/{politicalParty}/officials/{user}', [PoliticalPartyManagementController::class, 'status'])->middleware('permission:parties.update')->name('party-management.officials.status');
            Route::patch('/admin/party-management/accounts/{accountRequest}', [PoliticalPartyManagementController::class, 'account'])->middleware('permission:parties.update')->name('party-management.accounts.update');
            Route::get('/admin/party-management/accounts/{accountRequest}/document', [PoliticalPartyManagementController::class, 'document'])->middleware('permission:parties.view')->name('party-management.accounts.document');
            Route::patch('/admin/party-management/claims/{claim}', [PoliticalPartyManagementController::class, 'claim'])->middleware('permission:parties.update')->name('party-management.claims.update');
            // Each action checks its own permission: a role allowed to edit
            // coalitions or parties does not also need the view permission.
            Route::get('/admin/political-parties', [PoliticalPartyController::class, 'index'])->middleware('permission:parties.view')->name('political-parties.index');
            Route::get('/admin/political-parties/create', [PoliticalPartyController::class, 'create'])->middleware('permission:parties.create')->name('political-parties.create');
            Route::post('/admin/political-parties', [PoliticalPartyController::class, 'store'])->middleware('permission:parties.create')->name('political-parties.store');
            Route::get('/admin/political-parties/{politicalParty}/edit', [PoliticalPartyController::class, 'edit'])->middleware('permission:parties.update')->name('political-parties.edit');
            Route::put('/admin/political-parties/{politicalParty}', [PoliticalPartyController::class, 'update'])->middleware('permission:parties.update')->name('political-parties.update');
            Route::delete('/admin/political-parties/{politicalParty}', [PoliticalPartyController::class, 'destroy'])->middleware('permission:parties.delete')->name('political-parties.destroy');

            Route::get('/admin/coalitions', [CoalitionController::class, 'index'])->middleware('permission:parties.view')->name('coalitions.index');
            Route::get('/admin/coalitions/create', [CoalitionController::class, 'create'])->middleware('permission:parties.create')->name('coalitions.create');
            Route::post('/admin/coalitions', [CoalitionController::class, 'store'])->middleware('permission:parties.create')->name('coalitions.store');
            Route::get('/admin/coalitions/{coalition}/edit', [CoalitionController::class, 'edit'])->middleware('permission:parties.update')->name('coalitions.edit');
            Route::put('/admin/coalitions/{coalition}', [CoalitionController::class, 'update'])->middleware('permission:parties.update')->name('coalitions.update');
            Route::delete('/admin/coalitions/{coalition}', [CoalitionController::class, 'destroy'])->middleware('permission:parties.delete')->name('coalitions.destroy');

            Route::get('/admin/news', [NewsArticleController::class, 'index'])->middleware('permission:news.view')->name('news.index');
            Route::get('/admin/news/create', [NewsArticleController::class, 'create'])->middleware('permission:news.create')->name('news.create');
            Route::post('/admin/news', [NewsArticleController::class, 'store'])->middleware('permission:news.create')->name('news.store');
            Route::get('/admin/news/{news}/edit', [NewsArticleController::class, 'edit'])->middleware('permission:news.update')->name('news.edit');
            Route::put('/admin/news/{news}', [NewsArticleController::class, 'update'])->middleware('permission:news.update')->name('news.update');
            Route::delete('/admin/news/{news}', [NewsArticleController::class, 'destroy'])->middleware('permission:news.delete')->name('news.destroy');

            Route::get('/admin/contact-messages', [ContactMessageController::class, 'index'])->middleware('permission:contact-messages.view')->name('contact-messages.index');
            Route::get('/admin/contact-messages/{contactMessage}', [ContactMessageController::class, 'show'])->middleware('permission:contact-messages.view')->name('contact-messages.show');
            Route::patch('/admin/contact-messages/{contactMessage}', [ContactMessageController::class, 'update'])->middleware('permission:contact-messages.manage')->name('contact-messages.update');
            Route::delete('/admin/contact-messages/{contactMessage}', [ContactMessageController::class, 'destroy'])->middleware('permission:contact-messages.manage')->name('contact-messages.destroy');
            Route::get('/admin/funding', [FundingController::class, 'index'])->middleware('permission:funding.view')->name('funding.index');
            Route::post('/admin/funding/accounts', [FundingController::class, 'storeAccount'])->middleware('permission:funding.manage')->name('funding.accounts.store');
            Route::patch('/admin/funding/accounts/{account}', [FundingController::class, 'updateAccount'])->middleware('permission:funding.manage')->name('funding.accounts.update');
            Route::get('/admin/funding/agreements/{agreement}', [FundingController::class, 'agreement'])->middleware('permission:funding.view')->name('funding.agreements.show');
            Route::get('/admin/funding/contributions', [FundingController::class, 'contributions'])->middleware('permission:funding.view')->name('funding.contributions');
            Route::get('/admin/funding/withdrawals', [FundingController::class, 'withdrawals'])->middleware('permission:funding.view')->name('funding.withdrawals');
            Route::patch('/admin/funding/withdrawals/{withdrawal}', [FundingController::class, 'reviewWithdrawal'])->middleware('permission:funding.withdrawals')->name('funding.withdrawals.review');
            Route::get('/admin/funding/settings', [FundingController::class, 'settings'])->middleware('permission:funding.charges')->name('funding.settings');
            Route::put('/admin/funding/settings', [FundingController::class, 'updateSettings'])->middleware('permission:funding.charges')->name('funding.settings.update');
            Route::get('/admin/funding/charges', [FundingController::class, 'charges'])->middleware('permission:funding.charges')->name('funding.charges');
            Route::post('/admin/funding/charges', [FundingController::class, 'storeCharge'])->middleware('permission:funding.charges')->name('funding.charges.store');
            Route::put('/admin/funding/charges/{charge}', [FundingController::class, 'updateCharge'])->middleware('permission:funding.charges')->name('funding.charges.update');
            Route::delete('/admin/funding/charges/{charge}', [FundingController::class, 'destroyCharge'])->middleware('permission:funding.charges')->name('funding.charges.destroy');

            Route::get('/admin/videos', [VideoController::class, 'index'])->middleware('permission:videos.view')->name('videos.index');
            Route::get('/admin/videos/create', [VideoController::class, 'create'])->middleware('permission:videos.create')->name('videos.create');
            Route::post('/admin/videos', [VideoController::class, 'store'])->middleware('permission:videos.create')->name('videos.store');
            Route::get('/admin/videos/{video}/edit', [VideoController::class, 'edit'])->middleware('permission:videos.update')->name('videos.edit');
            Route::put('/admin/videos/{video}', [VideoController::class, 'update'])->middleware('permission:videos.update')->name('videos.update');
            Route::delete('/admin/videos/{video}', [VideoController::class, 'destroy'])->middleware('permission:videos.delete')->name('videos.destroy');

            Route::get('/news-comments', [NewsCommentController::class, 'index'])->middleware('permission:news-comments.moderate')->name('news-comments.index');
            Route::put('/news-comments/{newsComment}', [NewsCommentController::class, 'update'])->middleware('permission:news-comments.moderate')->name('news-comments.update');
            Route::delete('/news-comments/{newsComment}', [NewsCommentController::class, 'destroy'])->middleware('permission:news-comments.moderate')->name('news-comments.destroy');

            Route::get('/admin/polls', [PollController::class, 'index'])->middleware('permission:polls.view')->name('polls.index');
            Route::get('/admin/polls/create', [PollController::class, 'create'])->middleware('permission:polls.create')->name('polls.create');
            Route::get('/admin/polls/aspirants', [PollController::class, 'aspirantPicker'])->middleware('permission:polls.view,polls.create,polls.update')->name('polls.aspirants');
            Route::post('/admin/polls', [PollController::class, 'store'])->middleware('permission:polls.create')->name('polls.store');
            Route::get('/admin/polls/{poll}/edit', [PollController::class, 'edit'])->middleware('permission:polls.update')->name('polls.edit');
            Route::put('/admin/polls/{poll}', [PollController::class, 'update'])->middleware('permission:polls.update')->name('polls.update');
            Route::delete('/admin/polls/{poll}', [PollController::class, 'destroy'])->middleware('permission:polls.delete')->name('polls.destroy');
            Route::get('/admin/polls/{poll}/results', [PollController::class, 'results'])->middleware('permission:polls.view')->name('polls.results');
            Route::get('/poll-comments', [PollController::class, 'pendingComments'])->middleware('permission:poll-comments.moderate')->name('poll-comments.index');
            Route::put('/poll-comments/{pollComment}', [PollController::class, 'moderateComment'])->middleware('permission:poll-comments.moderate')->name('poll-comments.update');
            Route::delete('/poll-comments/{pollComment}', [PollController::class, 'destroyComment'])->middleware('permission:poll-comments.moderate')->name('poll-comments.destroy');

            Route::get('/admin/events', [AdminEventController::class, 'index'])->middleware('permission:events.view')->name('events.index');
            Route::get('/admin/events/create', [AdminEventController::class, 'create'])->middleware('permission:events.create')->name('events.create');
            Route::post('/admin/events', [AdminEventController::class, 'store'])->middleware('permission:events.create')->name('events.store');
            Route::get('/admin/events/{event}/edit', [AdminEventController::class, 'edit'])->middleware('permission:events.update')->name('events.edit');
            Route::match(['put', 'patch'], '/admin/events/{event}', [AdminEventController::class, 'update'])->middleware('permission:events.update')->name('events.update');
            Route::delete('/admin/events/{event}', [AdminEventController::class, 'destroy'])->middleware('permission:events.delete')->name('events.destroy');
            Route::patch('/admin/events/{event}/approval', [AdminEventController::class, 'updateApproval'])->middleware(['permission:events.approve', 'throttle:30,1'])->name('events.approval');

            Route::get('/admin/links', [LinkController::class, 'index'])->middleware('permission:links.view')->name('links.index');
            Route::get('/admin/links/export', [LinkController::class, 'export'])->middleware(['superadmin', 'permission:links.view', 'throttle:10,1'])->name('links.export');
            Route::get('/admin/links/export-submitters', [LinkController::class, 'exportSubmitters'])->middleware(['superadmin', 'permission:links.view', 'throttle:10,1'])->name('links.export-submitters');
            Route::get('/admin/links/create', [LinkController::class, 'create'])->middleware('permission:links.create')->name('links.create');
            Route::post('/admin/links', [LinkController::class, 'store'])->middleware(['permission:links.create', 'throttle:3,10'])->name('links.store');
            Route::get('/admin/links/{resourceLink}/edit', [LinkController::class, 'edit'])->middleware('permission:links.update')->name('links.edit');
            Route::put('/admin/links/{resourceLink}', [LinkController::class, 'update'])->middleware(['permission:links.update', 'throttle:30,1'])->name('links.update');
            Route::patch('/admin/links/{resourceLink}/approval', [LinkController::class, 'updateApproval'])->middleware(['permission:links.approve', 'throttle:30,1'])->name('links.approval');
            Route::delete('/admin/links/{resourceLink}', [LinkController::class, 'destroy'])->middleware('permission:links.delete')->name('links.destroy');

            Route::get('/admin/events/{event}/registrations', [AdminEventController::class, 'registrations'])->middleware('permission:events.view')->name('events.registrations');
            Route::post('/admin/events/{event}/registrations/{registration}/resend', [AdminEventController::class, 'resendTicketEmail'])->middleware('permission:events.update')->name('events.registrations.resend');
            Route::post('/admin/events/{event}/registrations/{registration}/tickets/generate', [AdminEventController::class, 'generateTickets'])->middleware('permission:events.update')->name('events.registrations.tickets.generate');
            Route::post('/admin/events/{event}/registrations/{registration}/tickets/{ticket}/check-in', [AdminEventController::class, 'checkInTicket'])->middleware('permission:events.update')->name('events.tickets.checkin');

            Route::resource('candidate-token-packages', CandidateTokenPackageController::class)->except(['show'])->middleware('permission:tokens.view');
            Route::resource('candidate-token-rates', CandidateTokenRateController::class)->except(['show'])->middleware('permission:tokens.view');
            Route::get('/candidate-token-purchases', [CandidateTokenPurchaseController::class, 'index'])->middleware('permission:tokens.view')->name('candidate-token-purchases.index');
            Route::get('/candidate-token-ledger', [CandidateTokenLedgerController::class, 'index'])->middleware('permission:tokens.view')->name('candidate-token-ledger.index');
            Route::get('/sms-balance-requests', [SmsBalanceRequestController::class, 'index'])->middleware('permission:messages.view')->name('sms-balance-requests.index');
            Route::patch('/sms-balance-requests/{candidateSmsBalanceRequest}', [SmsBalanceRequestController::class, 'update'])->middleware('permission:messages.create')->name('sms-balance-requests.update');

            Route::resource('/admin/campaign-tools', CampaignToolController::class)
                ->parameters(['campaign-tools' => 'campaignTool'])
                ->names('campaign-tools')
                ->except(['show'])->middleware('permission:aspirants.view');
            Route::post('/admin/campaign-tools/{campaignTool}/portfolio-sections', [CampaignToolPortfolioSectionController::class, 'store'])->middleware('permission:aspirants.update')->name('campaign-tools.portfolio-sections.store');
            Route::put('/admin/campaign-tools/{campaignTool}/portfolio-sections/{section}', [CampaignToolPortfolioSectionController::class, 'update'])->middleware('permission:aspirants.update')->name('campaign-tools.portfolio-sections.update');
            Route::delete('/admin/campaign-tools/{campaignTool}/portfolio-sections/{section}', [CampaignToolPortfolioSectionController::class, 'destroy'])->middleware('permission:aspirants.update')->name('campaign-tools.portfolio-sections.destroy');
            Route::post('/admin/campaign-tools/{campaignTool}/portfolio', [CampaignToolPortfolioController::class, 'store'])->middleware('permission:aspirants.update')->name('campaign-tools.portfolio.store');
            Route::put('/admin/campaign-tools/{campaignTool}/portfolio/{item}', [CampaignToolPortfolioController::class, 'update'])->middleware('permission:aspirants.update')->name('campaign-tools.portfolio.update');
            Route::delete('/admin/campaign-tools/{campaignTool}/portfolio/{item}', [CampaignToolPortfolioController::class, 'destroy'])->middleware('permission:aspirants.update')->name('campaign-tools.portfolio.destroy');
            Route::post('/admin/campaign-tools/{campaignTool}/packages', [CampaignToolPackageController::class, 'store'])->middleware('permission:campaign-tool-requests.update')->name('campaign-tools.packages.store');
            Route::put('/admin/campaign-tools/{campaignTool}/packages/{package}', [CampaignToolPackageController::class, 'update'])->middleware('permission:campaign-tool-requests.update')->name('campaign-tools.packages.update');
            Route::delete('/admin/campaign-tools/{campaignTool}/packages/{package}', [CampaignToolPackageController::class, 'destroy'])->middleware('permission:campaign-tool-requests.update')->name('campaign-tools.packages.destroy');
            Route::get('/admin/campaign-tool-requests', [CampaignToolRequestController::class, 'index'])->middleware('permission:campaign-tool-requests.view')->name('campaign-tool-requests.index');
            Route::patch('/admin/campaign-tool-requests/{campaignToolRequest}', [CampaignToolRequestController::class, 'update'])->middleware('permission:campaign-tool-requests.update')->name('campaign-tool-requests.update');
            Route::post('/admin/campaign-tool-requests/{campaignToolRequest}/spam', [CampaignToolRequestController::class, 'reportSpam'])->middleware('permission:campaign-tool-requests.update')->name('campaign-tool-requests.spam');
            Route::delete('/admin/campaign-tool-requests/{campaignToolRequest}', [CampaignToolRequestController::class, 'destroy'])->middleware('permission:campaign-tool-requests.delete')->name('campaign-tool-requests.destroy');
            Route::get('/admin/public-pulse', [PublicPulseJobController::class, 'index'])->middleware('permission:public-pulse.view')->name('public-pulse.index');
            Route::post('/admin/public-pulse/jobs', [PublicPulseJobController::class, 'store'])->middleware(['permission:public-pulse.create', 'throttle:10,10'])->name('public-pulse.jobs.store');
            Route::put('/admin/public-pulse/homepage', [PublicPulseJobController::class, 'updateHomepage'])->middleware('permission:public-pulse.update')->name('public-pulse.homepage.update');
            Route::get('/admin/public-pulse/jobs/{publicPulseJob}', [PublicPulseJobController::class, 'show'])->middleware('permission:public-pulse.view')->name('public-pulse.jobs.show');
            Route::patch('/admin/public-pulse/jobs/{publicPulseJob}/sync', [PublicPulseJobController::class, 'sync'])->middleware(['permission:public-pulse.update', 'throttle:20,10'])->name('public-pulse.jobs.sync');
            Route::post('/admin/public-pulse/jobs/{publicPulseJob}/retry', [PublicPulseJobController::class, 'retry'])->middleware(['permission:public-pulse.update', 'throttle:10,10'])->name('public-pulse.jobs.retry');
            Route::get('/admin/public-pulse/legacy', [PublicPulseController::class, 'index'])->middleware('permission:public-pulse.view')->name('public-pulse.legacy');
            Route::get('/admin/public-pulse/x-sessions', [PublicPulseSourceAccountController::class, 'index'])->middleware('permission:public-pulse.view')->name('public-pulse.x-sessions.index');
            Route::post('/admin/public-pulse/x-sessions', [PublicPulseSourceAccountController::class, 'store'])->middleware(['permission:public-pulse.update', 'throttle:10,10'])->name('public-pulse.x-sessions.store');
            Route::put('/admin/public-pulse/x-sessions/{publicPulseSourceAccount}', [PublicPulseSourceAccountController::class, 'update'])->middleware(['permission:public-pulse.update', 'throttle:10,10'])->name('public-pulse.x-sessions.update');
            Route::patch('/admin/public-pulse/x-sessions/{publicPulseSourceAccount}/check', [PublicPulseSourceAccountController::class, 'check'])->middleware(['permission:public-pulse.update', 'throttle:20,10'])->name('public-pulse.x-sessions.check');
            Route::patch('/admin/public-pulse/x-sessions/{publicPulseSourceAccount}/replace', [PublicPulseSourceAccountController::class, 'replace'])->middleware('permission:public-pulse.update')->name('public-pulse.x-sessions.replace');
            Route::get('/admin/support-group-types', [SupportGroupTypeController::class, 'index'])->middleware('permission:support-groups.view')->name('support-group-types.index');
            Route::post('/admin/support-group-types', [SupportGroupTypeController::class, 'store'])->middleware('permission:support-groups.create')->name('support-group-types.store');
            Route::patch('/admin/support-group-types/{supportGroupType}', [SupportGroupTypeController::class, 'update'])->middleware('permission:support-groups.update')->name('support-group-types.update');
            Route::delete('/admin/support-group-types/{supportGroupType}', [SupportGroupTypeController::class, 'destroy'])->middleware('permission:support-groups.delete')->name('support-group-types.destroy');
            Route::get('/admin/kitty-types', [KittyTypeController::class, 'index'])->middleware('permission:tokens.view')->name('kitty-types.index');
            Route::post('/admin/kitty-types', [KittyTypeController::class, 'store'])->middleware('permission:tokens.create')->name('kitty-types.store');
            Route::patch('/admin/kitty-types/{kittyType}', [KittyTypeController::class, 'update'])->middleware('permission:tokens.update')->name('kitty-types.update');
            Route::delete('/admin/kitty-types/{kittyType}', [KittyTypeController::class, 'destroy'])->middleware('permission:tokens.delete')->name('kitty-types.destroy');
            Route::get('/admin/campaign-website-requests', [CampaignWebsiteRequestController::class, 'index'])->middleware('permission:aspirants.view')->name('campaign-website-requests.index');
            Route::patch('/admin/campaign-website-requests/{campaignWebsiteRequest}', [CampaignWebsiteRequestController::class, 'update'])->middleware('throttle:30,1')->name('campaign-website-requests.update');
            Route::get('/admin/campaign-website-samples', [CampaignWebsiteSampleController::class, 'index'])->middleware('permission:aspirants.view')->name('campaign-website-samples.index');
            Route::post('/admin/campaign-website-samples', [CampaignWebsiteSampleController::class, 'store'])->middleware('throttle:10,10')->name('campaign-website-samples.store');
            Route::delete('/admin/campaign-website-samples/{campaignWebsiteSample}', [CampaignWebsiteSampleController::class, 'destroy'])->middleware('throttle:30,1')->name('campaign-website-samples.destroy');
            Route::get('/admin/frontend-pages', [AdminFrontendPageController::class, 'index'])->middleware('permission:frontend-pages.view')->name('frontend-pages.index');
            Route::get('/admin/frontend-pages/{page}/edit', [AdminFrontendPageController::class, 'edit'])->middleware('permission:frontend-pages.update')->name('frontend-pages.edit');
            Route::put('/admin/frontend-pages/{page}', [AdminFrontendPageController::class, 'update'])->middleware('permission:frontend-pages.update')->name('frontend-pages.update');

            Route::get('/admin/hero-banners', [HeroBannerController::class, 'index'])->middleware('permission:frontend-pages.view')->name('hero-banners.index');
            Route::put('/admin/hero-banners', [HeroBannerController::class, 'update'])->middleware('permission:frontend-pages.update')->name('hero-banners.update');
            Route::post('/admin/hero-banners', [HeroBannerController::class, 'store'])->middleware(['permission:frontend-pages.update', 'throttle:30,1'])->name('hero-banners.store');
            Route::delete('/admin/hero-banners/{heroBanner}', [HeroBannerController::class, 'destroy'])->middleware('permission:frontend-pages.update')->name('hero-banners.destroy');
            Route::get('/admin/system-socials', [SystemSocialController::class, 'index'])->middleware('permission:frontend-pages.view')->name('system-socials.index');
            Route::put('/admin/system-socials', [SystemSocialController::class, 'update'])->middleware('permission:frontend-pages.update')->name('system-socials.update');
            Route::post('/admin/system-socials', [SystemSocialController::class, 'store'])->middleware('permission:frontend-pages.update')->name('system-socials.store');
            Route::delete('/admin/system-socials/{systemSocial}', [SystemSocialController::class, 'destroy'])->middleware('permission:frontend-pages.update')->name('system-socials.destroy');
            Route::get('/admin/seo-pages', [SeoPageController::class, 'index'])->middleware('permission:frontend-pages.view')->name('seo-pages.index');
            Route::get('/admin/seo-pages/{seoPage}/edit', [SeoPageController::class, 'edit'])->middleware('permission:frontend-pages.view')->name('seo-pages.edit');
            Route::put('/admin/seo-pages/{seoPage}', [SeoPageController::class, 'update'])->middleware('permission:frontend-pages.update')->name('seo-pages.update');

            Route::resource('payment-methods', PaymentMethodController::class)->names('payment-methods')->except(['show'])->middleware('permission:finance.view');
            Route::resource('donors', DonorController::class)->names('donors')->except(['show'])->middleware('permission:finance.view');

            Route::resource('/blocs', BlocController::class)->names('blocs')->except(['show'])->middleware('permission:data.view');
            // `show` is excluded: the admin controller has no show action.
            Route::resource('/admin/counties', CountyController::class)->names('counties')->except(['show'])->middleware('permission:data.view');
            Route::resource('/constituencies', ConstituencyController::class)->names('constituencies')->except(['show'])->middleware('permission:data.view');
            Route::resource('/wards', WardController::class)->names('wards')->except(['show'])->middleware('permission:data.view');
            Route::get('/locations', [LocationController::class, 'adminIndex'])->middleware('permission:voters.view')->name('locations.index');

            Route::post('/blocs/import', [BlocController::class, 'import'])->middleware('permission:data.import')->name('blocs.import');
            Route::post('/admin/counties/import', [CountyController::class, 'import'])->middleware('permission:data.import')->name('counties.import');
            Route::post('/constituencies/import', [ConstituencyController::class, 'import'])->middleware('permission:data.import')->name('constituencies.import');
            Route::post('/wards/import', [WardController::class, 'import'])->middleware('permission:data.import')->name('wards.import');
            Route::post('/stations/import', [DashboardController::class, 'importStations'])->middleware('permission:data.import')->name('stations.import');

            Route::get('/user-access', [UserAccessController::class, 'index'])->name('user-access.index');
            Route::post('/user-access/admins', [UserAccessController::class, 'store'])->name('user-access.admins.store');
            Route::patch('/user-access/users/{user}/role', [UserAccessController::class, 'updateRole'])->name('user-access.roles.update');
            Route::patch('/user-access/roles/{role}/permissions', [UserAccessController::class, 'updatePermissions'])->name('user-access.permissions.update');
            Route::post('/user-access/roles', [UserAccessController::class, 'storeRole'])->name('user-access.roles.store');
            Route::patch('/user-access/roles/{role}', [UserAccessController::class, 'updateRoleSettings'])->name('user-access.roles.settings.update');
            Route::delete('/user-access/roles/{role}', [UserAccessController::class, 'destroyRole'])->name('user-access.roles.destroy');
            Route::resource('users', UserController::class)->except(['show'])->middleware('permission:voters.view');
            Route::resource('groups', GroupController::class)->only(['create', 'store', 'show'])->middleware('permission:messages.create');
            Route::post('/groups/{group}/messages', [GroupController::class, 'sendMessage'])->middleware('permission:messages.create')->name('groups.messages.store');

            Route::get('/messages/create', [MessageController::class, 'createMessageForm'])->middleware('permission:messages.create')->name('messages.create');
            Route::post('/messages', [MessageController::class, 'storeMessageFromWeb'])->middleware('permission:messages.create')->name('messages.store');
            Route::get('/messages', [MessageController::class, 'index'])->middleware('permission:messages.view')->name('messages.index');
        });

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
        Route::post('/impersonation/stop', [AspirantImpersonationController::class, 'stop'])->name('impersonation.stop');
    });
});
require __DIR__.'/auth.php';
