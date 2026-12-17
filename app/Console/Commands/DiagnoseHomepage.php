<?php

namespace App\Console\Commands;

use App\Services\Admin\HeroBannerService;
use App\Services\Admin\SettingService;
use App\Services\Web\LandingService;
use App\Services\Web\PollService;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Once;
use Illuminate\Support\Str;

/**
 * Measures the home page on this server: total time, query count, query time
 * and the SQL groups that take the time. Also times the main parts of the page
 * (landing data, polls, nav menu) so the slow part is easy to name.
 */
class DiagnoseHomepage extends Command
{
    protected $signature = 'homepage:diagnose
        {--runs=1 : Page loads to measure}
        {--top=10 : Number of SQL groups to print}';

    protected $description = 'Measure the home page server time and show the queries that take the time.';

    /** @var list<QueryExecuted> */
    private array $queries = [];

    public function handle(): int
    {
        $runs = max(1, (int) $this->option('runs'));
        $top = max(1, (int) $this->option('top'));

        $this->line('Home page diagnosis');
        $this->line('  URL: '.url('/'));
        $this->line('  Cache: '.config('cache.default').'   Session: '.config('session.driver').'   Queue: '.config('queue.default'));
        $this->newLine();

        DB::listen(function (QueryExecuted $query): void {
            $this->queries[] = $query;
        });

        $kernel = app(Kernel::class);

        for ($run = 1; $run <= $runs; $run++) {
            $this->queries = [];
            $request = Request::create(url('/'), 'GET');

            $start = hrtime(true);

            try {
                $response = $kernel->handle($request);
            } catch (\Throwable $e) {
                $this->error('Home page failed: '.$e->getMessage());

                return self::FAILURE;
            }

            $elapsedMs = (hrtime(true) - $start) / 1_000_000;
            $queries = $this->queries;
            $queryMs = $this->queryTimeMs($queries);

            $this->info("Run {$run}");
            $this->line(sprintf('  Status: %d', $response->getStatusCode()));
            $this->line(sprintf('  Server time: %.1f ms', $elapsedMs));
            $this->line(sprintf('  Queries: %d', count($queries)));
            $this->line(sprintf(
                '  Query time: %.1f ms (%s%% of server time)',
                $queryMs,
                $elapsedMs > 0 ? number_format($queryMs / $elapsedMs * 100, 0) : '0'
            ));
            $this->line(sprintf('  PHP + view render: %.1f ms', max(0, $elapsedMs - $queryMs)));

            if ($queries !== []) {
                $this->newLine();
                $this->line('  Slowest SQL groups (by total time):');
                $this->printQueryGroups($queries, $top);
            }

            $this->newLine();
        }

        $this->line('Section timings (measured after the page load above, with the current cache state):');
        $this->measureSection('LandingService::getLandingData()', fn () => app(LandingService::class)->getLandingData());
        $this->measureSection('PollService::homepagePolls()', fn () => app(PollService::class)->homepagePolls(null));
        $this->measureSection('SettingService::recaptchaSiteKey()', fn () => app(SettingService::class)->recaptchaSiteKey());
        $this->measureSection('HeroBannerService::slides()', fn () => app(HeroBannerService::class)->slides());
        $this->measureSection('frontend-nav view render', fn () => view('components.frontend-nav')->render());

        return self::SUCCESS;
    }

    private function measureSection(string $label, callable $callback): void
    {
        $this->queries = [];
        Once::flush();

        $start = hrtime(true);

        try {
            $callback();
        } catch (\Throwable $e) {
            $this->line(sprintf('  %-38s failed: %s', $label, $e->getMessage()));

            return;
        }

        $elapsedMs = (hrtime(true) - $start) / 1_000_000;

        $this->line(sprintf(
            '  %-38s %8.1f ms   %3d queries, %7.1f ms in SQL',
            $label,
            $elapsedMs,
            count($this->queries),
            $this->queryTimeMs($this->queries)
        ));
    }

    /** @param list<QueryExecuted> $queries */
    private function queryTimeMs(array $queries): float
    {
        $total = 0.0;

        foreach ($queries as $query) {
            $total += (float) $query->time;
        }

        return $total;
    }

    /** @param list<QueryExecuted> $queries */
    private function printQueryGroups(array $queries, int $top): void
    {
        $groups = [];

        foreach ($queries as $query) {
            $sql = (string) preg_replace('/\s+/', ' ', trim($query->sql));

            if (! isset($groups[$sql])) {
                $groups[$sql] = ['count' => 0, 'total_ms' => 0.0, 'max_ms' => 0.0, 'bindings' => ''];
            }

            $groups[$sql]['count']++;
            $groups[$sql]['total_ms'] += (float) $query->time;
            $groups[$sql]['max_ms'] = max($groups[$sql]['max_ms'], (float) $query->time);

            if ($groups[$sql]['bindings'] === '') {
                $groups[$sql]['bindings'] = $this->formatBindings($query->bindings);
            }
        }

        uasort($groups, fn (array $a, array $b): int => $b['total_ms'] <=> $a['total_ms']);

        $rows = [];

        foreach (array_slice($groups, 0, $top, true) as $sql => $group) {
            $rows[] = [
                $group['count'],
                number_format($group['total_ms'], 1),
                number_format($group['total_ms'] / $group['count'], 1),
                number_format($group['max_ms'], 1),
                Str::limit((string) $sql, 120),
                Str::limit($group['bindings'], 50),
            ];
        }

        $this->table(['Count', 'Total ms', 'Avg ms', 'Max ms', 'SQL', 'Example bindings'], $rows);
    }

    private function formatBindings(array $bindings): string
    {
        $parts = array_map(function ($value): string {
            if (is_bool($value)) {
                return $value ? '1' : '0';
            }

            if ($value instanceof \DateTimeInterface) {
                return $value->format('Y-m-d H:i:s');
            }

            if ($value === null) {
                return 'null';
            }

            return is_scalar($value) ? (string) $value : gettype($value);
        }, $bindings);

        return implode(', ', $parts);
    }
}
