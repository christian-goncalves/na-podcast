<?php

declare(strict_types=1);

namespace Tests\Feature\Integration;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use App\Infrastructure\Youtube\Contracts\YoutubeClientInterface;
use App\Models\Video;
use App\Services\Whatsapp\SendVideoMessageService;
use App\Services\Youtube\FetchLatestVideosService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class YoutubeWhatsappContractsTest extends TestCase
{
    use RefreshDatabase;

    public function test_fetch_latest_videos_service_normalizes_payload_from_client_contract(): void
    {
        $this->app->bind(YoutubeClientInterface::class, function () {
            return new class implements YoutubeClientInterface {
                public function fetchLatestVideos(): array
                {
                    return [
                        [
                            'youtube_id' => 'contract-1',
                            'title' => 'Contract Video',
                            'url' => 'https://youtube.com/watch?v=contract-1',
                            'thumbnail' => 'https://img.youtube.com/contract-1.jpg',
                            'published_at' => '2026-03-21T09:00:00Z',
                        ],
                        [
                            'youtube_id' => '',
                            'title' => 'Invalid',
                            'url' => '',
                            'thumbnail' => null,
                            'published_at' => null,
                        ],
                    ];
                }
            };
        });

        $service = $this->app->make(FetchLatestVideosService::class);
        $result = $service->handle();

        $this->assertCount(1, $result);
        $this->assertSame('contract-1', $result[0]['youtube_id']);
        $this->assertSame('Contract Video', $result[0]['title']);
        $this->assertSame('https://youtube.com/watch?v=contract-1', $result[0]['url']);
        $this->assertSame('https://img.youtube.com/contract-1.jpg', $result[0]['thumbnail']);
        $this->assertSame('2026-03-21T09:00:00Z', $result[0]['published_at']);
    }

    public function test_send_video_message_service_returns_expected_contract_shape(): void
    {
        config(['whatsapp.destination.group_id' => '120363000000000000@g.us']);

        $this->app->bind(EvolutionApiClientInterface::class, function () {
            return new class implements EvolutionApiClientInterface {
                public function sendTextMessage(string $groupId, string $message): array
                {
                    return [
                        'success' => true,
                        'status_code' => 200,
                        'provider_message_id' => 'contract-provider-id',
                        'response' => ['delivered' => true],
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
            'youtube_id' => 'contract-send-1',
            'title' => 'Send Contract Video',
            'url' => 'https://youtube.com/watch?v=contract-send-1',
            'thumbnail' => null,
            'published_at' => now(),
        ]);

        $service = $this->app->make(SendVideoMessageService::class);
        $result = $service->handle($video);

        $this->assertArrayHasKey('success', $result);
        $this->assertArrayHasKey('status_code', $result);
        $this->assertArrayHasKey('provider_message_id', $result);
        $this->assertArrayHasKey('response', $result);
        $this->assertArrayHasKey('error', $result);

        $this->assertTrue($result['success']);
        $this->assertSame(200, $result['status_code']);
        $this->assertSame('contract-provider-id', $result['provider_message_id']);
        $this->assertSame(['delivered' => true], $result['response']);
        $this->assertNull($result['error']);
    }
}