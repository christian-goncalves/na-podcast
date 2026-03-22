<?php

declare(strict_types=1);

namespace Tests\Feature\Whatsapp;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

final class WhatsappCommandsTest extends TestCase
{
    use RefreshDatabase;

    public function test_list_groups_command_prints_group_ids(): void
    {
        $this->app->bind(EvolutionApiClientInterface::class, function () {
            return new class implements EvolutionApiClientInterface {
                public function sendTextMessage(string $groupId, string $message): array
                {
                    return ['success' => true, 'status_code' => 200, 'provider_message_id' => 'id', 'response' => [], 'error' => null];
                }

                public function checkConnectionState(): array
                {
                    return ['success' => true, 'status_code' => 200, 'response' => ['state' => 'open'], 'error' => null];
                }

                public function listGroups(): array
                {
                    return [
                        'success' => true,
                        'status_code' => 200,
                        'groups' => [[
                            'group_id' => '120363000000000000@g.us',
                            'name' => 'Grupo Teste',
                            'participants_count' => 10,
                        ]],
                        'response' => [],
                        'error' => null,
                    ];
                }
            };
        });

        $exit = Artisan::call('whatsapp:list-groups');
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('120363000000000000@g.us', $output);
        $this->assertStringContainsString('Grupo Teste', $output);
    }

    public function test_diagnose_command_reports_pass_fail_checklist(): void
    {
        config([
            'whatsapp.enabled' => true,
            'whatsapp.evolution.base_url' => 'https://evolution.test',
            'whatsapp.evolution.instance' => 'na-podcast',
            'whatsapp.evolution.token' => 'token',
            'whatsapp.destination.group_id' => '120363000000000000@g.us',
        ]);

        $this->app->bind(EvolutionApiClientInterface::class, function () {
            return new class implements EvolutionApiClientInterface {
                public function sendTextMessage(string $groupId, string $message): array
                {
                    return ['success' => true, 'status_code' => 200, 'provider_message_id' => 'id', 'response' => [], 'error' => null];
                }

                public function checkConnectionState(): array
                {
                    return ['success' => true, 'status_code' => 200, 'response' => ['state' => 'open'], 'error' => null];
                }

                public function listGroups(): array
                {
                    return [
                        'success' => true,
                        'status_code' => 200,
                        'groups' => [[
                            'group_id' => '120363000000000000@g.us',
                            'name' => 'Grupo Teste',
                            'participants_count' => 5,
                        ]],
                        'response' => [],
                        'error' => null,
                    ];
                }
            };
        });

        $exit = Artisan::call('whatsapp:diagnose --send-test');
        $output = Artisan::output();

        $this->assertSame(0, $exit);
        $this->assertStringContainsString('[PASS] config_base', $output);
        $this->assertStringContainsString('[PASS] connection_state', $output);
        $this->assertStringContainsString('[PASS] list_groups', $output);
        $this->assertStringContainsString('[PASS] send_test_message', $output);
    }
}