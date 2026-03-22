<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Automation;

use App\Jobs\Whatsapp\SendVideoToWhatsappJob;
use App\Models\Video;
use App\Services\Automation\DispatchPendingVideosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class DispatchPendingVideosServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_dispatches_only_one_most_recent_pending_video_per_cycle(): void
    {
        Queue::fake();

        config(['whatsapp.retries.max_attempts' => 3]);

        $older = Video::query()->create([
            'youtube_id' => 'older1234567',
            'title' => 'Older',
            'url' => 'https://youtube.com/watch?v=older1234567',
            'thumbnail' => null,
            'published_at' => now()->subHour(),
            'sent_to_whatsapp' => false,
            'send_attempts' => 0,
        ]);

        $newer = Video::query()->create([
            'youtube_id' => 'newer1234567',
            'title' => 'Newer',
            'url' => 'https://youtube.com/watch?v=newer1234567',
            'thumbnail' => null,
            'published_at' => now(),
            'sent_to_whatsapp' => false,
            'send_attempts' => 0,
        ]);

        $service = $this->app->make(DispatchPendingVideosService::class);
        $result = $service->handle();

        $this->assertSame(1, $result['selected']);
        $this->assertSame(1, $result['dispatched']);
        $this->assertSame([(int) $newer->id], $result['video_ids']);

        Queue::assertPushed(SendVideoToWhatsappJob::class, function (SendVideoToWhatsappJob $job) use ($newer) {
            return $job->videoId === (int) $newer->id;
        });

        Queue::assertPushed(SendVideoToWhatsappJob::class, 1);

        $this->assertNotSame((int) $older->id, $result['video_ids'][0]);
    }

    public function test_it_dispatches_none_when_there_is_no_pending_video(): void
    {
        Queue::fake();

        Video::query()->create([
            'youtube_id' => 'sent12345678',
            'title' => 'Sent',
            'url' => 'https://youtube.com/watch?v=sent12345678',
            'thumbnail' => null,
            'published_at' => now(),
            'sent_to_whatsapp' => true,
            'send_attempts' => 1,
            'sent_at' => now(),
        ]);

        $service = $this->app->make(DispatchPendingVideosService::class);
        $result = $service->handle();

        $this->assertSame(0, $result['selected']);
        $this->assertSame(0, $result['dispatched']);
        $this->assertSame([], $result['video_ids']);

        Queue::assertNothingPushed();
    }
}