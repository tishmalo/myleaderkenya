<?php

namespace App\Services\PublicPulse;

use App\Contracts\Services\PublicPulseEngineClientInterface;
use App\Models\PublicPulseJob;
use Throwable;

class PublicPulseJobDetailService
{
    public function __construct(private PublicPulseEngineClientInterface $engine) {}

    public function tweets(PublicPulseJob $job, array $filters = []): ?array
    {
        if (! $job->engine_job_id) {
            return null;
        }

        $mentions = $this->engine->mentions($job->engine_job_id, $filters);

        try {
            $tweets = $this->engine->tweets($job->engine_job_id, $filters);
        } catch (Throwable $exception) {
            // The mentions list is still worth showing if the tweets endpoint fails.
            report($exception);
            $tweets = [];
        }

        $tweetItems = data_get($tweets, 'items', []);
        $mentionItems = data_get($mentions, 'items', []);

        $items = collect($tweetItems)
            ->concat($mentionItems)
            ->unique(fn ($item): string => $this->itemKey($item))
            ->sortByDesc(fn ($item): int => (int) (strtotime((string) data_get($item, 'posted_at', '')) ?: 0))
            ->values()
            ->all();

        $duplicates = count($tweetItems) + count($mentionItems) - count($items);
        $tweetTotal = (int) data_get($tweets, 'total', count($tweetItems));
        $mentionTotal = (int) data_get($mentions, 'total', count($mentionItems));

        return array_merge($mentions ?: [], [
            'items' => $items,
            'total' => max(count($items), $tweetTotal + $mentionTotal - $duplicates),
        ]);
    }

    private function itemKey($item): string
    {
        $url = trim((string) data_get($item, 'source_url', ''));

        if ($url !== '') {
            return mb_strtolower($url);
        }

        return sha1(implode('|', [
            data_get($item, 'source', ''),
            data_get($item, 'author', ''),
            data_get($item, 'posted_at', ''),
            data_get($item, 'content', ''),
        ]));
    }
}
