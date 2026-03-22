<?php

declare(strict_types=1);

namespace App\Services\Whatsapp;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use App\Models\Video;

final class SendVideoMessageService
{
    public function __construct(
        private readonly EvolutionApiClientInterface $evolutionApiClient,
    ) {}

    /**
     * @return array{
     *     success: bool,
     *     status_code: int,
     *     provider_message_id: string|null,
     *     response: array<string, mixed>,
     *     error: string|null
     * }
     */
    public function handle(Video $video): array
    {
        $groupId = trim((string) config('whatsapp.destination.group_id', ''));

        if ($groupId === '') {
            return [
                'success' => false,
                'status_code' => 0,
                'provider_message_id' => null,
                'response' => [],
                'error' => 'whatsapp_group_not_configured',
            ];
        }

        $result = $this->evolutionApiClient->sendTextMessage(
            $groupId,
            $this->buildMessage($video)
        );

        return [
            'success' => (bool) ($result['success'] ?? false),
            'status_code' => (int) ($result['status_code'] ?? 0),
            'provider_message_id' => isset($result['provider_message_id']) ? (string) $result['provider_message_id'] : null,
            'response' => is_array($result['response'] ?? null) ? $result['response'] : [],
            'error' => $this->resolveError($result),
        ];
    }

    private function buildMessage(Video $video): string
    {
        $url = trim((string) $video->url);
        $title = trim((string) $video->title);

        $template = trim((string) config('whatsapp.message.template', ''));
        $fallbackTemplate = (string) config('whatsapp.message.fallback_template', "Novo video publicado\n\n{{video_url}}");

        if ($template === '' || ! str_contains($template, '{{video_url}}')) {
            $template = $fallbackTemplate;
        }

        $template = $this->decodeEscapedNewlines($template);

        $replacements = [
            '{{video_url}}' => $url,
            '{{video_title}}' => $title,
        ];

        return strtr($template, $replacements);
    }

    private function decodeEscapedNewlines(string $template): string
    {
        return str_replace(['\\r\\n', '\\n', '\\r'], ["\r\n", "\n", "\r"], $template);
    }

    /**
     * @param array<string, mixed> $result
     */
    private function resolveError(array $result): ?string
    {
        if ((bool) ($result['success'] ?? false)) {
            return null;
        }

        $responseError = data_get($result, 'response.error');

        if (is_string($responseError) && trim($responseError) !== '') {
            return trim($responseError);
        }

        return 'whatsapp_send_failed';
    }
}


