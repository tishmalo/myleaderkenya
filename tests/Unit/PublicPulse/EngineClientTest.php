<?php

namespace Tests\Unit\PublicPulse;

use App\Services\PublicPulse\PublicPulseEngineClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EngineClientTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.pulse_engine.base_url' => 'https://engine.test',
            'services.pulse_engine.api_key' => 'test-key',
        ]);
    }

    public function test_tweets_request_omits_the_unsupported_source_filter(): void
    {
        Http::fake(['*' => Http::response(['items' => [], 'total' => 0])]);

        (new PublicPulseEngineClient())->tweets('ps_1', [
            'page' => 1,
            'page_size' => 25,
            'sentiment' => 'positive',
            'source' => 'x',
        ]);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://engine.test/pulse/jobs/ps_1/tweets?page=1&page_size=25&sentiment=positive'
                && $request->hasHeader('X-Api-Key', 'test-key');
        });
    }

    public function test_mentions_request_keeps_the_source_filter(): void
    {
        Http::fake(['*' => Http::response(['items' => [], 'total' => 0])]);

        (new PublicPulseEngineClient())->mentions('ps_1', ['source' => 'youtube']);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://engine.test/pulse/jobs/ps_1/mentions?source=youtube');
    }
}
