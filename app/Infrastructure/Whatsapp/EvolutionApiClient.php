<?php

declare(strict_types=1);

namespace App\Infrastructure\Whatsapp;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use Illuminate\Http\Client\Factory as HttpFactory;
use Throwable;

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
                'error' => 'whatsapp_integration_disabled',
            ];
        }

        $baseConfigError = $this->validateBaseConfiguration();

        if ($baseConfigError !== null) {
            return [
                'success' => false,
                'status_code' => 0,
                'provider_message_id' => null,
                'response' => ['error' => $baseConfigError],
                'error' => $baseConfigError,
            ];
        }

        $url = $this->buildEndpointUrl((string) config('whatsapp.evolution.endpoints.send_text', '/message/sendText/{instance}'));

        try {
            $response = $this->http
                ->timeout($this->timeoutSeconds())
                ->acceptJson()
                ->withHeaders([
                    'apikey' => (string) config('whatsapp.evolution.token', ''),
                ])
                ->post($url, [
                    'number' => $groupId,
                    'text' => $message,
                ]);
        } catch (Throwable $e) {
            return [
                'success' => false,
                'status_code' => 0,
                'provider_message_id' => null,
                'response' => ['error' => $e->getMessage()],
                'error' => 'whatsapp_connection_failed',
            ];
        }

        $payload = $this->normalizePayload($response->json());

        return [
            'success' => $response->successful(),
            'status_code' => $response->status(),
            'provider_message_id' => data_get($payload, 'key.id') ?? data_get($payload, 'id'),
            'response' => $payload,
            'error' => $this->resolveError($response->successful(), $payload),
        ];
    }

    public function checkConnectionState(): array
    {
        $baseConfigError = $this->validateBaseConfiguration();

        if ($baseConfigError !== null) {
            return [
                'success' => false,
                'status_code' => 0,
                'response' => ['error' => $baseConfigError],
                'error' => $baseConfigError,
            ];
        }

        $url = $this->buildEndpointUrl((string) config('whatsapp.evolution.endpoints.connection_state', '/instance/connectionState/{instance}'));

        try {
            $response = $this->http
                ->timeout($this->timeoutSeconds())
                ->acceptJson()
                ->withHeaders([
                    'apikey' => (string) config('whatsapp.evolution.token', ''),
                ])
                ->get($url);
        } catch (Throwable $e) {
            return [
                'success' => false,
                'status_code' => 0,
                'response' => ['error' => $e->getMessage()],
                'error' => 'whatsapp_connection_failed',
            ];
        }

        $payload = $this->normalizePayload($response->json());

        return [
            'success' => $response->successful(),
            'status_code' => $response->status(),
            'response' => $payload,
            'error' => $this->resolveError($response->successful(), $payload),
        ];
    }

    public function listGroups(): array
    {
        $baseConfigError = $this->validateBaseConfiguration();

        if ($baseConfigError !== null) {
            return [
                'success' => false,
                'status_code' => 0,
                'groups' => [],
                'response' => ['error' => $baseConfigError],
                'error' => $baseConfigError,
            ];
        }

        $endpoint = $this->ensureListGroupsQuery(
            (string) config('whatsapp.evolution.endpoints.list_groups', '/group/fetchAllGroups/{instance}')
        );
        $url = $this->buildEndpointUrl($endpoint);

        try {
            $response = $this->http
                ->timeout($this->timeoutSeconds())
                ->acceptJson()
                ->withHeaders([
                    'apikey' => (string) config('whatsapp.evolution.token', ''),
                ])
                ->get($url);
        } catch (Throwable $e) {
            return [
                'success' => false,
                'status_code' => 0,
                'groups' => [],
                'response' => ['error' => $e->getMessage()],
                'error' => 'whatsapp_connection_failed',
            ];
        }

        $payload = $this->normalizePayload($response->json());

        return [
            'success' => $response->successful(),
            'status_code' => $response->status(),
            'groups' => $response->successful() ? $this->normalizeGroups($payload) : [],
            'response' => $payload,
            'error' => $this->resolveError($response->successful(), $payload),
        ];
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<int, array{group_id: string, name: string|null, participants_count: int|null}>
     */
    private function normalizeGroups(array $payload): array
    {
        $candidates = [];

        $direct = $payload;

        if (array_is_list($direct)) {
            $candidates = $direct;
        } elseif (is_array($payload['groups'] ?? null)) {
            $candidates = is_array($payload['groups']) ? $payload['groups'] : [];
        } elseif (is_array(data_get($payload, 'response', null))) {
            $response = data_get($payload, 'response');
            if (is_array($response) && array_is_list($response)) {
                $candidates = $response;
            }
        }

        $normalized = [];

        foreach ($candidates as $group) {
            if (! is_array($group)) {
                continue;
            }

            $groupId = trim((string) ($group['id'] ?? $group['groupId'] ?? $group['jid'] ?? ''));

            if ($groupId === '') {
                continue;
            }

            $participants = $group['participants'] ?? null;
            $participantsCount = is_array($participants) ? count($participants) : null;

            $normalized[] = [
                'group_id' => $groupId,
                'name' => $this->normalizeNullableString($group['subject'] ?? $group['name'] ?? null),
                'participants_count' => $participantsCount,
            ];
        }

        return $normalized;
    }

    private function validateBaseConfiguration(): ?string
    {
        if (! (bool) config('whatsapp.enabled', true)) {
            return 'whatsapp_integration_disabled';
        }

        $baseUrl = trim((string) config('whatsapp.evolution.base_url', ''));
        $instance = trim((string) config('whatsapp.evolution.instance', ''));
        $token = trim((string) config('whatsapp.evolution.token', ''));

        if ($baseUrl === '' || $instance === '' || $token === '') {
            return 'whatsapp_evolution_not_configured';
        }

        return null;
    }

    private function timeoutSeconds(): int
    {
        $timeoutMs = (int) config('whatsapp.timeouts.upstream_ms', 1200);

        return max(1, (int) ceil($timeoutMs / 1000));
    }

    /**
     * @param mixed $payload
     * @return array<string, mixed>
     */
    private function normalizePayload(mixed $payload): array
    {
        return is_array($payload) ? $payload : [];
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function resolveError(bool $successful, array $payload): ?string
    {
        if ($successful) {
            return null;
        }

        $responseError = data_get($payload, 'error') ?? data_get($payload, 'message') ?? data_get($payload, 'response.error');

        if (is_string($responseError) && trim($responseError) !== '') {
            return trim($responseError);
        }

        return 'whatsapp_request_failed';
    }

    private function buildEndpointUrl(string $endpointTemplate): string
    {
        $baseUrl = rtrim((string) config('whatsapp.evolution.base_url', ''), '/');
        $instance = rawurlencode((string) config('whatsapp.evolution.instance', ''));
        $path = str_replace('{instance}', $instance, trim($endpointTemplate));

        if ($path === '') {
            return $baseUrl;
        }

        if (! str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        return $baseUrl . $path;
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
    private function ensureListGroupsQuery(string $endpointTemplate): string
    {
        if (! str_contains($endpointTemplate, 'fetchAllGroups')) {
            return $endpointTemplate;
        }

        if (str_contains($endpointTemplate, 'getParticipants=')) {
            return $endpointTemplate;
        }

        $separator = str_contains($endpointTemplate, '?') ? '&' : '?';

        return $endpointTemplate . $separator . 'getParticipants=false';
    }
}




