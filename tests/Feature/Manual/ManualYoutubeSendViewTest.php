<?php

declare(strict_types=1);

namespace Tests\Feature\Manual;

use App\Jobs\Whatsapp\SendVideoToWhatsappJob;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class ManualYoutubeSendViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_renders_manual_send_view(): void
    {
        $response = $this->get(route('manual.youtube.index'));

        $response
            ->assertOk()
            ->assertSee('Envio Manual YouTube para WhatsApp')
            ->assertSee('Salvar e Enviar');
    }

    public function test_it_creates_video_and_dispatches_job_for_valid_url(): void
    {
        Queue::fake();

        $response = $this->post(route('manual.youtube.store'), [
            'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
        ]);

        $response
            ->assertRedirect(route('manual.youtube.index'))
            ->assertSessionHas('status_type', 'success');

        $this->assertDatabaseHas('videos', [
            'youtube_id' => 'dQw4w9WgXcQ',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'sent_to_whatsapp' => false,
        ]);

        Queue::assertPushed(SendVideoToWhatsappJob::class, 1);
    }

    public function test_it_blocks_duplicate_and_does_not_dispatch_again(): void
    {
        Queue::fake();

        Video::query()->create([
            'youtube_id' => 'dQw4w9WgXcQ',
            'title' => 'Video existente',
            'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'thumbnail' => null,
            'published_at' => now(),
            'sent_to_whatsapp' => false,
            'send_attempts' => 0,
        ]);

        $response = $this->post(route('manual.youtube.store'), [
            'youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
        ]);

        $response
            ->assertRedirect(route('manual.youtube.index'))
            ->assertSessionHas('status_type', 'warning');

        $this->assertDatabaseCount('videos', 1);
        Queue::assertNothingPushed();
    }

    public function test_it_returns_validation_error_for_invalid_url(): void
    {
        Queue::fake();

        $response = $this->from(route('manual.youtube.index'))->post(route('manual.youtube.store'), [
            'youtube_url' => 'https://example.com/video',
        ]);

        $response
            ->assertRedirect(route('manual.youtube.index'))
            ->assertSessionHasErrors('youtube_url');

        $this->assertDatabaseCount('videos', 0);
        Queue::assertNothingPushed();
    }
}