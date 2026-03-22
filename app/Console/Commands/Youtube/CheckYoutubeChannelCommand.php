<?php

declare(strict_types=1);

namespace App\Console\Commands\Youtube;

use App\Models\Video;
use App\Services\Automation\DispatchPendingVideosService;
use App\Services\Videos\RegisterNewVideosService;
use App\Services\Youtube\FetchLatestVideosService;
use App\Support\Metrics\MetricsInterface;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class CheckYoutubeChannelCommand extends Command
{
    protected $signature = 'youtube:check-channel';

    protected $description = 'Fetches latest YouTube videos, stores only new records and dispatches pending sends';

    public function __construct(
        private readonly FetchLatestVideosService $fetchLatestVideosService,
        private readonly RegisterNewVideosService $registerNewVideosService,
        private readonly DispatchPendingVideosService $dispatchPendingVideosService,
        private readonly MetricsInterface $metrics,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $startedAt = microtime(true);
        $this->metrics->increment('youtube_check_count');

        try {
            $fetchedVideos = $this->fetchLatestVideosService->handle();
            $latestVideo = $fetchedVideos[0] ?? null;

            if ($latestVideo === null) {
                $this->info('YouTube check completed. fetched=0, created=0, skipped=0, dispatched=0');

                Log::info('youtube_check_channel_completed', [
                    'feature' => 'youtube_whatsapp_automation',
                    'action' => 'check_channel',
                    'result' => 'success',
                    'fetched' => 0,
                    'created' => 0,
                    'skipped' => 0,
                    'dispatched' => 0,
                ]);

                return self::SUCCESS;
            }

            $latestKnown = Video::query()
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->first(['youtube_id']);

            if ($latestKnown !== null && (string) $latestKnown->youtube_id === (string) $latestVideo['youtube_id']) {
                $this->info('YouTube check completed. fetched=1, created=0, skipped=1, dispatched=0');

                Log::info('youtube_latest_same_as_last_known', [
                    'feature' => 'youtube_whatsapp_automation',
                    'action' => 'check_channel',
                    'result' => 'noop',
                    'youtube_id' => (string) $latestVideo['youtube_id'],
                ]);

                Log::info('youtube_check_channel_completed', [
                    'feature' => 'youtube_whatsapp_automation',
                    'action' => 'check_channel',
                    'result' => 'success',
                    'fetched' => 1,
                    'created' => 0,
                    'skipped' => 1,
                    'dispatched' => 0,
                ]);

                return self::SUCCESS;
            }

            Log::info('youtube_latest_new_detected', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'check_channel',
                'result' => 'new',
                'youtube_id' => (string) $latestVideo['youtube_id'],
                'previous_youtube_id' => $latestKnown !== null ? (string) $latestKnown->youtube_id : null,
            ]);

            $registerResult = $this->registerNewVideosService->handle([$latestVideo]);
            $dispatchResult = $this->dispatchPendingVideosService->handle();

            $fetched = 1;
            $created = (int) ($registerResult['created'] ?? 0);
            $skipped = (int) ($registerResult['skipped'] ?? 0);
            $dispatched = (int) ($dispatchResult['dispatched'] ?? 0);

            if ($created > 0) {
                $this->metrics->increment('new_videos_detected_count', $created);
            }

            $this->info("YouTube check completed. fetched={$fetched}, created={$created}, skipped={$skipped}, dispatched={$dispatched}");

            Log::info('youtube_check_channel_completed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'check_channel',
                'result' => 'success',
                'fetched' => $fetched,
                'created' => $created,
                'skipped' => $skipped,
                'dispatched' => $dispatched,
            ]);

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->metrics->increment('youtube_check_error_count');

            Log::error('youtube_check_channel_failed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'check_channel',
                'result' => 'error',
                'message' => $e->getMessage(),
            ]);

            $this->error('YouTube check failed. See logs for details.');

            return self::FAILURE;
        } finally {
            $elapsedMs = (int) ((microtime(true) - $startedAt) * 1000);
            $this->metrics->timing('youtube_check_duration_ms', $elapsedMs);
        }
    }
}
