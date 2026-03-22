<?php

declare(strict_types=1);

namespace App\Services\Automation;

use App\Jobs\Whatsapp\SendVideoToWhatsappJob;
use App\Models\Video;

final class DispatchPendingVideosService
{
    /**
     * @return array{
     *     selected: int,
     *     dispatched: int,
     *     video_ids: array<int, int>
     * }
     */
    public function handle(): array
    {
        $maxAttempts = max(1, (int) config('whatsapp.retries.max_attempts', 3));
        $batchSize = max(1, (int) config('automation.limits.dispatch_batch_size', 20));

        $videos = Video::query()
            ->where('sent_to_whatsapp', false)
            ->where('send_attempts', '<', $maxAttempts)
            ->orderBy('published_at')
            ->orderBy('id')
            ->limit($batchSize)
            ->get(['id']);

        $videoIds = $videos->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();

        foreach ($videoIds as $videoId) {
            SendVideoToWhatsappJob::dispatch($videoId);
        }

        return [
            'selected' => count($videoIds),
            'dispatched' => count($videoIds),
            'video_ids' => $videoIds,
        ];
    }
}
