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
        $mentionItems = data_get($mentions, 'items', []);

        $tweetItems = [];
        $tweetTotal = 0;

        // The engine's /tweets endpoint only serves X posts and has no source filter.
        if ($this->includesTweets($filters)) {
            try {
                $tweets = $this->engine->tweets($job->engine_job_id, $filters);
                $tweetItems = array_map(fn ($item): array => $this->normaliseTweet($item), data_get($tweets, 'items', []));
                $tweetTotal = (int) data_get($tweets, 'total', count($tweetItems));
            } catch (Throwable $exception) {
                // The mentions list is still worth showing if the tweets endpoint fails.
                report($exception);
            }
        }

        // Mentions come first so their richer row wins when the same post appears in both lists.
        $items = collect($mentionItems)
            ->concat($tweetItems)
            ->unique(fn ($item): string => $this->itemKey($item))
            ->sortByDesc(fn ($item): int => (int) (strtotime((string) data_get($item, 'posted_at', '')) ?: 0))
            ->values()
            ->all();

        $mentionTotal = (int) data_get($mentions, 'total', count($mentionItems));
        $duplicates = count($mentionItems) + count($tweetItems) - count($items);

        return array_merge($mentions ?: [], [
            'items' => $items,
            'total' => max(count($items), $mentionTotal + $tweetTotal - $duplicates),
        ]);
    }

    private function includesTweets(array $filters): bool
    {
        $source = $filters['source'] ?? null;

        return $source === null || $source === '' || $source === 'x';
    }

    /**
     * The engine's TweetDetail has no source/source_url/shares, so map it onto the mention shape.
     */
    private function normaliseTweet(array $item): array
    {
        $tweetId = trim((string) data_get($item, 'tweet_id', ''));

        return array_merge($item, [
            'source' => 'x',
            'external_id' => $tweetId !== '' ? $tweetId : null,
            'source_url' => data_get($item, 'source_url') ?: ($tweetId !== '' ? 'https://x.com/i/web/status/'.$tweetId : null),
            'shares' => (int) data_get($item, 'retweets', data_get($item, 'shares', 0)),
        ]);
    }

    private function itemKey($item): string
    {
        $source = mb_strtolower(trim((string) data_get($item, 'source', '')));
        $externalId = trim((string) data_get($item, 'external_id', ''));

        if ($externalId !== '') {
            return $source.'|'.$externalId;
        }

        $url = trim((string) data_get($item, 'source_url', ''));

        if ($url !== '') {
            return mb_strtolower($url);
        }

        return sha1(implode('|', [
            $source,
            data_get($item, 'author', ''),
            data_get($item, 'posted_at', ''),
            data_get($item, 'content', ''),
        ]));
    }
}
