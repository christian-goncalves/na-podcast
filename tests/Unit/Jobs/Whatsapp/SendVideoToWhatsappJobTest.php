<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs\Whatsapp;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use App\Jobs\Whatsapp\SendVideoToWhatsappJob;
use App\Models\Video;
use App\Services\Whatsapp\SendVideoMessageService;
use App\Support\Metrics\MetricsInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

final class SendVideoToWhatsappJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_marks_video_as_sent_on_success(): void
    {
        config(['whatsapp.destination.group_id' => '120363000000000000@g.us']);

        $this->app->bind(EvolutionApiClientInterface::class, function () {
            return new class implements EvolutionApiClientInterface {
                public function sendTextMessage(string $groupId, string $message): array
                {
                    return [
                        'success' => true,
                        'status_code' => 200,
                        'provider_message_id' => 'provider-123',
                        'response' => ['ok' => true],
                        'error' => null,
                    ];
                }

                public function checkConnectionState(): array
                {
                    return ['success' => true, 'status_code' => 200, 'response' => [], 'error' => null];
                }

                public function listGroups(): array
                {
                    return ['success' => true, 'status_code' => 200, 'groups' => [], 'response' => [], 'error' => null];
                }
            };
        });

        $video = Video::query()->create([
            'youtube_id' => 'job-success',
            'title' => 'Video Success',
            'url' => 'https://youtube.com/watch?v=job-success',
            'thumbnail' => null,
            'published_at' => now(),
        ]);

        $job = new SendVideoToWhatsappJob((int) $video->id);
        $job->handle(
            $this->app->make(SendVideoMessageService::class),
            $this->app->make(MetricsInterface::class)
        );

        $video->refresh();

        $this->assertTrue((bool) $video->sent_to_whatsapp);
        $this->assertNotNull($video->sent_at);
        $this->assertSame(1, (int) $video->send_attempts);
        $this->assertNull($video->last_error);
    }

    public function test_job_increments_attempt_and_stores_error_on_failure(): void
    {
        config(['whatsapp.destination.group_id' => '120363000000000000@g.us']);

        $this->app->bind(EvolutionApiClientInterface::class, function () {
            return new class implements EvolutionApiClientInterface {
                public function sendTextMessage(string $groupId, string $message): array
                {
                    return [
                        'success' => false,
                        'status_code' => 503,
                        'provider_message_id' => null,
                        'response' => ['error' => 'provider_unavailable'],
                        'error' => 'provider_unavailable',
                    ];
                }

                public function checkConnectionState(): array
                {
                    return ['success' => true, 'status_code' => 200, 'response' => [], 'error' => null];
                }

                public function listGroups(): array
                {
                    return ['success' => true, 'status_code' => 200, 'groups' => [], 'response' => [], 'error' => null];
                }
            };
        });

        $video = Video::query()->create([
            'youtube_id' => 'job-fail',
            'title' => 'Video Fail',
            'url' => 'https://youtube.com/watch?v=job-fail',
            'thumbnail' => null,
            'published_at' => now(),
        ]);

        $job = new SendVideoToWhatsappJob((int) $video->id);

        try {
            $job->handle(
                $this->app->make(SendVideoMessageService::class),
                $this->app->make(MetricsInterface::class)
            );
            $this->fail('Expected RuntimeException was not thrown.');
        } catch (RuntimeException) {
            $video->refresh();

            $this->assertFalse((bool) $video->sent_to_whatsapp);
            $this->assertSame(1, (int) $video->send_attempts);
            $this->assertSame('provider_unavailable', $video->last_error);
        }
    }
}