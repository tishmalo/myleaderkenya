<?php

namespace App\Services\Admin;

use App\Contracts\Repositories\Admin\CandidateDuplicateRepositoryInterface;
use App\Contracts\Repositories\Admin\CandidateDuplicateScanRepositoryInterface;
use App\Models\Candidate;
use App\Models\CandidateMerge;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Aspirants sharing a name: list them, merge them into one, or mark them as
 * different people.
 */
class CandidateDuplicateService
{
    /** Copied from a merged record when the kept one leaves them blank. */
    private const FILL_BLANKS = [
        'nick_name', 'phone', 'email', 'phone_1', 'phone_2', 'email_1', 'email_2',
        'position_id', 'political_party_id', 'bloc_id', 'about', 'country', 'county', 'constituency', 'ward',
        'profile_picture', 'cover_photo', 'campaign_poster', 'campaign_video', 'campaign_video_url', 'campaign_song_url', 'campaign_skiza_audio',
        'facebook_url', 'x_url', 'instagram_url', 'tiktok_url', 'youtube_url', 'whatsapp_group_url', 'linkedin_url', 'palscity_url', 'website_url',
    ];

    /** Files that belong to whichever record ends up holding the path. */
    private const MEDIA = ['profile_picture', 'cover_photo', 'campaign_poster', 'campaign_video', 'campaign_skiza_audio'];

    /** Tables never re-pointed: the aspirants themselves and the merge log. */
    private const SKIP_TABLES = ['candidates', 'candidate_merges'];

    public function __construct(
        private CandidateDuplicateRepositoryInterface $duplicates,
        private CandidateService $candidates,
        private CandidateDuplicateScanRepositoryInterface $scans,
    ) {}

    public function groups(array $filters): LengthAwarePaginator
    {
        return $this->duplicates->groups($filters);
    }

    public function groupCount(): int
    {
        return $this->duplicates->groupCount();
    }

    /**
     * The name keys among $candidates that belong to a group still needing review.
     *
     * @return array<int, string>
     */
    public function duplicateKeysAmong(iterable $candidates): array
    {
        return $this->duplicates->keysNeedingReview(collect($candidates)->pluck('name_key')->all());
    }

    public function isDuplicateName(Candidate $candidate): bool
    {
        return $this->duplicates->existsOtherThan((string) $candidate->name_key, (int) $candidate->id);
    }

    public function markNotDuplicates(Candidate $member): int
    {
        return $this->duplicates->markReviewed((string) $member->name_key);
    }

    public function delete(Candidate $candidate): void
    {
        $this->candidates->deleteCandidate($candidate);
    }

    /**
     * Fold $mergeIds into $keep: blanks filled, related records moved, then
     * the merged records deleted. Their old public links open $keep.
     *
     * @param  array<int, int>  $mergeIds
     * @return array{merged:int, moved:array<string,int>}
     */
    public function merge(Candidate $keep, array $mergeIds, ?User $by = null): array
    {
        $others = Candidate::query()
            ->whereIn('id', array_diff(array_map('intval', $mergeIds), [$keep->id]))
            ->get();

        if ($others->isEmpty()) {
            throw ValidationException::withMessages(['merge_ids' => 'Choose at least one other aspirant to merge into the one you keep.']);
        }

        // Same name, or grouped together by the latest database scan (other spelling, same phone...).
        if ($others->contains(fn (Candidate $other) => $other->name_key !== $keep->name_key)
            && ! $this->scans->foundTogether((int) $keep->id, $others->pluck('id')->all())) {
            throw ValidationException::withMessages(['merge_ids' => 'Only aspirants with the same name, or found together by a database scan, can be merged.']);
        }

        $owners = $others->pluck('user_id')->push($keep->user_id)->filter()->unique();
        if ($owners->count() > 1) {
            throw ValidationException::withMessages([
                'merge_ids' => 'These profiles are claimed by different accounts. Merge only one claimed profile at a time with unclaimed copies, or delete the wrong one.',
            ]);
        }

        $moved = [];

        DB::transaction(function () use ($keep, $others, $by, &$moved): void {
            foreach ($others as $other) {
                $this->absorbFields($keep, $other);
                $keep->save();

                foreach ($this->moveRelated($other->id, $keep->id) as $table => $count) {
                    $moved[$table] = ($moved[$table] ?? 0) + $count;
                }

                Candidate::query()->where('linked_candidate_id', $other->id)->update(['linked_candidate_id' => $keep->id]);

                CandidateMerge::create([
                    'kept_candidate_id' => $keep->id,
                    'merged_candidate_id' => $other->id,
                    'merged_name' => $other->name,
                    'merged_slug' => $other->slug,
                    'moved' => $moved,
                    'merged_by' => $by?->id,
                ]);

                // Earlier merges into the record now going away follow it to $keep.
                CandidateMerge::query()->where('kept_candidate_id', $other->id)->update(['kept_candidate_id' => $keep->id]);

                $this->candidates->deleteCandidate($other->fresh());
            }

            if ($keep->linked_candidate_id && $others->contains('id', $keep->linked_candidate_id)) {
                $keep->linked_candidate_id = null;
                $keep->save();
            }
        });

        return ['merged' => $others->count(), 'moved' => array_filter($moved)];
    }

    private function absorbFields(Candidate $keep, Candidate $other): void
    {
        foreach (self::FILL_BLANKS as $field) {
            if (! Schema::hasColumn('candidates', $field)) {
                continue;
            }
            if (blank($keep->{$field}) && filled($other->{$field})) {
                $keep->{$field} = $other->{$field};
                if (in_array($field, self::MEDIA, true)) {
                    // The file now belongs to $keep; deleting $other must not remove it.
                    $other->forceFill([$field => null])->saveQuietly();
                }
            }
        }

        // The claimed account comes across with its claim details.
        if (! $keep->user_id && $other->user_id) {
            $keep->user_id = $other->user_id;
            $keep->claimed_at = $other->claimed_at;
            $other->forceFill(['user_id' => null])->saveQuietly();
        }

        // Keep the stronger standing: live beats an import waiting for review.
        if ($other->approval_status === 'approved') {
            $keep->approval_status = 'approved';
        }
        $otherIsLive = ! $other->is_imported || $other->import_status === 'published';
        if ($otherIsLive && $keep->is_imported && $keep->import_status === 'pending') {
            $keep->import_status = 'published';
        }

        $keep->featured = $keep->featured || $other->featured;
        $keep->views = (int) $keep->views + (int) $other->views;
    }

    /**
     * Point every row that references $fromId at $toId. Where the kept aspirant
     * already has the one row a table allows (a unique key), the kept row stays
     * and the duplicate's row goes with the deleted record.
     *
     * @return array<string, int>
     */
    private function moveRelated(int $fromId, int $toId): array
    {
        $moved = [];

        foreach ($this->tablesWithCandidateId() as $table) {
            try {
                $moved[$table] = DB::transaction(fn () => DB::table($table)->where('candidate_id', $fromId)->update(['candidate_id' => $toId]));
            } catch (UniqueConstraintViolationException) {
                $moved[$table] = $this->moveRowByRow($table, $fromId, $toId);
            }
        }

        return $moved;
    }

    private function moveRowByRow(string $table, int $fromId, int $toId): int
    {
        $count = 0;
        $hasId = Schema::hasColumn($table, 'id');

        foreach (DB::table($table)->where('candidate_id', $fromId)->get() as $row) {
            $match = $hasId ? ['id' => $row->id] : array_filter((array) $row, fn ($v) => $v !== null);

            try {
                DB::transaction(fn () => DB::table($table)->where($match)->update(['candidate_id' => $toId]));
                $count++;
            } catch (UniqueConstraintViolationException) {
                // The kept aspirant already has this row.
            }
        }

        return $count;
    }

    /** @return array<int, string> */
    private function tablesWithCandidateId(): array
    {
        // Only this database's own tables, never other schemas on the same server.
        return collect(Schema::getTableListing(Schema::getCurrentSchemaListing(), false))
            ->unique()
            ->reject(fn (string $table) => in_array($table, self::SKIP_TABLES, true))
            ->filter(fn (string $table) => Schema::hasColumn($table, 'candidate_id'))
            ->values()
            ->all();
    }

    /** @return Collection<int, Candidate> */
    public function membersFor(Candidate $candidate): Collection
    {
        return $this->duplicates->membersOf((string) $candidate->name_key);
    }
}
