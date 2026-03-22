<?php

declare(strict_types=1);

namespace App\Jobs\Whatsapp;

use App\Models\Video;
use App\Services\Whatsapp\SendVideoMessageService;
use App\Support\Metrics\MetricsInterface;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class SendVideoToWhatsappJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $videoId,
    ) {
        $this->onConnection((string) config('automation.queue.connection', 'database'));
        $this->onQueue((string) config('automation.queue.queue_name', 'default'));
    }

    public function tries(): int
    {
        return max(1, (int) config('whatsapp.retries.max_attempts', 3));
    }

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(SendVideoMessageService $sendVideoMessageService, MetricsInterface $metrics): void
    {
        $startedAt = microtime(true);

        $video = Video::query()->find($this->videoId);

        if ($video === null) {
            Log::warning('whatsapp_send_video_not_found', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'send_video',
                'result' => 'warning',
                'video_id' => $this->videoId,
            ]);

            return;
        }

        if ((bool) $video->sent_to_whatsapp) {
            Log::info('whatsapp_send_video_already_sent', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'send_video',
                'result' => 'skipped',
                'video_id' => $this->videoId,
                'youtube_id' => (string) $video->youtube_id,
            ]);

            return;
        }

        $video->forceFill([
            'send_attempts' => ((int) $video->send_attempts) + 1,
        ])->save();

        $result = $sendVideoMessageService->handle($video);

        if (! ($result['success'] ?? false)) {
            $error = isset($result['error']) && is_string($result['error']) ? $result['error'] : 'whatsapp_send_failed';

            $video->forceFill([
                'last_error' => $error,
            ])->save();

            $metrics->increment('whatsapp_send_error_count');

            if (in_array($error, ['whatsapp_group_not_configured', 'whatsapp_evolution_not_configured', 'whatsapp_integration_disabled'], true)) {
                $metrics->increment('whatsapp_fallback_count');
            }

            Log::warning('whatsapp_send_video_failed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'send_video',
                'result' => 'error',
                'video_id' => $this->videoId,
                'youtube_id' => (string) $video->youtube_id,
                'status_code' => (int) ($result['status_code'] ?? 0),
                'error' => $error,
                'attempt' => (int) $video->send_attempts,
            ]);

            $elapsedMs = (int) ((microtime(true) - $startedAt) * 1000);
            $metrics->timing('whatsapp_send_duration_ms', $elapsedMs, [
                'result' => 'error',
                'youtube_id' => (string) $video->youtube_id,
            ]);

            throw new RuntimeException('Failed to send video to WhatsApp.');
        }

        $video->forceFill([
            'sent_to_whatsapp' => true,
            'sent_at' => now(),
            'last_error' => null,
        ])->save();

        $metrics->increment('whatsapp_send_success_count');
        $elapsedMs = (int) ((microtime(true) - $startedAt) * 1000);
        $metrics->timing('whatsapp_send_duration_ms', $elapsedMs, [
            'result' => 'success',
            'youtube_id' => (string) $video->youtube_id,
        ]);

        Log::info('whatsapp_send_video_success', [
            'feature' => 'youtube_whatsapp_automation',
            'action' => 'send_video',
            'result' => 'success',
            'video_id' => $this->videoId,
            'youtube_id' => (string) $video->youtube_id,
            'status_code' => (int) ($result['status_code'] ?? 0),
            'provider_message_id' => $result['provider_message_id'] ?? null,
            'attempt' => (int) $video->send_attempts,
        ]);
    }
}
