<?php

namespace App\Services\Web;

use App\Contracts\Repositories\Web\CandidateRelationshipRepositoryInterface;
use App\Models\CampaignTool;
use App\Models\CampaignWebsiteRequest;
use App\Models\Candidate;
use App\Models\User;
use App\Services\Admin\CandidateService;

/**
 * An aspirant's campaign website: shown on the profile, set by the people who
 * manage the aspirant, or filled in when the team delivers a site it built.
 */
class CandidateWebsiteService
{
    public function __construct(
        private CandidateRelationshipRepositoryInterface $relationships,
        private CandidateService $candidates,
    ) {}

    /** The aspirant's owner, or a team member with dashboard access. */
    public function canManage(?User $user, Candidate $candidate): bool
    {
        if (! $user) {
            return false;
        }

        return (int) $candidate->user_id === (int) $user->id
            || $this->relationships->findAccessibleCandidate($user, $candidate->id) !== null;
    }

    public function update(Candidate $candidate, ?string $url): void
    {
        $this->candidates->updateCandidate($candidate, ['website_url' => filled($url) ? trim($url) : null]);
    }

    /** A delivered website request puts its live link on the aspirant's profile. */
    public function publishBuiltSite(CampaignWebsiteRequest $request): bool
    {
        if (blank($request->live_url) || ! $request->candidate) {
            return false;
        }

        $this->update($request->candidate, $request->live_url);

        return true;
    }

    /** The web design service page, offered on profiles without a website. */
    public function webDesignService(): ?CampaignTool
    {
        return CampaignTool::published()->where('is_showcase', true)->ordered()->first();
    }

    /**
     * The profile's website in the shape the website viewer takes.
     *
     * @return array{id: int, title: string, url: string, host: string, image: null}|null
     */
    public function viewerSite(Candidate $candidate): ?array
    {
        if (blank($candidate->website_url)) {
            return null;
        }

        $host = preg_replace('/^www\./i', '', (string) parse_url($candidate->website_url, PHP_URL_HOST)) ?: $candidate->website_url;

        return [
            'id' => $candidate->id,
            'title' => $candidate->name.' – campaign website',
            'url' => $candidate->website_url,
            'host' => $host,
            'image' => null,
        ];
    }
}
