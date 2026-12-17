<?php

namespace App\Repositories\Admin;

use App\Contracts\Repositories\Admin\CandidateDuplicateScanRepositoryInterface;
use App\Models\Candidate;
use App\Models\CandidateDistinctPair;
use App\Models\CandidateDuplicateScan;
use App\Models\CandidateDuplicateScanGroup;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class CandidateDuplicateScanRepository implements CandidateDuplicateScanRepositoryInterface
{
    public function scannableCandidates(): LazyCollection
    {
        return $this->live(Candidate::query())
            ->select(['id', 'name', 'name_key', 'position_id', 'county', 'phone', 'phone_1', 'phone_2', 'email', 'email_1', 'email_2'])
            ->lazyById(500);
    }

    public function distinctPairs(): array
    {
        $pairs = [];
        foreach (DB::table('candidate_distinct_pairs')->select(['first_id', 'second_id'])->cursor() as $row) {
            $pairs[$row->first_id.'-'.$row->second_id] = true;
        }

        return $pairs;
    }

    public function saveScan(?int $userId, int $checked, array $groups, array $notes): CandidateDuplicateScan
    {
        return DB::transaction(function () use ($userId, $checked, $groups, $notes) {
            // Groups and members go with their scan (cascade); delete row by row so
            // databases without cascading foreign keys are cleaned up too.
            foreach (CandidateDuplicateScan::query()->pluck('id') as $oldId) {
                $groupIds = CandidateDuplicateScanGroup::query()->where('scan_id', $oldId)->pluck('id');
                foreach ($groupIds->chunk(500) as $chunk) {
                    DB::table('candidate_duplicate_scan_members')->whereIn('group_id', $chunk)->delete();
                }
                CandidateDuplicateScanGroup::query()->where('scan_id', $oldId)->delete();
                CandidateDuplicateScan::query()->whereKey($oldId)->delete();
            }

            $scan = CandidateDuplicateScan::create([
                'user_id' => $userId,
                'checked_count' => $checked,
                'group_count' => count($groups),
                'notes' => $notes,
                'finished_at' => now(),
            ]);

            foreach ($groups as $group) {
                $model = $scan->groups()->create(['reasons' => $group['reasons'], 'score' => $group['score']]);
                DB::table('candidate_duplicate_scan_members')->insert(
                    array_map(fn (int $id) => ['group_id' => $model->id, 'member_id' => $id], $group['ids'])
                );
            }

            return $scan;
        });
    }

    public function latestScan(): ?CandidateDuplicateScan
    {
        return CandidateDuplicateScan::query()->with('user:id,name')->latest('id')->first();
    }

    public function openGroups(CandidateDuplicateScan $scan, array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->openQuery($scan);

        if (filled($filters['reason'] ?? null) && array_key_exists($filters['reason'], CandidateDuplicateScanGroup::REASONS)) {
            // Reasons are a short JSON list of fixed words, so a quoted match is exact.
            $query->where('reasons', 'like', '%"'.$filters['reason'].'"%');
        }
        if (filled($filters['search'] ?? null)) {
            $key = Candidate::nameKey((string) $filters['search']);
            $query->whereHas('candidates', fn (Builder $q) => $q->where('name_key', 'like', '%'.$key.'%'));
        }

        return $query
            ->with(['candidates' => fn ($q) => $this->live($q)
                ->with(['position:id,name', 'politicalParty:id,name', 'user:id,name'])
                ->withCount('claimRequests')
                ->orderByRaw('CASE WHEN candidates.user_id IS NULL THEN 1 ELSE 0 END')
                ->orderBy('candidates.id')])
            ->orderByDesc('score')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function openGroupCount(CandidateDuplicateScan $scan): int
    {
        return $this->openQuery($scan)->count();
    }

    public function foundTogether(int $keepId, array $otherIds): bool
    {
        $scan = CandidateDuplicateScan::query()->latest('id')->first();
        $ids = array_values(array_unique(array_merge([$keepId], array_map('intval', $otherIds))));
        if (! $scan || count($ids) < 2) {
            return false;
        }

        return DB::table('candidate_duplicate_scan_members')
            ->join('candidate_duplicate_scan_groups', 'candidate_duplicate_scan_groups.id', '=', 'candidate_duplicate_scan_members.group_id')
            ->where('candidate_duplicate_scan_groups.scan_id', $scan->id)
            ->whereNull('candidate_duplicate_scan_groups.dismissed_at')
            ->whereIn('candidate_duplicate_scan_members.member_id', $ids)
            ->groupBy('candidate_duplicate_scan_members.group_id')
            ->havingRaw('COUNT(*) = ?', [count($ids)])
            ->exists();
    }

    public function dismiss(CandidateDuplicateScanGroup $group, ?int $userId): int
    {
        $ids = $this->live($group->candidates()->getQuery())->pluck('candidates.id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $count = 0;

        DB::transaction(function () use ($group, $ids, $userId, &$count) {
            foreach ($ids as $i => $first) {
                foreach (array_slice($ids, $i + 1) as $second) {
                    CandidateDistinctPair::firstOrCreate(['first_id' => $first, 'second_id' => $second], ['user_id' => $userId]);
                    $count++;
                }
            }
            $group->forceFill(['dismissed_at' => now()])->save();
        });

        return $count;
    }

    private function openQuery(CandidateDuplicateScan $scan): Builder
    {
        return CandidateDuplicateScanGroup::query()
            ->where('scan_id', $scan->id)
            ->whereNull('dismissed_at')
            // Merges and deletes remove members; a group of one is done.
            ->whereHas('candidates', fn (Builder $q) => $this->live($q), '>=', 2);
    }

    /** Discarded imports are not live aspirants. */
    private function live($query)
    {
        return $query->where(fn ($q) => $q->whereNull('candidates.import_status')->orWhere('candidates.import_status', '!=', 'discarded'));
    }
}
