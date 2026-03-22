<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Videos;

use App\Models\Video;
use App\Services\Videos\RegisterNewVideosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RegisterNewVideosServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_only_new_videos_by_youtube_id(): void
    {
        Video::query()->create([
            'youtube_id' => 'dup-1',
            'title' => 'Existing Video',
            'url' => 'https://youtube.com/watch?v=dup-1',
            'thumbnail' => null,
            'published_at' => now(),
        ]);

        $service = $this->app->make(RegisterNewVideosService::class);

        $result = $service->handle([
            [
                'youtube_id' => 'dup-1',
                'title' => 'Duplicate',
                'url' => 'https://youtube.com/watch?v=dup-1',
                'thumbnail' => null,
                'published_at' => '2026-03-21T12:00:00Z',
            ],
            [
                'youtube_id' => 'new-1',
                'title' => 'New Video',
                'url' => 'https://youtube.com/watch?v=new-1',
                'thumbnail' => null,
                'published_at' => '2026-03-21T12:05:00Z',
            ],
            [
                'youtube_id' => '',
                'title' => 'Invalid',
                'url' => 'https://youtube.com/watch?v=invalid',
                'thumbnail' => null,
                'published_at' => null,
            ],
        ]);

        $this->assertSame(1, $result['created']);
        $this->assertSame(2, $result['skipped']);
        $this->assertCount(1, $result['created_ids']);

        $this->assertDatabaseCount('videos', 2);
        $this->assertDatabaseHas('videos', [
            'youtube_id' => 'new-1',
            'title' => 'New Video',
        ]);
    }
}
