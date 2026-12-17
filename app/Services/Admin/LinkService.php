<?php

namespace App\Services\Admin;

use App\Models\Candidate;
use App\Models\ResourceLink;
use App\Models\User;
use App\Support\ResourceLinkScope;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class LinkService
{
    /** Approval filter value that matches every link not yet approved. */
    public const NOT_APPROVED = 'not_approved';

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Every link matching the filters, in the same order as the list, for
     * the download.
     */
    public function exportRows(array $filters = []): Collection
    {
        return $this->filtered($filters)->with('reviewer:id,name')->get();
    }

    /**
     * Filters: status (pending, approved, rejected or not_approved),
     * submitted_by (the submitting user's id) and submitter_name (part of
     * the submitting user's name).
     */
    private function filtered(array $filters): Builder
    {
        return ResourceLink::query()
            ->with(['county:id,name', 'constituency:id,name', 'ward:id,name', 'politicalParty:id,name', 'candidate:id,name', 'creator:id,name'])
            ->when($filters['status'] ?? null, function (Builder $query, $status) {
                $status === self::NOT_APPROVED
                    ? $query->where('approval_status', '!=', ResourceLink::STATUS_APPROVED)
                    : $query->where('approval_status', $status);
            })
            ->when($filters['submitted_by'] ?? null, fn (Builder $query, $userId) => $query->where('user_id', (int) $userId))
            ->when($filters['submitter_name'] ?? null, fn (Builder $query, $name) => $query->whereHas(
                'creator',
                fn (Builder $user) => $user->where('name', 'like', '%'.addcslashes($name, '%_\\').'%')
            ))
            ->orderByRaw("CASE approval_status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest()
            ->orderByDesc('id');
    }

    /**
     * People who have submitted at least one link, for the filter list.
     */
    public function submitters(): Collection
    {
        $counts = ResourceLink::query()
            ->whereNotNull('user_id')
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        return User::query()
            ->whereIn('id', $counts->keys())
            ->orderBy('name')
            ->get(['id', 'name'])
            ->each(fn (User $user) => $user->setAttribute('links_count', (int) $counts[$user->id]));
    }

    public function review(ResourceLink $resourceLink, string $status, int $reviewedBy): bool
    {
        return $resourceLink->update([
            'approval_status' => $status,
            'reviewed_by' => $reviewedBy,
            'reviewed_at' => now(),
        ]);
    }

    /**
     * Updates a link's content and targeting. The approval status is
     * deliberately left alone - an admin fixing a typo should not have to
     * re-approve the link.
     */
    public function update(ResourceLink $resourceLink, array $data): bool
    {
        $candidateId = isset($data['candidate_id']) && $data['candidate_id'] !== ''
            ? (int) $data['candidate_id']
            : null;

        $candidate = $candidateId !== null ? Candidate::query()->with('position:id,name')->find($candidateId) : null;

        if (! ResourceLinkScope::isNational($data, $candidate) && empty($data['county_id'])) {
            throw ValidationException::withMessages([
                'county_id' => 'Select a county, or tick "National link" for a presidential aspirant or a country wide page.',
            ]);
        }

        $data = ResourceLinkScope::apply($data, $candidate);

        return $resourceLink->update([
            'platform' => $data['platform'],
            'title' => $data['title'],
            'url' => $data['url'],
            'county_id' => $data['county_id'] ?? null,
            'constituency_id' => $data['constituency_id'] ?? null,
            'ward_id' => $data['ward_id'] ?? null,
            'political_party_id' => $data['political_party_id'] ?? null,
            'candidate_id' => $candidateId,
            'followers' => isset($data['followers']) && $data['followers'] !== ''
                ? (int) $data['followers']
                : null,
            'comment' => $data['comment'] ?? null,
        ]);
    }

    public function delete(ResourceLink $resourceLink): bool
    {
        return $resourceLink->delete();
    }

    public function countPending(): int
    {
        return ResourceLink::query()->where('approval_status', ResourceLink::STATUS_PENDING)->count();
    }

    public function statuses(): Collection
    {
        return collect([
            ResourceLink::STATUS_APPROVED => 'Approved',
            self::NOT_APPROVED => 'Not approved',
            ResourceLink::STATUS_PENDING => 'Pending review',
            ResourceLink::STATUS_REJECTED => 'Rejected',
        ]);
    }
}
