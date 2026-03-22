<?php

declare(strict_types=1);

namespace Tests\Feature\Youtube;

use App\Infrastructure\Youtube\Contracts\YoutubeClientInterface;
use App\Jobs\Whatsapp\SendVideoToWhatsappJob;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class CheckYoutubeChannelCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_considers_only_most_recent_video_and_dispatches_one_job(): void
    {
        Queue::fake();

        $this->app->bind(YoutubeClientInterface::class, function () {
            return new class implements YoutubeClientInterface {
                public function fetchLatestVideos(): array
                {
                    return [
                        [
                            'youtube_id' => 'yt-latest-1',
                            'title' => 'Latest Video',
                            'url' => 'https://youtube.com/watch?v=yt-latest-1',
                            'thumbnail' => null,
                            'published_at' => '2026-03-22T00:01:00Z',
                        ],
                        [
                            'youtube_id' => 'yt-older-1',
                            'title' => 'Older Video',
                            'url' => 'https://youtube.com/watch?v=yt-older-1',
                            'thumbnail' => null,
                            'published_at' => '2026-03-21T23:00:00Z',
                        ],
                    ];
                }
            };
        });

        $exitCode = Artisan::call('youtube:check-channel');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('fetched=1, created=1, skipped=0, dispatched=1', $output);

        $this->assertDatabaseHas('videos', [
            'youtube_id' => 'yt-latest-1',
            'title' => 'Latest Video',
            'sent_to_whatsapp' => false,
        ]);

        $this->assertDatabaseMissing('videos', [
            'youtube_id' => 'yt-older-1',
        ]);

        Queue::assertPushed(SendVideoToWhatsappJob::class, 1);
    }

    public function test_command_returns_no_action_when_latest_video_is_same_as_last_known(): void
    {
        Queue::fake();

        Video::query()->create([
            'youtube_id' => 'same-latest-1',
            'title' => 'Already Known',
            'url' => 'https://youtube.com/watch?v=same-latest-1',
            'thumbnail' => null,
            'published_at' => '2026-03-22T00:01:00Z',
            'sent_to_whatsapp' => true,
            'sent_at' => now(),
            'send_attempts' => 1,
        ]);

        $this->app->bind(YoutubeClientInterface::class, function () {
            return new class implements YoutubeClientInterface {
                public function fetchLatestVideos(): array
                {
                    return [[
                        'youtube_id' => 'same-latest-1',
                        'title' => 'Already Known',
                        'url' => 'https://youtube.com/watch?v=same-latest-1',
                        'thumbnail' => null,
                        'published_at' => '2026-03-22T00:01:00Z',
                    ]];
                }
            };
        });

        $exitCode = Artisan::call('youtube:check-channel');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('fetched=1, created=0, skipped=1, dispatched=0', $output);
        $this->assertDatabaseCount('videos', 1);
        Queue::assertNothingPushed();
    }

    public function test_command_creates_on_first_run_when_database_is_empty(): void
    {
        Queue::fake();

        $this->app->bind(YoutubeClientInterface::class, function () {
            return new class implements YoutubeClientInterface {
                public function fetchLatestVideos(): array
                {
                    return [[
                        'youtube_id' => 'first-run-1',
                        'title' => 'First Run Video',
                        'url' => 'https://youtube.com/watch?v=first-run-1',
                        'thumbnail' => null,
                        'published_at' => '2026-03-22T00:01:00Z',
                    ]];
                }
            };
        });

        $exitCode = Artisan::call('youtube:check-channel');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('fetched=1, created=1, skipped=0, dispatched=1', $output);
        $this->assertDatabaseHas('videos', ['youtube_id' => 'first-run-1']);
        Queue::assertPushed(SendVideoToWhatsappJob::class, 1);
    }

    public function test_command_uses_api_fallback_when_rss_is_empty(): void
    {
        Queue::fake();
        Http::fake([
            'https://example.test/rss*' => Http::response('<?xml version="1.0" encoding="UTF-8"?><feed xmlns="http://www.w3.org/2005/Atom"></feed>', 200),
            'https://www.googleapis.com/youtube/v3/search*' => Http::response([
                'items' => [[
                    'id' => ['videoId' => 'fallback-yt-1'],
                    'snippet' => [
                        'title' => 'Fallback Video',
                        'publishedAt' => '2026-03-22T00:00:00Z',
                        'thumbnails' => ['default' => ['url' => 'https://img.test/fallback.jpg']],
                    ],
                ]],
            ], 200),
        ]);

        config([
            'youtube.enabled' => true,
            'youtube.source' => 'rss',
            'youtube.channel.rss_url' => 'https://example.test/rss',
            'youtube.channel.id' => 'UCfallback',
            'youtube.api.key' => 'api-key',
            'youtube.fallback.enabled' => true,
            'youtube.fallback.when_rss_empty' => true,
        ]);

        $exitCode = Artisan::call('youtube:check-channel');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('fetched=1, created=1, skipped=0, dispatched=1', $output);

        $this->assertDatabaseHas('videos', [
            'youtube_id' => 'fallback-yt-1',
            'title' => 'Fallback Video',
        ]);

        Queue::assertPushed(SendVideoToWhatsappJob::class, 1);
    }

    public function test_command_returns_zero_created_when_rss_and_api_are_empty(): void
    {
        Queue::fake();
        Http::fake([
            'https://example.test/rss*' => Http::response('<?xml version="1.0" encoding="UTF-8"?><feed xmlns="http://www.w3.org/2005/Atom"></feed>', 200),
            'https://www.googleapis.com/youtube/v3/search*' => Http::response(['items' => []], 200),
        ]);

        config([
            'youtube.enabled' => true,
            'youtube.source' => 'rss',
            'youtube.channel.rss_url' => 'https://example.test/rss',
            'youtube.channel.id' => 'UCempty',
            'youtube.api.key' => 'api-key',
            'youtube.fallback.enabled' => true,
            'youtube.fallback.when_rss_empty' => true,
        ]);

        $exitCode = Artisan::call('youtube:check-channel');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('fetched=0, created=0, skipped=0, dispatched=0', $output);
        $this->assertDatabaseCount('videos', 0);
        Queue::assertNothingPushed();
    }

    public function test_schedule_list_contains_check_channel_command(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertStringContainsString('youtube:check-channel', $output);
    }
}
