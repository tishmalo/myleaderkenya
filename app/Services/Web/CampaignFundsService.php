<?php

namespace App\Services\Web;

use App\Contracts\Repositories\Web\CampaignFundsRepositoryInterface;
use App\Models\Position;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * The public campaign contributions tracker: money contributed to every
 * aspirant on the platform and what the campaigns spent it on.
 */
class CampaignFundsService
{
    public const PERIODS = [
        'all' => 'All time',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        '12m' => 'Last 12 months',
    ];

    private const TZ = 'Africa/Nairobi';

    public function __construct(private CampaignFundsRepositoryInterface $funds) {}

    /**
     * @param  array{period?: string|null, position?: int|string|null, county?: string|null}  $input
     */
    public function pageData(array $input): array
    {
        $period = array_key_exists($input['period'] ?? '', self::PERIODS) ? $input['period'] : 'all';
        $filters = [
            'since' => $this->since($period),
            'position_id' => filled($input['position'] ?? null) ? (int) $input['position'] : null,
            'county' => filled($input['county'] ?? null) ? (string) $input['county'] : null,
        ];

        $contributions = $this->funds->contributionPoints($filters);
        $expenditure = $this->funds->expenditurePoints($filters);

        return [
            'filters' => ['period' => $period, 'position' => $filters['position_id'], 'county' => $filters['county']],
            'periods' => self::PERIODS,
            'positions' => Position::ordered()->get(['id', 'name']),
            'counties' => $this->funds->fundedCounties(),
            'totals' => $this->funds->totals($filters),
            'series' => $this->series($contributions, $expenditure, $filters['since']),
            'byCategory' => $this->byCategory($expenditure),
            ...$this->aspirantRanking($filters, (int) request()->query('apage', 1)),
            'contributionHistory' => $this->funds->contributionHistory($filters, 15, 'cpage'),
            'expenditureHistory' => $this->funds->expenditureHistory($filters, 15, 'epage'),
        ];
    }

    private function since(string $period): ?Carbon
    {
        return match ($period) {
            '30d' => now()->subDays(30),
            '90d' => now()->subDays(90),
            '12m' => now()->subMonths(12),
            default => null,
        };
    }

    /**
     * Money in and money out per day when the range spans two months or less,
     * otherwise per month, with running totals for the line chart.
     *
     * @return array{labels: list<string>, raised: list<float>, spent: list<float>, raisedTotal: list<float>, spentTotal: list<float>, unit: string}
     */
    public function series(Collection $contributions, Collection $expenditure, ?Carbon $since = null): array
    {
        $dates = $contributions->pluck('paid_at')->merge($expenditure->pluck('paid_at'))->filter()
            ->map(fn ($date) => Carbon::parse($date, 'UTC')->timezone(self::TZ));

        $empty = ['labels' => [], 'raised' => [], 'spent' => [], 'raisedTotal' => [], 'spentTotal' => [], 'unit' => 'day'];
        if ($dates->isEmpty()) {
            return $empty;
        }

        $first = $since ? $since->copy()->timezone(self::TZ) : $dates->min();
        $last = now(self::TZ);
        $daily = $first->diffInDays($last) <= 62;
        $format = $daily ? 'Y-m-d' : 'Y-m';
        $keyOf = fn ($row) => Carbon::parse($row->paid_at, 'UTC')->timezone(self::TZ)->format($format);

        $raisedBy = $contributions->groupBy($keyOf)->map(fn ($g) => round((float) $g->sum('amount'), 2));
        $spentBy = $expenditure->groupBy($keyOf)->map(fn ($g) => round((float) $g->sum('amount'), 2));

        $series = $empty;
        $raisedRunning = $spentRunning = 0.0;
        $cursor = $daily ? $first->copy()->startOfDay() : $first->copy()->startOfMonth();
        while ($cursor->lte($last)) {
            $key = $cursor->format($format);
            $raised = (float) ($raisedBy[$key] ?? 0);
            $spent = (float) ($spentBy[$key] ?? 0);
            $raisedRunning = round($raisedRunning + $raised, 2);
            $spentRunning = round($spentRunning + $spent, 2);

            $series['labels'][] = $cursor->format($daily ? 'd M' : 'M Y');
            $series['raised'][] = $raised;
            $series['spent'][] = $spent;
            $series['raisedTotal'][] = $raisedRunning;
            $series['spentTotal'][] = $spentRunning;

            $daily ? $cursor->addDay() : $cursor->addMonth();
        }
        $series['unit'] = $daily ? 'day' : 'month';

        return $series;
    }

    /** @return list<array{label: string, amount: float}> largest first */
    private function byCategory(Collection $expenditure): array
    {
        return $expenditure->groupBy('usage_category')
            ->map(fn (Collection $group, $key) => [
                'label' => config('funding.usage_categories.'.$key, ucfirst((string) $key)),
                'amount' => round((float) $group->sum('amount'), 2),
            ])
            ->sortByDesc('amount')
            ->values()
            ->all();
    }

    /**
     * Aspirants by money raised, with what they spent and the share of their
     * money that is spent: a page of the full list, and the top eight for the chart.
     *
     * @return array{aspirants: LengthAwarePaginator, topAspirants: list<array{name: string, raised: float, spent: float}>}
     */
    private function aspirantRanking(array $filters, int $page): array
    {
        $spent = $this->funds->spentByAspirant($filters);
        $rows = $this->funds->raisedByAspirant($filters)->sortByDesc(fn ($row) => (float) $row->raised)->values();
        $perPage = 10;
        $page = max(1, $page);
        $slice = $rows->forPage($page, $perPage);
        $topRows = $rows->take(8);
        $aspirants = $this->funds->aspirants($slice->pluck('candidate_id')->merge($topRows->pluck('candidate_id'))->unique()->all());

        $top = $topRows->filter(fn ($row) => isset($aspirants[$row->candidate_id]))
            ->map(fn ($row) => [
                'name' => $aspirants[$row->candidate_id]->name,
                'raised' => round((float) $row->raised, 2),
                'spent' => round((float) ($spent[$row->candidate_id] ?? 0), 2),
            ])->values()->all();

        $items = $slice->map(function ($row) use ($spent, $aspirants) {
            $net = (float) $row->net;
            $out = round((float) ($spent[$row->candidate_id] ?? 0), 2);

            return [
                'candidate' => $aspirants[$row->candidate_id] ?? null,
                'contributions' => (int) $row->contributions,
                'raised' => round((float) $row->raised, 2),
                'spent' => $out,
                'spentShare' => $net > 0 ? min(100, (int) round($out / $net * 100)) : 0,
                'lastPaidAt' => $row->last_paid_at ? Carbon::parse($row->last_paid_at, 'UTC') : null,
            ];
        })->filter(fn ($row) => $row['candidate'])->values();

        $paginator = (new LengthAwarePaginator($items, $rows->count(), $perPage, $page, [
            'path' => request()->url(),
            'pageName' => 'apage',
        ]))->withQueryString()->fragment('aspirants');

        return ['aspirants' => $paginator, 'topAspirants' => $top];
    }
}
