<?php

namespace App\Repositories\Admin;

use App\Contracts\Repositories\Admin\VideoRepositoryInterface;
use App\Models\Video;
use App\Support\VideoSource;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VideoRepository implements VideoRepositoryInterface
{
    private const TAG_RELATIONS = [
        'candidates:id,name,slug,profile_picture',
        'politicalParties:id,name,slug,abbreviation',
    ];

    public function paginateForAdmin(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = Video::query()->with(self::TAG_RELATIONS);

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $this->applyTagAndSearchFilters($query, $filters);

        return $query->timeline()->paginate($perPage)->withQueryString();
    }

    public function create(array $data): Video
    {
        return Video::create($data);
    }

    public function update(Video $video, array $data): bool
    {
        return $video->update($data);
    }

    public function delete(Video $video): bool
    {
        return (bool) $video->delete();
    }

    public function syncTags(Video $video, array $candidateIds, array $politicalPartyIds): void
    {
        $video->candidates()->sync(array_map('intval', $candidateIds));
        $video->politicalParties()->sync(array_map('intval', $politicalPartyIds));
    }

    public function slugExists(string $slug, ?int $exceptId = null): bool
    {
        return Video::query()
            ->where('slug', $slug)
            ->when($exceptId, fn (Builder $query) => $query->whereKeyNot($exceptId))
            ->exists();
    }

    public function publishedTimeline(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Video::query()->published()->with(self::TAG_RELATIONS);

        if (! empty($filters['year'])) {
            $query->whereYear('recorded_on', (int) $filters['year']);
        }

        if (! empty($filters['month'])) {
            $query->whereMonth('recorded_on', (int) $filters['month']);
        }

        $this->applyTagAndSearchFilters($query, $filters);

        return $query->timeline()->paginate($perPage)->withQueryString();
    }

    public function publishedArchive(): Collection
    {
        // Grouped in PHP so the query works the same on MySQL and SQLite.
        return Video::query()
            ->published()
            ->orderByDesc('recorded_on')
            ->pluck('recorded_on')
            ->groupBy(fn ($date) => $date->format('Y-m'))
            ->map(fn (Collection $dates) => (object) [
                'year' => (int) $dates->first()->format('Y'),
                'month' => (int) $dates->first()->format('n'),
                'total' => $dates->count(),
            ])
            ->values();
    }

    public function relatedTo(Video $video, int $limit = 6): Collection
    {
        $candidateIds = $video->candidates->pluck('id');
        $partyIds = $video->politicalParties->pluck('id');

        $related = Video::query()
            ->published()
            ->whereKeyNot($video->id)
            ->where(function (Builder $query) use ($candidateIds, $partyIds): void {
                $query->whereHas('candidates', fn (Builder $q) => $q->whereIn('candidates.id', $candidateIds))
                    ->orWhereHas('politicalParties', fn (Builder $q) => $q->whereIn('political_parties.id', $partyIds));
            })
            ->with(self::TAG_RELATIONS)
            ->timeline()
            ->limit($limit)
            ->get();

        if ($related->count() >= $limit) {
            return $related;
        }

        // Top up with the videos closest in time.
        $nearby = Video::query()
            ->published()
            ->whereKeyNot($video->id)
            ->whereNotIn('id', $related->pluck('id'))
            ->with(self::TAG_RELATIONS)
            ->orderByRaw('ABS('.$this->dayNumber('recorded_on').' - '.$this->dayNumber('?').')', [$video->recorded_on->toDateString()])
            ->limit($limit - $related->count())
            ->get();

        return $related->concat($nearby);
    }

    public function latestPublishedYoutube(int $limit): Collection
    {
        return Video::query()
            ->published()
            ->where('source_type', Video::SOURCE_LINK)
            ->where('provider', VideoSource::YOUTUBE)
            ->whereNotNull('embed_id')
            ->timeline()
            ->limit($limit)
            ->get(['id', 'title', 'embed_id']);
    }

    private function applyTagAndSearchFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['candidate_id'])) {
            $query->whereHas('candidates', fn (Builder $q) => $q->where('candidates.id', (int) $filters['candidate_id']));
        }

        if (! empty($filters['political_party_id'])) {
            $query->whereHas('politicalParties', fn (Builder $q) => $q->where('political_parties.id', (int) $filters['political_party_id']));
        }

        if (filled($filters['search'] ?? null)) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(fn (Builder $q) => $q->where('title', 'like', $term)->orWhere('description', 'like', $term));
        }
    }

    /**
     * A day count for a date column or binding, on MySQL and SQLite alike.
     */
    private function dayNumber(string $expression): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "julianday({$expression})"
            : "TO_DAYS({$expression})";
    }
}
