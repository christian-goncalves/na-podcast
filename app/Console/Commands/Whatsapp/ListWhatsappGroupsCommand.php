<?php

declare(strict_types=1);

namespace App\Console\Commands\Whatsapp;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

final class ListWhatsappGroupsCommand extends Command
{
    protected $signature = 'whatsapp:list-groups {--json : Output in JSON format}';

    protected $description = 'Lists WhatsApp groups from Evolution API to help configuring WHATSAPP_GROUP_ID';

    public function __construct(
        private readonly EvolutionApiClientInterface $evolutionApiClient,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $result = $this->evolutionApiClient->listGroups();

        if (! ($result['success'] ?? false)) {
            $error = (string) ($result['error'] ?? 'whatsapp_list_groups_failed');

            Log::warning('whatsapp_list_groups_failed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'whatsapp_list_groups',
                'result' => 'error',
                'error' => $error,
                'status_code' => (int) ($result['status_code'] ?? 0),
            ]);

            $this->error("Failed to fetch groups: {$error}");

            return self::FAILURE;
        }

        $groups = is_array($result['groups'] ?? null) ? $result['groups'] : [];

        if ($this->option('json')) {
            $this->line((string) json_encode($groups, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        } else {
            if ($groups === []) {
                $this->warn('No groups found in Evolution API response.');
            } else {
                $rows = array_map(static function (array $group): array {
                    return [
                        (string) ($group['group_id'] ?? ''),
                        (string) ($group['name'] ?? ''),
                        isset($group['participants_count']) ? (string) $group['participants_count'] : '-',
                    ];
                }, $groups);

                $this->table(['group_id', 'name', 'participants_count'], $rows);
                $this->info('Use one of the group_id values above in WHATSAPP_GROUP_ID.');
            }
        }

        Log::info('whatsapp_list_groups_success', [
            'feature' => 'youtube_whatsapp_automation',
            'action' => 'whatsapp_list_groups',
            'result' => 'success',
            'groups_count' => count($groups),
        ]);

        return self::SUCCESS;
    }
}