<?php

namespace App\Services\Admin;

use App\Models\Candidate;
use App\Models\ResourceLink;
use App\Models\User;
use App\Support\ResourceLinkScope;
use Carbon\Carbon;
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
     * The links in list order, with what the list and download show.
     */
    private function filtered(array $filters): Builder
    {
        return $this->applyFilters(ResourceLink::query(), $filters)
            ->with(['county:id,name', 'constituency:id,name', 'ward:id,name', 'politicalParty:id,name', 'candidate:id,name', 'creator:id,name'])
            ->orderByRaw("CASE approval_status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END")
            ->latest()
            ->orderByDesc('id');
    }

    /**
     * Filters: status (pending, approved, rejected or not_approved),
     * submitted_by (the submitting user's id), submitter_name (part of the
     * submitting user's name), and date_from / date_to (Y-m-d, inclusive,
     * on the day the link was submitted).
     */
    private function applyFilters(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, function (Builder $query, $status) {
                $status === self::NOT_APPROVED
                    ? $query->where('resource_links.approval_status', '!=', ResourceLink::STATUS_APPROVED)
                    : $query->where('resource_links.approval_status', $status);
            })
            ->when($filters['submitted_by'] ?? null, fn (Builder $query, $userId) => $query->where('resource_links.user_id', (int) $userId))
            ->when($filters['submitter_name'] ?? null, fn (Builder $query, $name) => $query->whereHas(
                'creator',
                fn (Builder $user) => $user->where('name', 'like', '%'.addcslashes($name, '%_\\').'%')
            ))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $from) => $query->where(
                'resource_links.created_at', '>=', Carbon::createFromFormat('!Y-m-d', $from)
            ))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $to) => $query->where(
                'resource_links.created_at', '<', Carbon::createFromFormat('!Y-m-d', $to)->addDay()
            ));
    }

    /**
     * How many links each person submitted, for the links matching the
     * filters: one row per submitter, most links first. Each row carries
     * user_id, name, total, approved, pending, rejected, first_at and
     * last_at. Links whose submitter was deleted share one row.
     */
    public function submitterSummary(array $filters = []): Collection
    {
        $rows = $this->applyFilters(ResourceLink::query(), $filters)
            ->selectRaw('resource_links.user_id, COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN resource_links.approval_status = 'approved' THEN 1 ELSE 0 END) as approved")
            ->selectRaw("SUM(CASE WHEN resource_links.approval_status = 'pending' THEN 1 ELSE 0 END) as pending")
            ->selectRaw("SUM(CASE WHEN resource_links.approval_status = 'rejected' THEN 1 ELSE 0 END) as rejected")
            ->selectRaw('MIN(resource_links.created_at) as first_at, MAX(resource_links.created_at) as last_at')
            ->groupBy('resource_links.user_id')
            ->toBase()
            ->get();

        $names = User::query()
            ->whereIn('id', $rows->pluck('user_id')->filter())
            ->pluck('name', 'id');

        return $rows
            ->map(fn (object $row) => (object) [
                'user_id' => $row->user_id !== null ? (int) $row->user_id : null,
                'name' => $row->user_id !== null ? ($names[$row->user_id] ?? 'Deleted user') : 'Deleted user',
                'total' => (int) $row->total,
                'approved' => (int) $row->approved,
                'pending' => (int) $row->pending,
                'rejected' => (int) $row->rejected,
                'first_at' => $row->first_at ? Carbon::parse($row->first_at) : null,
                'last_at' => $row->last_at ? Carbon::parse($row->last_at) : null,
            ])
            ->sortBy([['total', 'desc'], ['name', 'asc']])
            ->values();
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
