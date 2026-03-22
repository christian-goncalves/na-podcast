<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Youtube;

use App\Infrastructure\Youtube\YoutubeClient;
use App\Support\Metrics\MetricsInterface;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class YoutubeClientTest extends TestCase
{
    public function test_it_prefers_rss_when_rss_has_items(): void
    {
        Http::fake([
            'https://example.test/rss*' => Http::response($this->rssWithEntry('rss12345678'), 200),
            'https://www.googleapis.com/youtube/v3/search*' => Http::response(['items' => []], 200),
        ]);

        config([
            'youtube.enabled' => true,
            'youtube.source' => 'rss',
            'youtube.channel.rss_url' => 'https://example.test/rss',
            'youtube.channel.id' => 'UC123',
            'youtube.api.key' => 'key',
            'youtube.fallback.enabled' => true,
        ]);

        $metrics = new InMemoryMetrics();
        $client = new YoutubeClient($this->app->make(HttpFactory::class), $metrics);

        $result = $client->fetchLatestVideos();

        $this->assertCount(1, $result);
        $this->assertSame('rss12345678', $result[0]['youtube_id']);
        $this->assertSame([], $metrics->names);
    }

    public function test_it_falls_back_to_api_when_rss_is_empty_and_fallback_is_enabled(): void
    {
        Http::fake([
            'https://example.test/rss*' => Http::response($this->rssWithoutEntries(), 200),
            'https://www.googleapis.com/youtube/v3/search*' => Http::response([
                'items' => [[
                    'id' => ['videoId' => 'api12345678'],
                    'snippet' => [
                        'title' => 'API Video',
                        'publishedAt' => '2026-03-22T00:00:00Z',
                        'thumbnails' => ['default' => ['url' => 'https://img.test/default.jpg']],
                    ],
                ]],
            ], 200),
        ]);

        config([
            'youtube.enabled' => true,
            'youtube.source' => 'rss',
            'youtube.channel.rss_url' => 'https://example.test/rss',
            'youtube.channel.id' => 'UC123',
            'youtube.api.key' => 'key',
            'youtube.fallback.enabled' => true,
            'youtube.fallback.when_rss_empty' => true,
        ]);

        $metrics = new InMemoryMetrics();
        $client = new YoutubeClient($this->app->make(HttpFactory::class), $metrics);

        $result = $client->fetchLatestVideos();

        $this->assertCount(1, $result);
        $this->assertSame('api12345678', $result[0]['youtube_id']);
        $this->assertContains('youtube_rss_empty_count', $metrics->names);
        $this->assertContains('youtube_fallback_api_count', $metrics->names);
        $this->assertContains('youtube_fallback_api_success_count', $metrics->names);
    }

    public function test_it_falls_back_to_api_when_rss_errors_and_fallback_is_enabled(): void
    {
        Http::fake([
            'https://example.test/rss*' => Http::response('error', 500),
            'https://www.googleapis.com/youtube/v3/search*' => Http::response([
                'items' => [[
                    'id' => ['videoId' => 'apierr12345'],
                    'snippet' => [
                        'title' => 'API Video Error Path',
                        'publishedAt' => '2026-03-22T00:00:00Z',
                    ],
                ]],
            ], 200),
        ]);

        config([
            'youtube.enabled' => true,
            'youtube.source' => 'rss',
            'youtube.channel.rss_url' => 'https://example.test/rss',
            'youtube.channel.id' => 'UC123',
            'youtube.api.key' => 'key',
            'youtube.fallback.enabled' => true,
            'youtube.fallback.when_rss_error' => true,
        ]);

        $metrics = new InMemoryMetrics();
        $client = new YoutubeClient($this->app->make(HttpFactory::class), $metrics);

        $result = $client->fetchLatestVideos();

        $this->assertCount(1, $result);
        $this->assertSame('apierr12345', $result[0]['youtube_id']);
        $this->assertContains('youtube_fallback_api_count', $metrics->names);
        $this->assertContains('youtube_fallback_api_success_count', $metrics->names);
    }

    public function test_it_does_not_fallback_when_disabled(): void
    {
        Http::fake([
            'https://example.test/rss*' => Http::response($this->rssWithoutEntries(), 200),
            'https://www.googleapis.com/youtube/v3/search*' => Http::response([
                'items' => [[
                    'id' => ['videoId' => 'shouldnot123'],
                    'snippet' => ['title' => 'Should not be used'],
                ]],
            ], 200),
        ]);

        config([
            'youtube.enabled' => true,
            'youtube.source' => 'rss',
            'youtube.channel.rss_url' => 'https://example.test/rss',
            'youtube.channel.id' => 'UC123',
            'youtube.api.key' => 'key',
            'youtube.fallback.enabled' => false,
        ]);

        $metrics = new InMemoryMetrics();
        $client = new YoutubeClient($this->app->make(HttpFactory::class), $metrics);

        $result = $client->fetchLatestVideos();

        $this->assertSame([], $result);
        $this->assertContains('youtube_rss_empty_count', $metrics->names);
        $this->assertNotContains('youtube_fallback_api_count', $metrics->names);
    }

    private function rssWithEntry(string $videoId): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">
  <entry>
    <yt:videoId>{$videoId}</yt:videoId>
    <title>RSS Video</title>
    <link rel="alternate" href="https://www.youtube.com/watch?v={$videoId}"/>
    <published>2026-03-22T00:00:00+00:00</published>
  </entry>
</feed>
XML;
    }

    private function rssWithoutEntries(): string
    {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<feed xmlns:yt="http://www.youtube.com/xml/schemas/2015" xmlns="http://www.w3.org/2005/Atom">
  <title>Empty Feed</title>
</feed>
XML;
    }
}

final class InMemoryMetrics implements MetricsInterface
{
    /** @var array<int, string> */
    public array $names = [];

    public function increment(string $name, int $value = 1, array $context = []): void
    {
        $this->names[] = $name;
    }

    public function timing(string $name, int $milliseconds, array $context = []): void
    {
        // not used in this test
    }
}