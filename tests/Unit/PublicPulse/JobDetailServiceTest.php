<?php

namespace Tests\Unit\PublicPulse;

use App\Contracts\Services\PublicPulseEngineClientInterface;
use App\Models\PublicPulseJob;
use App\Services\PublicPulse\PublicPulseJobDetailService;
use Tests\TestCase;

class JobDetailServiceTest extends TestCase
{
    public function test_raw_posts_merge_tweets_with_mentions_using_the_real_engine_shapes(): void
    {
        $job = new PublicPulseJob(['engine_job_id' => 'engine-1']);
        $engine = $this->createMock(PublicPulseEngineClientInterface::class);

        $engine->method('mentions')->willReturn([
            'items' => [
                [
                    'source' => 'rss', 'external_id' => 'rss-1', 'author' => 'Daily Nation',
                    'content' => 'Ruto news', 'source_url' => 'https://example.com/story',
                    'shares' => 0, 'likes' => 0, 'replies' => 0, 'posted_at' => '2026-11-28T09:00:00',
                ],
                [
                    'source' => 'x', 'external_id' => '111', 'author' => 'Kenyans',
                    'content' => 'Ruto tweet', 'source_url' => 'https://x.com/kenyans/status/111',
                    'shares' => 4, 'likes' => 10, 'replies' => 2, 'posted_at' => '2026-11-28T10:00:00',
                ],
            ],
            'total' => 12,
        ]);
        $engine->method('tweets')->willReturn([
            'items' => [
                // Same post as the X mention above, but TweetDetail has no source/source_url/shares.
                ['tweet_id' => '111', 'author' => 'Kenyans', 'content' => 'Ruto tweet', 'likes' => 10, 'retweets' => 4, 'replies' => 2, 'posted_at' => '2026-11-28T10:00:00'],
                ['tweet_id' => '222', 'author' => 'Wanjiku', 'content' => 'Another tweet', 'likes' => 3, 'retweets' => 7, 'replies' => 1, 'posted_at' => '2026-11-28T11:00:00'],
            ],
            'total' => 8,
        ]);

        $result = (new PublicPulseJobDetailService($engine))->tweets($job);

        $this->assertCount(3, $result['items']);
        $this->assertSame(19, $result['total']);

        $byContent = collect($result['items'])->keyBy('content');

        // The mention row wins for the overlapping post, keeping its real source URL.
        $this->assertSame('https://x.com/kenyans/status/111', $byContent['Ruto tweet']['source_url']);
        $this->assertSame(4, $byContent['Ruto tweet']['shares']);

        $tweetOnly = $byContent['Another tweet'];
        $this->assertSame('x', $tweetOnly['source']);
        $this->assertSame('222', $tweetOnly['external_id']);
        $this->assertSame('https://x.com/i/web/status/222', $tweetOnly['source_url']);
        $this->assertSame(7, $tweetOnly['shares']);
        $this->assertSame('2026-11-28T11:00:00', $result['items'][0]['posted_at']);
    }

    public function test_raw_posts_still_render_when_the_tweets_endpoint_fails(): void
    {
        $job = new PublicPulseJob(['engine_job_id' => 'engine-1']);
        $engine = $this->createMock(PublicPulseEngineClientInterface::class);

        $engine->method('mentions')->willReturn([
            'items' => [
                ['source' => 'rss', 'external_id' => 'rss-1', 'author' => 'Daily Nation', 'content' => 'Ruto news', 'source_url' => 'https://example.com/story'],
            ],
            'total' => 1,
        ]);
        $engine->method('tweets')->willThrowException(new \RuntimeException('tweets endpoint unavailable'));

        $result = (new PublicPulseJobDetailService($engine))->tweets($job);

        $this->assertCount(1, $result['items']);
        $this->assertSame(1, $result['total']);
    }

    public function test_tweets_are_not_requested_for_non_x_source_filters(): void
    {
        $job = new PublicPulseJob(['engine_job_id' => 'engine-1']);
        $engine = $this->createMock(PublicPulseEngineClientInterface::class);

        $engine->expects($this->once())->method('mentions')->willReturn([
            'items' => [
                ['source' => 'youtube', 'external_id' => 'yt-1', 'author' => 'KTN', 'content' => 'Ruto rally', 'source_url' => 'https://youtube.com/watch?v=1'],
            ],
            'total' => 4,
        ]);
        $engine->expects($this->never())->method('tweets');

        $result = (new PublicPulseJobDetailService($engine))->tweets($job, ['source' => 'youtube']);

        $this->assertCount(1, $result['items']);
        $this->assertSame('youtube', $result['items'][0]['source']);
        $this->assertSame(4, $result['total']);
    }
}
