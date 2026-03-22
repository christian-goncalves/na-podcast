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
     *     response: array<string, mixed>,
     *     error: string|null
     * }
     */
    public function sendTextMessage(string $groupId, string $message): array;

    /**
     * @return array{
     *     success: bool,
     *     status_code: int,
     *     response: array<string, mixed>,
     *     error: string|null
     * }
     */
    public function checkConnectionState(): array;

    /**
     * @return array{
     *     success: bool,
     *     status_code: int,
     *     groups: array<int, array{
     *         group_id: string,
     *         name: string|null,
     *         participants_count: int|null
     *     }>,
     *     response: array<string, mixed>,
     *     error: string|null
     * }
     */
    public function listGroups(): array;
}