<?php

declare(strict_types=1);

namespace App\Console\Commands\Youtube;

use App\Services\Videos\RegisterNewVideosService;
use App\Services\Youtube\FetchLatestVideosService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Throwable;

final class CheckYoutubeChannelCommand extends Command
{
    protected $signature = 'youtube:check-channel';

    protected $description = 'Fetches latest YouTube videos and stores only new records';

    public function __construct(
        private readonly FetchLatestVideosService $fetchLatestVideosService,
        private readonly RegisterNewVideosService $registerNewVideosService,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        try {
            $videos = $this->fetchLatestVideosService->handle();
            $result = $this->registerNewVideosService->handle($videos);

            $fetched = count($videos);
            $created = (int) ($result['created'] ?? 0);
            $skipped = (int) ($result['skipped'] ?? 0);

            $this->info("YouTube check completed. fetched={$fetched}, created={$created}, skipped={$skipped}");

            Log::info('youtube_check_channel_completed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'check_channel',
                'fetched' => $fetched,
                'created' => $created,
                'skipped' => $skipped,
            ]);

            return self::SUCCESS;
        } catch (Throwable $e) {
            Log::error('youtube_check_channel_failed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'check_channel',
                'message' => $e->getMessage(),
            ]);

            $this->error('YouTube check failed. See logs for details.');

            return self::FAILURE;
        }
    }
}
