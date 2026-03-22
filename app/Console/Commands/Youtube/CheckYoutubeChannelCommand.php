<?php

declare(strict_types=1);

namespace App\Console\Commands\Youtube;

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
            $videos = $this->fetchLatestVideosService->handle();
            $registerResult = $this->registerNewVideosService->handle($videos);
            $dispatchResult = $this->dispatchPendingVideosService->handle();

            $fetched = count($videos);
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
