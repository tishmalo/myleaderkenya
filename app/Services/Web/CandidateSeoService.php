<?php

namespace App\Services\Web;

use App\Models\Candidate;
use App\Services\SeoService;
use App\Support\AspirantUrl;
use Illuminate\Support\Str;

/**
 * Metadata for the public aspirant directory and profile pages.
 */
class CandidateSeoService
{
    private const FALLBACK_IMAGE = 'images/myleader.png';

    public function __construct(
        private SeoService $seo
    ) {}

    /**
     * The page title and description come from the aspirant page sections, so
     * each position and location gets its own title. Only the canonical is set
     * here, to the readable listing URL, so a filtered page is indexed as
     * itself instead of as a copy of /aspirants.
     */
    public function applyForIndex(array $filters = []): void
    {
        $canonical = AspirantUrl::for($filters);

        if (request()->integer('page') > 1) {
            $canonical .= (str_contains($canonical, '?') ? '&' : '?').'page='.request()->integer('page');
        }

        $this->seo->setCanonical($canonical);
    }

    /**
     * A profile is found by the aspirant's name plus what they are running
     * for, e.g. "Edwin Sifuna presidential candidate 2027 general elections".
     * The browser title, the description, the keywords and the structured
     * data all carry those words; the title is set as managed so the layout
     * does not replace it with the bare name in the page heading.
     */
    public function applyForShow(Candidate $candidate): void
    {
        $profile = $this->profileWording($candidate);
        $url = route('aspirants.show', $candidate);
        $image = $candidate->profile_picture_url ?? $candidate->cover_photo_url ?? asset(self::FALLBACK_IMAGE);
        $title = $profile['title'].' | My Leader Kenya';
        $party = $candidate->politicalParty?->name;

        $description = "{$candidate->name}"
            .(filled($candidate->nick_name) ? " ({$candidate->nick_name})" : '')
            ." is a {$profile['role']} candidate".($profile['area'] ? " for {$profile['area']}" : '')
            ." in the Kenya 2027 General Elections".($party ? ", {$party}" : '')
            .". See {$candidate->name}'s profile, manifesto, news, events, polls and campaign updates on My Leader Kenya.";

        $this->seo
            ->setManagedTitle($title)
            ->setDescription($description)
            ->setKeywords($this->keywords($candidate, $profile))
            ->setCanonical($url)
            ->setOg([
                'title' => $title,
                'description' => $description,
                'type' => 'profile',
                'image' => $image,
            ]);

        $sameAs = collect(['facebook_url', 'x_url', 'instagram_url', 'tiktok_url', 'youtube_url', 'linkedin_url', 'palscity_url', 'website_url'])
            ->map(fn (string $field) => $candidate->{$field})
            ->filter(fn ($link) => is_string($link) && preg_match('#^https?://#i', $link))
            ->values()
            ->all();

        $person = array_filter([
            '@type' => 'Person',
            '@id' => $url.'#person',
            'name' => $candidate->name,
            'alternateName' => filled($candidate->nick_name) ? $candidate->nick_name : null,
            'jobTitle' => $profile['role'].' Candidate, Kenya 2027 General Elections',
            'url' => $url,
            'image' => $image,
            'description' => $description,
            'nationality' => ['@type' => 'Country', 'name' => 'Kenya'],
            'sameAs' => $sameAs ?: null,
            'affiliation' => $party ? ['@type' => 'Organization', 'name' => $party] : null,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $profile['area'] ?? 'Kenya',
                'addressCountry' => 'KE',
            ],
        ]);

        $this->seo->addSchema([
            '@context' => 'https://schema.org',
            '@type' => 'ProfilePage',
            'name' => $profile['title'],
            'url' => $url,
            'dateModified' => $candidate->updated_at?->toIso8601String(),
            'mainEntity' => $person,
        ]);

        $crumbs = [['Home', route('landing')], ['Aspirants', route('aspirants.public')]];
        if ($candidate->position) {
            $crumbs[] = [Str::plural($candidate->position->name).' 2027', AspirantUrl::for(['position' => $candidate->position->name])];
        }
        $crumbs[] = [$candidate->name, $url];

        $this->seo->addSchema([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => collect($crumbs)->values()->map(fn (array $crumb, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => $crumb[0],
                'item' => $crumb[1],
            ])->all(),
        ]);
    }

    /**
     * The words a profile is searched by.
     *
     * @return array{role: string, area: ?string, title: string, tagline: string}
     */
    public function profileWording(Candidate $candidate): array
    {
        $role = $candidate->isPresidential() ? 'Presidential' : ($candidate->position?->name ?: 'Aspirant');
        $area = $candidate->isPresidential() ? null : $this->areaLabel($candidate);

        $title = "{$candidate->name} {$role} Candidate"
            .($area ? ", {$area} –" : '')
            .' 2027 General Elections';

        return [
            'role' => $role,
            'area' => $area,
            'title' => $title,
            'tagline' => "{$role} candidate".($area ? " for {$area}" : '').' · Kenya 2027 General Elections',
        ];
    }

    /** "Nairobi County", "Dagoretti North Constituency" or "Kilimani Ward". */
    private function areaLabel(Candidate $candidate): ?string
    {
        $area = trim((string) $candidate->display_area);
        if ($area === '') {
            return null;
        }

        $suffix = match (true) {
            filled($candidate->ward) && strcasecmp($area, (string) $candidate->ward) === 0 => 'Ward',
            filled($candidate->constituency) && strcasecmp($area, (string) $candidate->constituency) === 0 => 'Constituency',
            filled($candidate->county) && strcasecmp($area, (string) $candidate->county) === 0 => 'County',
            default => null,
        };

        return $suffix && ! preg_match('/\b'.$suffix.'$/i', $area) ? "{$area} {$suffix}" : $area;
    }

    private function keywords(Candidate $candidate, array $profile): array
    {
        $name = $candidate->name;
        $role = Str::lower($profile['role']);
        $position = $candidate->position?->name;

        return [
            $name,
            "{$name} 2027",
            "{$name} {$role} candidate",
            "{$name} {$role} candidate 2027 general elections",
            "{$name} 2027 general elections",
            $position ? "{$name} {$position}" : null,
            filled($candidate->nick_name) ? $candidate->nick_name : null,
            $candidate->politicalParty?->name ? "{$name} {$candidate->politicalParty->name}" : null,
            $profile['area'] ? "{$profile['area']} {$role} candidates 2027" : "Kenya {$role} candidates 2027",
            'Kenya 2027 general elections aspirants',
        ];
    }
}
