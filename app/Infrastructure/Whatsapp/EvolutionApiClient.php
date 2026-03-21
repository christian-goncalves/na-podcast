<?php

declare(strict_types=1);

namespace App\Infrastructure\Whatsapp;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use Illuminate\Http\Client\Factory as HttpFactory;

final class EvolutionApiClient implements EvolutionApiClientInterface
{
    public function __construct(
        private readonly HttpFactory $http,
    ) {}

    public function sendTextMessage(string $groupId, string $message): array
    {
        if (! (bool) config('whatsapp.enabled', true)) {
            return [
                'success' => false,
                'status_code' => 0,
                'provider_message_id' => null,
                'response' => ['error' => 'whatsapp_integration_disabled'],
            ];
        }

        $baseUrl = (string) config('whatsapp.evolution.base_url', '');
        $instance = (string) config('whatsapp.evolution.instance', '');
        $token = (string) config('whatsapp.evolution.token', '');

        if ($baseUrl === '' || $instance === '' || $token === '') {
            return [
                'success' => false,
                'status_code' => 0,
                'provider_message_id' => null,
                'response' => ['error' => 'whatsapp_evolution_not_configured'],
            ];
        }

        $url = rtrim($baseUrl, '/') . '/message/sendText/' . rawurlencode($instance);
        $response = $this->http
            ->timeout($this->timeoutSeconds())
            ->acceptJson()
            ->withToken($token)
            ->post($url, [
                'number' => $groupId,
                'text' => $message,
            ]);

        $payload = $response->json();
        $payload = is_array($payload) ? $payload : [];

        return [
            'success' => $response->successful(),
            'status_code' => $response->status(),
            'provider_message_id' => data_get($payload, 'key.id') ?? data_get($payload, 'id'),
            'response' => $payload,
        ];
    }

    private function timeoutSeconds(): int
    {
        $timeoutMs = (int) config('whatsapp.timeouts.upstream_ms', 1200);

        return max(1, (int) ceil($timeoutMs / 1000));
    }
}
