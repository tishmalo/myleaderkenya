<?php

namespace Tests\Unit\PublicPulse;

use App\Contracts\Services\PublicPulseEngineClientInterface;
use App\Models\PublicPulseJob;
use App\Services\PublicPulse\PublicPulseJobDetailService;
use Tests\TestCase;

class JobDetailServiceTest extends TestCase
{
    public function test_raw_posts_include_tweets_alongside_mentions_without_duplicates(): void
    {
        $job = new PublicPulseJob(['engine_job_id' => 'engine-1']);
        $engine = $this->createMock(PublicPulseEngineClientInterface::class);

        $engine->method('mentions')->willReturn([
            'items' => [
                ['source' => 'rss', 'author' => 'Daily Nation', 'content' => 'Ruto news', 'source_url' => 'https://example.com/story'],
                ['source' => 'x', 'author' => 'Kenyans', 'content' => 'Ruto tweet', 'source_url' => 'https://x.com/kenyans/1'],
            ],
            'total' => 12,
        ]);
        $engine->method('tweets')->willReturn([
            'items' => [
                ['source' => 'x', 'author' => 'Kenyans', 'content' => 'Ruto tweet', 'source_url' => 'https://x.com/kenyans/1'],
                ['source' => 'x', 'author' => 'Wanjiku', 'content' => 'Another tweet', 'source_url' => 'https://x.com/wanjiku/2'],
            ],
            'total' => 8,
        ]);

        $result = (new PublicPulseJobDetailService($engine))->tweets($job);

        $urls = array_column($result['items'], 'source_url');

        $this->assertCount(3, $urls);
        $this->assertContains('https://x.com/wanjiku/2', $urls);
        $this->assertContains('https://example.com/story', $urls);
        $this->assertSame(19, $result['total']);
    }

    public function test_raw_posts_still_render_when_the_tweets_endpoint_fails(): void
    {
        $job = new PublicPulseJob(['engine_job_id' => 'engine-1']);
        $engine = $this->createMock(PublicPulseEngineClientInterface::class);

        $engine->method('mentions')->willReturn([
            'items' => [
                ['source' => 'rss', 'author' => 'Daily Nation', 'content' => 'Ruto news', 'source_url' => 'https://example.com/story'],
            ],
            'total' => 1,
        ]);
        $engine->method('tweets')->willThrowException(new \RuntimeException('tweets endpoint unavailable'));

        $result = (new PublicPulseJobDetailService($engine))->tweets($job);

        $this->assertCount(1, $result['items']);
        $this->assertSame(1, $result['total']);
    }
}
