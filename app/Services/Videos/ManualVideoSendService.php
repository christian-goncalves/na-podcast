<?php

declare(strict_types=1);

namespace App\Services\Videos;

use App\Jobs\Whatsapp\SendVideoToWhatsappJob;
use App\Models\Video;
use App\Support\Metrics\MetricsInterface;
use App\Support\YoutubeUrl;
use Illuminate\Support\Facades\Log;

final class ManualVideoSendService
{
    public function __construct(
        private readonly MetricsInterface $metrics,
    ) {}

    /**
     * @return array{status: 'created'|'duplicate'|'invalid'|'error', youtube_id: string|null, video_id: int|null}
     */
    public function handle(string $youtubeUrl): array
    {
        $startedAt = microtime(true);
        $youtubeId = $this->extractYoutubeId($youtubeUrl);

        if ($youtubeId === null) {
            $this->metrics->increment('manual_send_error_count');
            $this->timing($startedAt, 'error', null);

            Log::warning('manual_send_invalid_url', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'manual_send',
                'result' => 'error',
            ]);

            return [
                'status' => 'invalid',
                'youtube_id' => null,
                'video_id' => null,
            ];
        }

        try {
            $video = Video::query()->firstOrCreate(
                ['youtube_id' => $youtubeId],
                [
                    'title' => 'Video YouTube ' . $youtubeId,
                    'url' => YoutubeUrl::canonicalWatchUrl($youtubeId),
                    'thumbnail' => null,
                    'published_at' => now(),
                    'sent_to_whatsapp' => false,
                    'send_attempts' => 0,
                    'last_error' => null,
                ]
            );

            if (! $video->wasRecentlyCreated) {
                $this->timing($startedAt, 'duplicate', $youtubeId);

                Log::info('manual_send_duplicate', [
                    'feature' => 'youtube_whatsapp_automation',
                    'action' => 'manual_send',
                    'result' => 'duplicate',
                    'youtube_id' => $youtubeId,
                    'video_id' => (int) $video->id,
                ]);

                return [
                    'status' => 'duplicate',
                    'youtube_id' => $youtubeId,
                    'video_id' => (int) $video->id,
                ];
            }

            SendVideoToWhatsappJob::dispatch((int) $video->id);

            $this->metrics->increment('manual_send_success_count');
            $this->timing($startedAt, 'success', $youtubeId);

            Log::info('manual_send_success', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'manual_send',
                'result' => 'success',
                'youtube_id' => $youtubeId,
                'video_id' => (int) $video->id,
            ]);

            return [
                'status' => 'created',
                'youtube_id' => $youtubeId,
                'video_id' => (int) $video->id,
            ];
        } catch (\Throwable $e) {
            $this->metrics->increment('manual_send_error_count');
            $this->timing($startedAt, 'error', $youtubeId);

            Log::error('manual_send_failed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'manual_send',
                'result' => 'error',
                'youtube_id' => $youtubeId,
                'error' => $e->getMessage(),
            ]);

            return [
                'status' => 'error',
                'youtube_id' => $youtubeId,
                'video_id' => null,
            ];
        }
    }

    public function extractYoutubeId(string $youtubeUrl): ?string
    {
        return YoutubeUrl::extractVideoId($youtubeUrl);
    }

    private function timing(float $startedAt, string $result, ?string $youtubeId): void
    {
        $elapsedMs = (int) ((microtime(true) - $startedAt) * 1000);

        $context = ['result' => $result];

        if (is_string($youtubeId) && $youtubeId !== '') {
            $context['youtube_id'] = $youtubeId;
        }

        $this->metrics->timing('manual_send_duration_ms', $elapsedMs, $context);
    }
}