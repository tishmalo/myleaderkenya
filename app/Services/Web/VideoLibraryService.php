<?php

namespace App\Services\Web;

use App\Contracts\Repositories\Admin\VideoRepositoryInterface;
use App\Models\Candidate;
use App\Models\PoliticalParty;
use App\Models\Video;
use App\Services\SeoService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * The public video library: a timeline of published videos that can be
 * narrowed to one aspirant, one party, or a year or month.
 */
class VideoLibraryService
{
    public function __construct(
        private VideoRepositoryInterface $videos,
        private SeoService $seo,
    ) {}

    /**
     * @param  array{candidate?: ?Candidate, party?: ?PoliticalParty, year?: ?int, month?: ?int, search?: ?string}  $scope
     */
    public function listing(array $scope): array
    {
        $candidate = $scope['candidate'] ?? null;
        $party = $scope['party'] ?? null;
        $year = $scope['year'] ?? null;
        $month = $scope['month'] ?? null;

        $videos = $this->videos->publishedTimeline([
            'candidate_id' => $candidate?->id,
            'political_party_id' => $party?->id,
            'year' => $year,
            'month' => $month,
            'search' => $scope['search'] ?? null,
        ], (int) config('videos.per_page', 24));

        $heading = $this->heading($candidate, $party, $year, $month);
        $this->applyListingSeo($heading, $candidate, $party, $year, $month);

        return [
            'videos' => $videos,
            // The timeline: the page's videos under a heading per month.
            'months' => $months = $videos->getCollection()->groupBy(fn (Video $video) => $video->recorded_on->format('Y-m')),
            // Within each month, videos that share a day, a tagged aspirant or
            // a party hang off one connecting line.
            'threads' => $months->map(fn (Collection $monthVideos) => $this->threads($monthVideos)),
            'archive' => $this->videos->publishedArchive(),
            'heading' => $heading,
            'scope' => compact('candidate', 'party', 'year', 'month') + ['search' => $scope['search'] ?? null],
            'aspirantOptions' => $this->taggedAspirants(),
            'partyOptions' => $this->taggedParties(),
        ];
    }

    /**
     * Groups videos into threads: two videos belong together when they were
     * recorded the same day, tag the same aspirant or tag the same party
     * (and so on transitively). Threads keep the timeline's order, and each
     * says what its videos have in common.
     *
     * @return Collection<int, array{videos: Collection<int, Video>, day: ?Carbon, aspirants: Collection, parties: Collection}>
     */
    public function threads(Collection $videos): Collection
    {
        $videos = $videos->values();
        $parent = range(0, max(0, $videos->count() - 1));
        $find = function (int $i) use (&$parent, &$find): int {
            return $parent[$i] === $i ? $i : ($parent[$i] = $find($parent[$i]));
        };

        $firstByKey = [];
        foreach ($videos as $i => $video) {
            $keys = ['day:'.$video->recorded_on->toDateString()];
            foreach ($video->candidates as $candidate) {
                $keys[] = 'aspirant:'.$candidate->id;
            }
            foreach ($video->politicalParties as $party) {
                $keys[] = 'party:'.$party->id;
            }
            foreach ($keys as $key) {
                if (isset($firstByKey[$key])) {
                    $parent[$find($i)] = $find($firstByKey[$key]);
                } else {
                    $firstByKey[$key] = $i;
                }
            }
        }

        return $videos
            ->groupBy(fn (Video $video, int $i) => $find($i), true)
            ->sortBy(fn (Collection $group) => $group->keys()->min())
            ->values()
            ->map(function (Collection $group): array {
                $group = $group->values();
                $days = $group->map(fn (Video $video) => $video->recorded_on->toDateString())->unique();
                $shared = fn (string $relation) => $group->count() > 1
                    ? $group->map(fn (Video $video) => $video->{$relation}->keyBy('id'))
                        ->reduce(fn (?Collection $carry, Collection $items) => $carry === null ? $items : $carry->intersectByKeys($items))
                        ->values()
                    : collect();

                return [
                    'videos' => $group,
                    'day' => $days->count() === 1 ? $group->first()->recorded_on : null,
                    'aspirants' => $shared('candidates'),
                    'parties' => $shared('politicalParties'),
                ];
            });
    }

    public function show(Video $video): array
    {
        $video->loadMissing([
            'candidates:id,name,slug,profile_picture,position_id,political_party_id',
            'candidates.position:id,name',
            'politicalParties:id,name,slug,abbreviation,logo',
        ]);

        $this->applyVideoSeo($video);

        return [
            'video' => $video,
            'related' => $this->videos->relatedTo($video),
        ];
    }

    /**
     * Up to $limit published YouTube videos for the side rail, newest first.
     * Falls back to nothing when the table is not migrated yet.
     *
     * @return array<int, array{id: string, title: string}>
     */
    public function railVideos(int $limit = 2): array
    {
        try {
            return Cache::remember(Video::RAIL_CACHE_KEY.$limit, now()->addMinutes(10), fn (): array => $this->videos
                ->latestPublishedYoutube($limit)
                ->map(fn (Video $video): array => ['id' => $video->embed_id, 'title' => $video->title])
                ->all());
        } catch (Throwable) {
            return [];
        }
    }

    public static function monthName(int $month): string
    {
        return Carbon::create(2000, $month, 1)->format('F');
    }

    private function heading(?Candidate $candidate, ?PoliticalParty $party, ?int $year, ?int $month): string
    {
        $period = $year ? ($month ? self::monthName($month).' '.$year : (string) $year) : null;

        return match (true) {
            $candidate !== null => $candidate->name.' Videos'.($period ? ' from '.$period : ''),
            $party !== null => ($party->abbreviation ?: $party->name).' Videos'.($period ? ' from '.$period : ''),
            $period !== null => 'Videos from '.$period,
            default => 'Campaign Videos',
        };
    }

    private function applyListingSeo(string $heading, ?Candidate $candidate, ?PoliticalParty $party, ?int $year, ?int $month): void
    {
        $about = match (true) {
            $candidate !== null => 'Watch videos of '.$candidate->name.', a Kenya 2027 aspirant: rallies, interviews and campaign moments in date order.',
            $party !== null => 'Watch '.$party->name.' videos: rallies, press briefings and campaign moments in date order.',
            default => 'Kenya 2027 campaign videos of aspirants and political parties, from rallies to interviews, in date order.',
        };

        $this->seo->setTitle($heading.' | My Leader Kenya')
            ->setDescription($about)
            ->setCanonical(request()->url().(request()->integer('page') > 1 ? '?page='.request()->integer('page') : ''));
    }

    private function applyVideoSeo(Video $video): void
    {
        $description = Str::limit(trim(strip_tags((string) $video->description)) ?: $video->title.' — a Kenya 2027 campaign video on My Leader Kenya.', 160, '');
        $thumbnail = $video->thumbnailUrl() ?? asset('images/myleader.png');

        $this->seo->setTitle($video->title.' | My Leader Kenya')
            ->setDescription($description)
            ->setCanonical(route('videos.public.show', $video))
            ->setOg([
                'title' => $video->title,
                'description' => $description,
                'image' => $thumbnail,
                'type' => 'video.other',
            ]);

        $this->seo->addSchema(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'VideoObject',
            'name' => $video->title,
            'description' => $description,
            'thumbnailUrl' => [$thumbnail],
            'uploadDate' => ($video->published_at ?? $video->created_at)->toIso8601String(),
            'contentUrl' => $video->fileUrl(),
            'embedUrl' => $video->embedUrl(),
            'interactionStatistic' => [
                '@type' => 'InteractionCounter',
                'interactionType' => ['@type' => 'WatchAction'],
                'userInteractionCount' => (int) $video->views,
            ],
        ]));
    }

    private function taggedAspirants(): Collection
    {
        return Candidate::query()
            ->where('approval_status', 'approved')
            ->whereNotNull('slug')
            ->whereHas('videos', fn ($query) => $query->published())
            ->orderBy('name')
            ->limit(500)
            ->get(['id', 'name', 'slug']);
    }

    private function taggedParties(): Collection
    {
        return PoliticalParty::query()
            ->whereHas('videos', fn ($query) => $query->published())
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'abbreviation']);
    }
}
