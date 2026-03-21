<?php

declare(strict_types=1);

namespace App\Infrastructure\Whatsapp\Contracts;

interface EvolutionApiClientInterface
{
    /**
     * @return array{
     *     success: bool,
     *     status_code: int,
     *     provider_message_id: string|null,
     *     response: array<string, mixed>
     * }
     */
    public function sendTextMessage(string $groupId, string $message): array;
}
