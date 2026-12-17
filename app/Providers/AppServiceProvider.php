<?php

namespace App\Providers;

use App\Contracts\Repositories\Admin\BlocRepositoryInterface;
use App\Contracts\Repositories\Admin\VideoRepositoryInterface;
use App\Contracts\Repositories\Web\AspirantFundingRepositoryInterface;
use App\Contracts\Repositories\Web\CampaignFundsRepositoryInterface;
use App\Contracts\Repositories\Admin\ContactMessageRepositoryInterface;
use App\Repositories\Admin\ContactMessageRepository;
use App\Contracts\Repositories\Admin\CampaignPriorityCategoryRepositoryInterface;
use App\Contracts\Repositories\Admin\CampaignToolPortfolioRepositoryInterface;
use App\Contracts\Repositories\Admin\HeroBannerRepositoryInterface;
use App\Contracts\Repositories\Admin\CampaignToolRepositoryInterface;
use App\Contracts\Repositories\Admin\CampaignToolRequestRepositoryInterface as AdminCampaignToolRequestRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateSmsBalanceRequestRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateSmsSettingRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateTokenPackageRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateTransferRunRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateDuplicateRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateDuplicateScanRepositoryInterface;
use App\Contracts\Repositories\Admin\SystemSocialRepositoryInterface;
use App\Repositories\Admin\CandidateDuplicateRepository;
use App\Repositories\Admin\CandidateDuplicateScanRepository;
use App\Repositories\Admin\SystemSocialRepository;
use App\Contracts\Repositories\Admin\CandidateTokenPurchaseRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateTokenRateRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateTokenTransactionRepositoryInterface;
use App\Contracts\Repositories\Admin\CoalitionRepositoryInterface;
use App\Contracts\Repositories\Admin\ConstituencyRepositoryInterface;
use App\Contracts\Repositories\Admin\CountyRepositoryInterface;
use App\Contracts\Repositories\Admin\DashboardRepositoryInterface;
use App\Contracts\Repositories\Admin\DonorRepositoryInterface;
use App\Contracts\Repositories\Admin\EventRepositoryInterface;
use App\Contracts\Repositories\Admin\KittyTypeRepositoryInterface;
use App\Contracts\Repositories\Admin\LiveStatFigureRepositoryInterface;
use App\Contracts\Repositories\Admin\NewsArticleRepositoryInterface;
use App\Contracts\Repositories\Admin\PaymentMethodRepositoryInterface;
use App\Contracts\Repositories\Admin\PermissionRepositoryInterface;
use App\Contracts\Repositories\Admin\PoliticalPartyRepositoryInterface;
use App\Contracts\Repositories\Admin\PollRepositoryInterface;
use App\Contracts\Repositories\Admin\PositionRepositoryInterface;
use App\Contracts\Repositories\Admin\RoleRepositoryInterface;
use App\Contracts\Repositories\Admin\SeoPageRepositoryInterface;
use App\Contracts\Repositories\Admin\SettingRepositoryInterface;
use App\Contracts\Repositories\Admin\SmtpRepositoryInterface;
use App\Contracts\Repositories\Admin\SupportGroupTypeRepositoryInterface;
use App\Contracts\Repositories\Admin\WardRepositoryInterface;
use App\Contracts\Repositories\Api\GroupMemberRepositoryInterface;
use App\Contracts\Repositories\Api\GroupMessageRepositoryInterface;
use App\Contracts\Repositories\Api\GroupRepositoryInterface;
use App\Contracts\Repositories\Api\LocationRepositoryInterface;
use App\Contracts\Repositories\Api\MessageReactionRepositoryInterface;
use App\Contracts\Repositories\Api\MessageRepositoryInterface;
use App\Contracts\Repositories\Api\PollingStationRepositoryInterface;
use App\Contracts\Repositories\Api\StatsRepositoryInterface;
use App\Contracts\Repositories\Api\TagRepositoryInterface;
use App\Contracts\Repositories\Api\UserRepositoryInterface;
use App\Contracts\Repositories\Audit\AuditRepositoryInterface;
use App\Contracts\Repositories\Kenya\CountyRepositoryInterface as KenyaCountyRepositoryInterface;
use App\Contracts\Repositories\Web\AspirantEventRepositoryInterface;
use App\Contracts\Repositories\Web\AspirantPollRepositoryInterface;
use App\Contracts\Repositories\Web\CandidateCallCenterRepositoryInterface;
use App\Contracts\Repositories\Web\CandidateSupportContactRepositoryInterface;
use App\Contracts\Repositories\Web\CampaignWebsiteRepositoryInterface;
use App\Contracts\Repositories\Web\AspirantSupportRepositoryInterface;
use App\Contracts\Repositories\Web\CampaignToolCommerceRepositoryInterface;
use App\Contracts\Repositories\Web\CampaignToolRequestRepositoryInterface;
use App\Contracts\Repositories\Web\CandidateBulkSmsContactRepositoryInterface;
use App\Contracts\Repositories\Web\CandidateClaimRequestRepositoryInterface;
use App\Contracts\Repositories\Web\CandidateRelationshipRepositoryInterface;
use App\Contracts\Repositories\Web\CandidateSmsMessageRepositoryInterface;
use App\Contracts\Repositories\Web\CandidateTokenWalletRepositoryInterface;
use App\Contracts\Repositories\Web\LandingRepositoryInterface;
use App\Contracts\Repositories\Web\MentionClassificationCacheRepositoryInterface;
use App\Contracts\Repositories\Web\PoliticalPartyManagementRepositoryInterface;
use App\Contracts\Repositories\Web\PoliticalPartyTokenRepositoryInterface;
use App\Contracts\Repositories\Web\PollRepositoryInterface as WebPollRepositoryInterface;
use App\Contracts\Repositories\Web\PublicApprovalRepositoryInterface;
use App\Contracts\Repositories\Web\PublicEventRepositoryInterface;
use App\Contracts\Repositories\Web\PublicPulseHomepageRepositoryInterface;
use App\Contracts\Repositories\Web\PublicPulseJobRepositoryInterface;
use App\Contracts\Repositories\Web\PublicPulseMentionRepositoryInterface;
use App\Contracts\Repositories\Web\PublicPulseSourceAccountRepositoryInterface;
use App\Contracts\Repositories\Web\ResourceLinkRepositoryInterface;
use App\Contracts\Repositories\Web\StoredPublicApprovalRepositoryInterface;
use App\Contracts\Repositories\Web\UserNewsArticleRepositoryInterface;
use App\Contracts\Repositories\Web\UserProfileRepositoryInterface;
use App\Contracts\Repositories\Web\UserTokenRepositoryInterface;
use App\Contracts\Services\MentionLanguageDetectorInterface;
use App\Contracts\Services\MentionToneClassifierInterface;
use App\Contracts\Services\PublicPulseEngineClientInterface;
use App\Models\Candidate;
use App\Models\NewsArticle;
use App\Models\Role;
use App\Observers\CandidateObserver;
use App\Observers\NewsArticleObserver;
use App\Policies\UserAccessPolicy;
use App\Repositories\Admin\BlocRepository;
use App\Repositories\Admin\VideoRepository;
use App\Repositories\Web\AspirantFundingRepository;
use App\Repositories\Web\CampaignFundsRepository;
use App\Repositories\Admin\CampaignPriorityCategoryRepository;
use App\Repositories\Admin\CampaignToolPortfolioRepository;
use App\Repositories\Admin\HeroBannerRepository;
use App\Repositories\Admin\CampaignToolRepository;
use App\Repositories\Admin\CampaignToolRequestRepository as AdminCampaignToolRequestRepository;
use App\Repositories\Admin\CandidateRepository;
use App\Repositories\Admin\CandidateSmsBalanceRequestRepository;
use App\Repositories\Admin\CandidateTransferRunRepository;
use App\Repositories\Admin\CandidateSmsSettingRepository;
use App\Repositories\Admin\CandidateTokenPackageRepository;
use App\Repositories\Admin\CandidateTokenPurchaseRepository;
use App\Repositories\Admin\CandidateTokenRateRepository;
use App\Repositories\Admin\CandidateTokenTransactionRepository;
use App\Repositories\Admin\CoalitionRepository;
use App\Repositories\Admin\ConstituencyRepository;
use App\Repositories\Admin\CountyRepository;
use App\Repositories\Admin\DashboardRepository;
use App\Repositories\Admin\DonorRepository;
use App\Repositories\Admin\EventRepository;
use App\Repositories\Admin\KittyTypeRepository;
use App\Repositories\Admin\LiveStatFigureRepository;
use App\Repositories\Admin\NewsArticleRepository;
use App\Repositories\Admin\PaymentMethodRepository;
use App\Repositories\Admin\PermissionRepository;
use App\Repositories\Admin\PoliticalPartyRepository;
use App\Repositories\Admin\PollRepository;
use App\Repositories\Admin\PositionRepository;
use App\Repositories\Admin\RoleRepository;
use App\Repositories\Admin\SeoPageRepository;
use App\Repositories\Admin\SettingRepository;
use App\Repositories\Admin\SmtpRepository;
use App\Repositories\Admin\SupportGroupTypeRepository;
use App\Repositories\Admin\WardRepository;
use App\Repositories\Api\GroupMemberRepository;
use App\Repositories\Api\GroupMessageRepository;
use App\Repositories\Api\GroupRepository;
use App\Repositories\Api\LocationRepository;
use App\Repositories\Api\MessageReactionRepository;
use App\Repositories\Api\MessageRepository;
use App\Repositories\Api\PollingStationRepository;
use App\Repositories\Api\StatsRepository;
use App\Repositories\Api\TagRepository;
use App\Repositories\Api\UserRepository;
use App\Repositories\Audit\AuditRepository;
use App\Repositories\Kenya\KenyaDataRepository;
use App\Repositories\Web\AspirantEventRepository;
use App\Repositories\Web\AspirantPollRepository;
use App\Repositories\Web\CandidateCallCenterRepository;
use App\Repositories\Web\CandidateSupportContactRepository;
use App\Repositories\Web\CampaignWebsiteRepository;
use App\Repositories\Web\AspirantSupportRepository;
use App\Repositories\Web\CampaignToolCommerceRepository;
use App\Repositories\Web\CampaignToolRequestRepository;
use App\Repositories\Web\CandidateBulkSmsContactRepository;
use App\Repositories\Web\CandidateClaimRequestRepository;
use App\Repositories\Web\CandidateRelationshipRepository;
use App\Repositories\Web\CandidateSmsMessageRepository;
use App\Repositories\Web\CandidateTokenWalletRepository;
use App\Repositories\Web\LandingRepository;
use App\Repositories\Web\MentionClassificationCacheRepository;
use App\Repositories\Web\PoliticalPartyManagementRepository;
use App\Repositories\Web\PoliticalPartyTokenRepository;
use App\Repositories\Web\PollRepository as WebPollRepository;
use App\Repositories\Web\PublicApprovalRepository;
use App\Repositories\Web\PublicEventRepository;
use App\Repositories\Web\PublicPulseHomepageRepository;
use App\Repositories\Web\PublicPulseJobRepository;
use App\Repositories\Web\PublicPulseMentionRepository;
use App\Repositories\Web\PublicPulseSourceAccountRepository;
use App\Repositories\Web\ResourceLinkRepository;
use App\Repositories\Web\StoredPublicApprovalRepository;
use App\Repositories\Web\UserNewsArticleRepository;
use App\Repositories\Web\UserProfileRepository;
use App\Repositories\Web\UserTokenRepository;
use App\Services\Audit\AuditService;
use App\Services\PublicPulse\DeepSeekMentionToneClassifierService;
use App\Services\PublicPulse\LocalMentionLanguageDetector;
use App\Services\PublicPulse\PublicPulseEngineClient;
use App\Services\SeoService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // SEO Service (singleton so the same instance is used across the request)
        $this->app->singleton(SeoService::class);

        // Register Admin Repositories
        $this->app->bind(AuditRepositoryInterface::class, AuditRepository::class);
        $this->app->bind(BlocRepositoryInterface::class, BlocRepository::class);
        $this->app->bind(VideoRepositoryInterface::class, VideoRepository::class);
        $this->app->bind(AspirantFundingRepositoryInterface::class, AspirantFundingRepository::class);
        $this->app->bind(CampaignFundsRepositoryInterface::class, CampaignFundsRepository::class);
        $this->app->bind(ContactMessageRepositoryInterface::class, ContactMessageRepository::class);
        $this->app->bind(CandidateRepositoryInterface::class, CandidateRepository::class);
        $this->app->bind(CandidateTransferRunRepositoryInterface::class, CandidateTransferRunRepository::class);
        $this->app->bind(CandidateDuplicateRepositoryInterface::class, CandidateDuplicateRepository::class);
        $this->app->bind(CandidateDuplicateScanRepositoryInterface::class, CandidateDuplicateScanRepository::class);
        $this->app->bind(SystemSocialRepositoryInterface::class, SystemSocialRepository::class);
        $this->app->bind(CandidateSmsBalanceRequestRepositoryInterface::class, CandidateSmsBalanceRequestRepository::class);
        $this->app->bind(CandidateTokenPackageRepositoryInterface::class, CandidateTokenPackageRepository::class);
        $this->app->bind(CandidateTokenPurchaseRepositoryInterface::class, CandidateTokenPurchaseRepository::class);
        $this->app->bind(CandidateTokenRateRepositoryInterface::class, CandidateTokenRateRepository::class);
        $this->app->bind(CandidateTokenTransactionRepositoryInterface::class, CandidateTokenTransactionRepository::class);
        $this->app->bind(CandidateSmsSettingRepositoryInterface::class, CandidateSmsSettingRepository::class);
        $this->app->bind(CampaignToolRepositoryInterface::class, CampaignToolRepository::class);
        $this->app->bind(CampaignToolPortfolioRepositoryInterface::class, CampaignToolPortfolioRepository::class);
        $this->app->bind(HeroBannerRepositoryInterface::class, HeroBannerRepository::class);
        $this->app->bind(CampaignPriorityCategoryRepositoryInterface::class, CampaignPriorityCategoryRepository::class);
        $this->app->bind(CoalitionRepositoryInterface::class, CoalitionRepository::class);
        $this->app->bind(PoliticalPartyRepositoryInterface::class, PoliticalPartyRepository::class);
        $this->app->bind(DonorRepositoryInterface::class, DonorRepository::class);
        $this->app->bind(EventRepositoryInterface::class, EventRepository::class);
        $this->app->bind(LiveStatFigureRepositoryInterface::class, LiveStatFigureRepository::class);
        $this->app->bind(KittyTypeRepositoryInterface::class, KittyTypeRepository::class);
        $this->app->bind(NewsArticleRepositoryInterface::class, NewsArticleRepository::class);
        $this->app->bind(PollRepositoryInterface::class, PollRepository::class);
        $this->app->bind(PaymentMethodRepositoryInterface::class, PaymentMethodRepository::class);
        $this->app->bind(PositionRepositoryInterface::class, PositionRepository::class);
        $this->app->bind(RoleRepositoryInterface::class, RoleRepository::class);
        $this->app->bind(PermissionRepositoryInterface::class, PermissionRepository::class);
        $this->app->bind(SmtpRepositoryInterface::class, SmtpRepository::class);
        $this->app->bind(SupportGroupTypeRepositoryInterface::class, SupportGroupTypeRepository::class);
        $this->app->bind(WardRepositoryInterface::class, WardRepository::class);
        $this->app->bind(CountyRepositoryInterface::class, CountyRepository::class);
        $this->app->bind(ConstituencyRepositoryInterface::class, ConstituencyRepository::class);

        $this->app->bind(\App\Contracts\Repositories\Admin\UserRepositoryInterface::class, \App\Repositories\Admin\UserRepository::class);
        $this->app->bind(DashboardRepositoryInterface::class, DashboardRepository::class);
        $this->app->bind(\App\Contracts\Repositories\Admin\GroupRepositoryInterface::class, \App\Repositories\Admin\GroupRepository::class);
        $this->app->bind(\App\Contracts\Repositories\Admin\LocationRepositoryInterface::class, \App\Repositories\Admin\LocationRepository::class);
        $this->app->bind(\App\Contracts\Repositories\Admin\TagRepositoryInterface::class, \App\Repositories\Admin\TagRepository::class);
        $this->app->bind(SeoPageRepositoryInterface::class, SeoPageRepository::class);
        $this->app->bind(SettingRepositoryInterface::class, SettingRepository::class);
        $this->app->bind(PaymentMethodRepositoryInterface::class, PaymentMethodRepository::class);

        // Register Api Repositories
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
        $this->app->bind(MessageRepositoryInterface::class, MessageRepository::class);
        $this->app->bind(PollingStationRepositoryInterface::class, PollingStationRepository::class);
        $this->app->bind(StatsRepositoryInterface::class, StatsRepository::class);
        $this->app->bind(GroupRepositoryInterface::class, GroupRepository::class);
        $this->app->bind(GroupMemberRepositoryInterface::class, GroupMemberRepository::class);
        $this->app->bind(GroupMessageRepositoryInterface::class, GroupMessageRepository::class);
        $this->app->bind(MessageReactionRepositoryInterface::class, MessageReactionRepository::class);
        $this->app->bind(TagRepositoryInterface::class, TagRepository::class);
        $this->app->bind(LocationRepositoryInterface::class, LocationRepository::class);

        // Register Kenya Data Repository
        $this->app->bind(KenyaCountyRepositoryInterface::class, KenyaDataRepository::class);

        // Register Web Repositories
        $this->app->bind(LandingRepositoryInterface::class, LandingRepository::class);
        $this->app->bind(WebPollRepositoryInterface::class, WebPollRepository::class);
        $this->app->bind(PublicApprovalRepositoryInterface::class, PublicApprovalRepository::class);
        $this->app->bind(PublicEventRepositoryInterface::class, PublicEventRepository::class);
        $this->app->bind(StoredPublicApprovalRepositoryInterface::class, StoredPublicApprovalRepository::class);
        $this->app->bind(PublicPulseMentionRepositoryInterface::class, PublicPulseMentionRepository::class);
        $this->app->bind(PublicPulseHomepageRepositoryInterface::class, PublicPulseHomepageRepository::class);
        $this->app->bind(PublicPulseJobRepositoryInterface::class, PublicPulseJobRepository::class);
        $this->app->bind(PublicPulseEngineClientInterface::class, PublicPulseEngineClient::class);
        $this->app->bind(PublicPulseSourceAccountRepositoryInterface::class, PublicPulseSourceAccountRepository::class);
        $this->app->bind(UserNewsArticleRepositoryInterface::class, UserNewsArticleRepository::class);
        $this->app->bind(AspirantEventRepositoryInterface::class, AspirantEventRepository::class);
        $this->app->bind(AspirantPollRepositoryInterface::class, AspirantPollRepository::class);
        $this->app->bind(CandidateCallCenterRepositoryInterface::class, CandidateCallCenterRepository::class);
        $this->app->bind(CandidateSupportContactRepositoryInterface::class, CandidateSupportContactRepository::class);
        $this->app->bind(CampaignWebsiteRepositoryInterface::class, CampaignWebsiteRepository::class);
        $this->app->bind(ResourceLinkRepositoryInterface::class, ResourceLinkRepository::class);
        $this->app->bind(UserProfileRepositoryInterface::class, UserProfileRepository::class);
        $this->app->bind(MentionClassificationCacheRepositoryInterface::class, MentionClassificationCacheRepository::class);
        $this->app->bind(CandidateSmsMessageRepositoryInterface::class, CandidateSmsMessageRepository::class);
        $this->app->bind(CandidateBulkSmsContactRepositoryInterface::class, CandidateBulkSmsContactRepository::class);
        $this->app->bind(CandidateClaimRequestRepositoryInterface::class, CandidateClaimRequestRepository::class);
        $this->app->bind(CandidateRelationshipRepositoryInterface::class, CandidateRelationshipRepository::class);
        $this->app->bind(CandidateTokenWalletRepositoryInterface::class, CandidateTokenWalletRepository::class);
        $this->app->bind(AdminCampaignToolRequestRepositoryInterface::class, AdminCampaignToolRequestRepository::class);
        $this->app->bind(CampaignToolRequestRepositoryInterface::class, CampaignToolRequestRepository::class);
        $this->app->bind(CampaignToolCommerceRepositoryInterface::class, CampaignToolCommerceRepository::class);
        $this->app->bind(UserTokenRepositoryInterface::class, UserTokenRepository::class);
        $this->app->bind(AspirantSupportRepositoryInterface::class, AspirantSupportRepository::class);
        $this->app->bind(PoliticalPartyManagementRepositoryInterface::class, PoliticalPartyManagementRepository::class);
        $this->app->bind(PoliticalPartyTokenRepositoryInterface::class, PoliticalPartyTokenRepository::class);

        // Public Pulse classification services
        $this->app->bind(MentionLanguageDetectorInterface::class, LocalMentionLanguageDetector::class);
        $this->app->bind(MentionToneClassifierInterface::class, DeepSeekMentionToneClassifierService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Role::class, UserAccessPolicy::class);
        Candidate::observe(CandidateObserver::class);
        NewsArticle::observe(NewsArticleObserver::class);
        Event::listen(Login::class, fn (Login $event) => app(AuditService::class)->recordAfterResponse('auth.login', 'User signed in.', ['actor' => $event->user, 'module' => 'authentication']));
        Event::listen(Logout::class, fn (Logout $event) => app(AuditService::class)->recordAfterResponse('auth.logout', 'User signed out.', ['actor' => $event->user, 'module' => 'authentication']));
        Event::listen(Failed::class, fn (Failed $event) => app(AuditService::class)->recordAfterResponse('auth.login_failed', 'Sign-in attempt failed.', ['actor' => $event->user, 'module' => 'authentication', 'status' => 'failure', 'metadata' => ['email' => $event->credentials['email'] ?? null]]));

        $this->listenForDatabaseQueries();

        // Configure rate limiters for API routes
        $this->configureRateLimiting();

        // Share SEO service with all views
        view()->composer('*', function ($view) {
            $view->with('seo', app(SeoService::class));
        });
    }

    /**
     * Log database query timings when DB_QUERY_LISTEN is enabled.
     */
    private function listenForDatabaseQueries(): void
    {
        if (! filter_var(env('DB_QUERY_LISTEN', false), FILTER_VALIDATE_BOOL)) {
            return;
        }

        $slowMs = (float) env('DB_QUERY_SLOW_MS', 0);

        DB::listen(function (QueryExecuted $query) use ($slowMs): void {
            if ($slowMs > 0 && $query->time < $slowMs) {
                return;
            }

            Log::info('Database query executed.', [
                'time_ms' => round($query->time, 2),
                'connection' => $query->connectionName,
                'sql' => $query->sql,
                'method' => request()?->method(),
                'url' => request()?->fullUrl(),
            ]);
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        // Strict rate limit for authentication endpoints (prevent brute force)
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // General API rate limiting (per user or IP)
        RateLimiter::for('api', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(120)->by($request->user()->id)
                : Limit::perMinute(60)->by($request->ip());
        });

        // Web rate limiting for public routes
        RateLimiter::for('web', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('public-data', function (Request $request) {
            $key = $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            return [
                Limit::perMinute(20)->by($key),
                Limit::perDay(500)->by($key),
            ];
        });
        // Stricter limit for data-intensive operations
        RateLimiter::for('api-heavy', function (Request $request) {
            return $request->user()
                ? Limit::perMinute(30)->by($request->user()->id)
                : Limit::perMinute(10)->by($request->ip());
        });

        // Campaign tool feature requests: strict for anonymous, generous for logged-in aspirants
        RateLimiter::for('campaignToolRequests', function (Request $request) {
            if ($request->user()) {
                return Limit::perHour(10)->by($request->user()->getAuthIdentifier());
            }

            return [
                Limit::perHour(3)->by($request->ip()),
                Limit::perDay(12)->by($request->ip()),
            ];
        });
    }
}