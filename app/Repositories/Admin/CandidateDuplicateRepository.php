<?php

namespace App\Repositories\Admin;

use App\Contracts\Repositories\Admin\CandidateDuplicateRepositoryInterface;
use App\Models\Candidate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class CandidateDuplicateRepository implements CandidateDuplicateRepositoryInterface
{
    public function duplicateKeysQuery(bool $includeReviewed = false): Builder
    {
        $query = $this->live(DB::table('candidates'))
            ->select('name_key')
            ->whereNotNull('name_key')
            ->where('name_key', '!=', '')
            ->groupBy('name_key')
            ->havingRaw('COUNT(*) > 1');

        if (! $includeReviewed) {
            // A newly added same-name aspirant (not yet reviewed) brings the group back.
            $query->havingRaw('SUM(CASE WHEN duplicate_reviewed_at IS NULL THEN 1 ELSE 0 END) > 0');
        }

        return $query;
    }

    public function groups(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $keys = $this->live(DB::table('candidates'))
            ->select('name_key')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('MAX(id) as newest_id')
            ->whereIn('name_key', $this->duplicateKeysQuery((bool) ($filters['show_reviewed'] ?? false)))
            ->groupBy('name_key');

        // A group is listed when any of its aspirants matches the filters.
        $matching = $this->live(DB::table('candidates'))->select('name_key');
        $filtered = false;

        if (filled($filters['search'] ?? null)) {
            $matching->where('name_key', 'like', '%'.Candidate::nameKey($filters['search']).'%');
            $filtered = true;
        }
        if (filled($filters['position'] ?? null)) {
            $matching->where('position_id', $filters['position']);
            $filtered = true;
        }
        if (filled($filters['county'] ?? null)) {
            $matching->whereRaw('LOWER(TRIM(county)) = ?', [mb_strtolower(trim((string) $filters['county']))]);
            $filtered = true;
        }
        if (($filters['source'] ?? null) === 'imported') {
            $matching->where('is_imported', true)->where('import_status', 'pending');
            $filtered = true;
        }
        if ($filtered) {
            $keys->whereIn('name_key', $matching);
        }

        $page = $keys->orderByDesc('newest_id')->paginate($perPage)->withQueryString();

        $members = $this->membersQuery()
            ->whereIn('name_key', collect($page->items())->pluck('name_key'))
            ->get()
            ->groupBy('name_key');

        $page->setCollection(collect($page->items())->map(fn ($row) => (object) [
            'name_key' => $row->name_key,
            'total' => (int) $row->total,
            'candidates' => $members->get($row->name_key, collect())->values(),
        ]));

        return $page;
    }

    public function groupCount(): int
    {
        return DB::query()->fromSub($this->duplicateKeysQuery(), 'dupes')->count();
    }

    public function membersOf(string $nameKey): Collection
    {
        return $this->membersQuery()->where('name_key', $nameKey)->get();
    }

    public function keysNeedingReview(array $nameKeys): array
    {
        $nameKeys = array_values(array_unique(array_filter($nameKeys)));
        if ($nameKeys === []) {
            return [];
        }

        return DB::query()
            ->fromSub($this->duplicateKeysQuery(), 'dupes')
            ->whereIn('name_key', $nameKeys)
            ->pluck('name_key')
            ->all();
    }

    public function markReviewed(string $nameKey): int
    {
        return $this->live(Candidate::query()->getQuery())
            ->where('name_key', $nameKey)
            ->update(['duplicate_reviewed_at' => now()]);
    }

    public function existsOtherThan(string $nameKey, int $candidateId): bool
    {
        return $nameKey !== '' && $this->live(DB::table('candidates'))
            ->where('name_key', $nameKey)
            ->where('id', '!=', $candidateId)
            ->exists();
    }

    private function membersQuery()
    {
        return Candidate::query()
            ->where(fn ($q) => $q->whereNull('import_status')->orWhere('import_status', '!=', 'discarded'))
            ->with(['position:id,name', 'politicalParty:id,name', 'user:id,name'])
            ->withCount(['claimRequests'])
            ->orderByRaw('CASE WHEN user_id IS NULL THEN 1 ELSE 0 END')
            ->orderByRaw("CASE WHEN COALESCE(is_imported, 0) = 0 OR import_status = 'published' THEN 0 ELSE 1 END")
            ->orderBy('id');
    }

    /** Discarded imports are not live aspirants and never count as duplicates. */
    private function live(Builder $query): Builder
    {
        return $query->where(fn ($q) => $q->whereNull('import_status')->orWhere('import_status', '!=', 'discarded'));
    }
}
