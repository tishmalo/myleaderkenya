<?php

namespace App\Repositories\Web;

use App\Contracts\Repositories\Web\CampaignFundsRepositoryInterface;
use App\Models\AspirantContribution;
use App\Models\AspirantWithdrawal;
use App\Models\Candidate;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CampaignFundsRepository implements CampaignFundsRepositoryInterface
{
    public function totals(array $filters): array
    {
        $in = $this->contributions($filters)
            ->selectRaw('COUNT(*) as contributions, COALESCE(SUM(amount), 0) as raised, COUNT(DISTINCT candidate_id) as aspirants')
            ->first();
        $out = $this->expenditure($filters)
            ->selectRaw('COUNT(*) as payments, COALESCE(SUM(amount), 0) as spent')
            ->first();

        return [
            'raised' => round((float) $in->raised, 2),
            'contributions' => (int) $in->contributions,
            'aspirants' => (int) $in->aspirants,
            'spent' => round((float) $out->spent, 2),
            'payments' => (int) $out->payments,
        ];
    }

    public function contributionPoints(array $filters): Collection
    {
        return $this->contributions($filters)->orderBy('paid_at')->toBase()->get(['paid_at', 'amount']);
    }

    public function expenditurePoints(array $filters): Collection
    {
        return $this->expenditure($filters)->orderBy('paid_at')->toBase()->get(['paid_at', 'amount', 'usage_category']);
    }

    public function raisedByAspirant(array $filters): Collection
    {
        return $this->contributions($filters)
            ->groupBy('candidate_id')
            ->selectRaw('candidate_id, COUNT(*) as contributions, SUM(amount) as raised, SUM(net_amount) as net, MAX(paid_at) as last_paid_at')
            ->toBase()
            ->get();
    }

    public function spentByAspirant(array $filters): Collection
    {
        return $this->expenditure($filters)
            ->groupBy('candidate_id')
            ->selectRaw('candidate_id, SUM(amount) as spent')
            ->toBase()
            ->pluck('spent', 'candidate_id');
    }

    public function aspirants(array $ids): Collection
    {
        return Candidate::query()
            ->with('position:id,name')
            ->whereIn('id', $ids)
            ->get(['id', 'name', 'slug', 'position_id', 'county', 'profile_picture'])
            ->keyBy('id');
    }

    public function contributionHistory(array $filters, int $perPage, string $pageName): LengthAwarePaginator
    {
        return $this->contributions($filters)
            ->with('candidate:id,name,slug,position_id', 'candidate.position:id,name')
            ->latest('paid_at')
            ->latest('id')
            ->paginate($perPage, ['id', 'candidate_id', 'contributor_name', 'is_anonymous', 'amount', 'channel', 'paid_at'], $pageName)
            ->withQueryString()
            ->fragment('contribution-history');
    }

    public function expenditureHistory(array $filters, int $perPage, string $pageName): LengthAwarePaginator
    {
        return $this->expenditure($filters)
            ->with(['candidate:id,name,slug,position_id', 'candidate.position:id,name', 'receipts'])
            ->latest('paid_at')
            ->latest('id')
            ->paginate($perPage, ['id', 'candidate_id', 'amount', 'usage_category', 'usage_description', 'paid_at'], $pageName)
            ->withQueryString()
            ->fragment('expenditure-history');
    }

    public function fundedCounties(): Collection
    {
        return Candidate::query()
            ->where('approval_status', 'approved')
            ->whereNotNull('county')
            ->whereHas('contributions', fn (Builder $q) => $q->where('status', 'paid'))
            ->distinct()
            ->orderBy('county')
            ->pluck('county');
    }

    private function contributions(array $filters): Builder
    {
        return $this->scoped(AspirantContribution::query()->where('status', 'paid'), $filters);
    }

    private function expenditure(array $filters): Builder
    {
        return $this->scoped(AspirantWithdrawal::query()->where('status', 'paid'), $filters);
    }

    /** Paid money of approved aspirants, narrowed by period, position and county. */
    private function scoped(Builder $query, array $filters): Builder
    {
        return $query
            ->whereNotNull('paid_at')
            ->when($filters['since'] ?? null, fn (Builder $q, $since) => $q->where('paid_at', '>=', $since))
            ->whereHas('candidate', fn (Builder $q) => $q
                ->where('approval_status', 'approved')
                ->when($filters['position_id'] ?? null, fn (Builder $c, $id) => $c->where('position_id', $id))
                ->when($filters['county'] ?? null, fn (Builder $c, $county) => $c->where('county', $county)));
    }
}
