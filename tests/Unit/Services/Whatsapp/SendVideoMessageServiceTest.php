<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Whatsapp;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use App\Models\Video;
use App\Services\Whatsapp\SendVideoMessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SendVideoMessageServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_builds_message_from_valid_template_with_video_url_placeholder(): void
    {
        config([
            'whatsapp.destination.group_id' => '120363000000000000@g.us',
            'whatsapp.message.template' => "Canal NA Podcast\nAssista agora:\n{{video_url}}",
        ]);

        $captured = [];

        $this->app->bind(EvolutionApiClientInterface::class, function () use (&$captured) {
            return new class($captured) implements EvolutionApiClientInterface {
                /** @var array<string, string> */
                private array $captured;

                /** @param array<string, string> $captured */
                public function __construct(array &$captured)
                {
                    $this->captured = &$captured;
                }

                public function sendTextMessage(string $groupId, string $message): array
                {
                    $this->captured['group_id'] = $groupId;
                    $this->captured['message'] = $message;

                    return [
                        'success' => true,
                        'status_code' => 200,
                        'provider_message_id' => 'msg-1',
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
            'youtube_id' => 'templ1234567',
            'title' => 'Nao deve entrar no template',
            'url' => 'https://www.youtube.com/watch?v=templ1234567',
            'thumbnail' => null,
            'published_at' => now(),
        ]);

        $service = $this->app->make(SendVideoMessageService::class);
        $result = $service->handle($video);

        $this->assertTrue($result['success']);
        $this->assertSame('120363000000000000@g.us', $captured['group_id']);
        $this->assertSame("Canal NA Podcast\nAssista agora:\nhttps://www.youtube.com/watch?v=templ1234567", $captured['message']);
    }

    public function test_it_uses_fallback_template_when_template_is_missing_placeholder(): void
    {
        config([
            'whatsapp.destination.group_id' => '120363000000000000@g.us',
            'whatsapp.message.template' => 'Texto sem placeholder',
            'whatsapp.message.fallback_template' => "Fallback oficial\n{{video_url}}",
        ]);

        $captured = [];

        $this->app->bind(EvolutionApiClientInterface::class, function () use (&$captured) {
            return new class($captured) implements EvolutionApiClientInterface {
                /** @var array<string, string> */
                private array $captured;

                /** @param array<string, string> $captured */
                public function __construct(array &$captured)
                {
                    $this->captured = &$captured;
                }

                public function sendTextMessage(string $groupId, string $message): array
                {
                    $this->captured['group_id'] = $groupId;
                    $this->captured['message'] = $message;

                    return [
                        'success' => true,
                        'status_code' => 200,
                        'provider_message_id' => 'msg-2',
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
            'youtube_id' => 'fallb123456',
            'title' => 'Titulo irrelevante',
            'url' => 'https://www.youtube.com/watch?v=fallb123456',
            'thumbnail' => null,
            'published_at' => now(),
        ]);

        $service = $this->app->make(SendVideoMessageService::class);
        $result = $service->handle($video);

        $this->assertTrue($result['success']);
        $this->assertSame("Fallback oficial\nhttps://www.youtube.com/watch?v=fallb123456", $captured['message']);
    }
    public function test_it_decodes_escaped_newlines_from_env_template(): void
    {
        config([
            'whatsapp.destination.group_id' => '120363000000000000@g.us',
            'whatsapp.message.template' => 'Linha 1\\nLinha 2\\n{{video_url}}',
        ]);

        $captured = [];

        $this->app->bind(EvolutionApiClientInterface::class, function () use (&$captured) {
            return new class($captured) implements EvolutionApiClientInterface {
                /** @var array<string, string> */
                private array $captured;

                /** @param array<string, string> $captured */
                public function __construct(array &$captured)
                {
                    $this->captured = &$captured;
                }

                public function sendTextMessage(string $groupId, string $message): array
                {
                    $this->captured['group_id'] = $groupId;
                    $this->captured['message'] = $message;

                    return [
                        'success' => true,
                        'status_code' => 200,
                        'provider_message_id' => 'msg-3',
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
            'youtube_id' => 'escap123456',
            'title' => 'Titulo irrelevante',
            'url' => 'https://www.youtube.com/watch?v=escap123456',
            'thumbnail' => null,
            'published_at' => now(),
        ]);

        $service = $this->app->make(SendVideoMessageService::class);
        $result = $service->handle($video);

        $this->assertTrue($result['success']);
        $this->assertSame("Linha 1\nLinha 2\nhttps://www.youtube.com/watch?v=escap123456", $captured['message']);
    }
}

