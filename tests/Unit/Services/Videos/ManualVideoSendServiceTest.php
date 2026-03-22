<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Videos;

use App\Jobs\Whatsapp\SendVideoToWhatsappJob;
use App\Models\Video;
use App\Services\Videos\ManualVideoSendService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class ManualVideoSendServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_extracts_youtube_id_from_common_url_formats(): void
    {
        $service = $this->app->make(ManualVideoSendService::class);

        $urls = [
            'https://www.youtube.com/watch?v=dQw4w9WgXcQ' => 'dQw4w9WgXcQ',
            'https://youtu.be/dQw4w9WgXcQ' => 'dQw4w9WgXcQ',
            'https://www.youtube.com/shorts/dQw4w9WgXcQ' => 'dQw4w9WgXcQ',
            'https://www.youtube.com/embed/dQw4w9WgXcQ?start=8' => 'dQw4w9WgXcQ',
        ];

        foreach ($urls as $url => $expectedId) {
            $this->assertSame($expectedId, $service->extractYoutubeId($url));
        }
    }

    public function test_it_blocks_duplicate_by_youtube_id(): void
    {
        Queue::fake();

        Video::query()->create([
            'youtube_id' => 'dQw4w9WgXcQ',
            'title' => 'Existente',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'thumbnail' => null,
            'published_at' => now(),
            'sent_to_whatsapp' => false,
            'send_attempts' => 0,
        ]);

        $service = $this->app->make(ManualVideoSendService::class);
        $result = $service->handle('https://youtu.be/dQw4w9WgXcQ');

        $this->assertSame('duplicate', $result['status']);
        $this->assertDatabaseCount('videos', 1);
        Queue::assertNothingPushed();
    }

    public function test_it_persists_and_dispatches_on_happy_path(): void
    {
        Queue::fake();

        $service = $this->app->make(ManualVideoSendService::class);
        $result = $service->handle('https://www.youtube.com/watch?v=dQw4w9WgXcQ');

        $this->assertSame('created', $result['status']);

        $this->assertDatabaseHas('videos', [
            'youtube_id' => 'dQw4w9WgXcQ',
            'sent_to_whatsapp' => false,
            'send_attempts' => 0,
        ]);

        Queue::assertPushed(SendVideoToWhatsappJob::class, 1);
    }
}