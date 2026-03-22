<?php

declare(strict_types=1);

namespace App\Console\Commands\Whatsapp;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

final class DiagnoseWhatsappCommand extends Command
{
    protected $signature = 'whatsapp:diagnose {--send-test : Sends a test message to WHATSAPP_GROUP_ID} {--test-message= : Custom test message}';

    protected $description = 'Runs WhatsApp/Evolution diagnostics (config, connectivity, groups, optional test message)';

    public function __construct(
        private readonly EvolutionApiClientInterface $evolutionApiClient,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $startedAt = microtime(true);

        Log::info('whatsapp_diagnose_start', [
            'feature' => 'youtube_whatsapp_automation',
            'action' => 'whatsapp_diagnose',
            'result' => 'started',
            'send_test' => (bool) $this->option('send-test'),
        ]);

        $steps = [];

        $steps[] = $this->evaluateStep('config_base', $this->validateBaseConfiguration());
        $steps[] = $this->evaluateStep('config_group', $this->validateGroupConfiguration());

        $connection = $this->evolutionApiClient->checkConnectionState();
        $steps[] = $this->evaluateStep('connection_state', [
            'passed' => (bool) ($connection['success'] ?? false),
            'message' => $this->describeClientError($connection),
            'status_code' => (int) ($connection['status_code'] ?? 0),
        ]);

        $groups = $this->evolutionApiClient->listGroups();
        $groupsCount = is_array($groups['groups'] ?? null) ? count($groups['groups']) : 0;

        $steps[] = $this->evaluateStep('list_groups', [
            'passed' => (bool) ($groups['success'] ?? false),
            'message' => $this->describeClientError($groups),
            'status_code' => (int) ($groups['status_code'] ?? 0),
            'extra' => $groupsCount > 0 ? "groups_count={$groupsCount}" : null,
        ]);

        if ((bool) $this->option('send-test')) {
            $groupId = trim((string) config('whatsapp.destination.group_id', ''));
            $message = $this->buildTestMessage();

            $send = $groupId === ''
                ? [
                    'success' => false,
                    'status_code' => 0,
                    'error' => 'whatsapp_group_not_configured',
                ]
                : $this->evolutionApiClient->sendTextMessage($groupId, $message);

            $passed = (bool) ($send['success'] ?? false);

            Log::{$passed ? 'info' : 'warning'}($passed ? 'whatsapp_test_message_success' : 'whatsapp_test_message_failed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'whatsapp_diagnose',
                'result' => $passed ? 'success' : 'error',
                'status_code' => (int) ($send['status_code'] ?? 0),
                'error' => $send['error'] ?? null,
                'response_error' => data_get($send, 'response.error'),
                'response_message' => data_get($send, 'response.message'),
            ]);

            $steps[] = $this->evaluateStep('send_test_message', [
                'passed' => $passed,
                'message' => $this->describeClientError($send),
                'status_code' => (int) ($send['status_code'] ?? 0),
            ]);
        }

        $allPassed = true;

        foreach ($steps as $step) {
            $passed = (bool) ($step['passed'] ?? false);
            $allPassed = $allPassed && $passed;

            $label = $passed ? 'PASS' : 'FAIL';
            $statusCode = (int) ($step['status_code'] ?? 0);
            $message = (string) ($step['message'] ?? '');
            $extra = isset($step['extra']) && is_string($step['extra']) && $step['extra'] !== '' ? ' | ' . $step['extra'] : '';

            $this->line("[{$label}] {$step['name']} | status={$statusCode}{$extra} | {$message}");

            Log::info('whatsapp_diagnose_step_result', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'whatsapp_diagnose',
                'result' => $passed ? 'success' : 'error',
                'step' => $step['name'],
                'status_code' => $statusCode,
                'message' => $message,
                'extra' => $step['extra'] ?? null,
            ]);
        }

        $elapsedMs = (int) ((microtime(true) - $startedAt) * 1000);
        $this->line("diagnose_duration_ms={$elapsedMs}");

        return $allPassed ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @param array{passed: bool, message: string, status_code?: int, extra?: string|null} $payload
     * @return array{name: string, passed: bool, message: string, status_code: int, extra: string|null}
     */
    private function evaluateStep(string $name, array $payload): array
    {
        return [
            'name' => $name,
            'passed' => (bool) ($payload['passed'] ?? false),
            'message' => (string) ($payload['message'] ?? ''),
            'status_code' => (int) ($payload['status_code'] ?? 0),
            'extra' => isset($payload['extra']) && is_string($payload['extra']) ? $payload['extra'] : null,
        ];
    }

    /**
     * @return array{passed: bool, message: string, status_code: int}
     */
    private function validateBaseConfiguration(): array
    {
        $baseUrl = trim((string) config('whatsapp.evolution.base_url', ''));
        $instance = trim((string) config('whatsapp.evolution.instance', ''));
        $token = trim((string) config('whatsapp.evolution.token', ''));

        if ($baseUrl === '' || $instance === '' || $token === '') {
            return [
                'passed' => false,
                'message' => 'missing_whatsapp_base_configuration',
                'status_code' => 0,
            ];
        }

        return [
            'passed' => true,
            'message' => 'ok',
            'status_code' => 0,
        ];
    }

    /**
     * @return array{passed: bool, message: string, status_code: int}
     */
    private function validateGroupConfiguration(): array
    {
        $groupId = trim((string) config('whatsapp.destination.group_id', ''));

        if ($groupId === '') {
            return [
                'passed' => false,
                'message' => 'whatsapp_group_not_configured',
                'status_code' => 0,
            ];
        }

        return [
            'passed' => true,
            'message' => 'ok',
            'status_code' => 0,
        ];
    }

    private function buildTestMessage(): string
    {
        $custom = $this->option('test-message');

        if (is_string($custom) && trim($custom) !== '') {
            return trim($custom);
        }

        $template = (string) config('whatsapp.message.diagnostic_test_template', 'Teste de diagnostico Evolution API - {{timestamp}}');

        return str_replace('{{timestamp}}', now()->toDateTimeString(), $template);
    }

    /**
     * @param array<string, mixed> $result
     */
    private function describeClientError(array $result): string
    {
        if ((bool) ($result['success'] ?? false)) {
            return 'ok';
        }

        $error = trim((string) ($result['error'] ?? ''));
        $responseError = trim((string) data_get($result, 'response.error', ''));
        $responseMessage = data_get($result, 'response.message');
        $nestedMessage = data_get($result, 'response.response.message.0');

        $detail = '';

        if (is_string($responseMessage) && trim($responseMessage) !== '') {
            $detail = trim($responseMessage);
        } elseif (is_array($responseMessage) && isset($responseMessage[0]) && is_string($responseMessage[0])) {
            $detail = trim($responseMessage[0]);
        } elseif (is_string($nestedMessage) && trim($nestedMessage) !== '') {
            $detail = trim($nestedMessage);
        } elseif ($responseError !== '') {
            $detail = $responseError;
        }

        if ($error === '') {
            return $detail === '' ? 'unknown_error' : $detail;
        }

        if ($detail === '' || strcasecmp($detail, $error) === 0) {
            return $error;
        }

        return "{$error} ({$detail})";
    }
}
