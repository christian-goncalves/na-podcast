<?php

declare(strict_types=1);

namespace App\Services\Youtube;

use App\Infrastructure\Youtube\Contracts\YoutubeClientInterface;

final class FetchLatestVideosService
{
    public function __construct(
        private readonly YoutubeClientInterface $youtubeClient,
    ) {}

    /**
     * @return array<int, array{
     *     youtube_id: string,
     *     title: string,
     *     url: string,
     *     thumbnail: string|null,
     *     published_at: string|null
     * }>
     */
    public function handle(): array
    {
        $videos = $this->youtubeClient->fetchLatestVideos();
        $normalized = [];

        foreach ($videos as $video) {
            $youtubeId = trim((string) ($video['youtube_id'] ?? ''));
            $title = trim((string) ($video['title'] ?? ''));
            $url = trim((string) ($video['url'] ?? ''));

            if ($youtubeId === '' || $title === '' || $url === '') {
                continue;
            }

            $normalized[] = [
                'youtube_id' => $youtubeId,
                'title' => $title,
                'url' => $url,
                'thumbnail' => $this->normalizeNullableString($video['thumbnail'] ?? null),
                'published_at' => $this->normalizeNullableString($video['published_at'] ?? null),
            ];
        }

        $maxItems = (int) config('youtube.limits.max_items', 10);

        return array_slice($normalized, 0, max(1, $maxItems));
    }

    private function normalizeNullableString(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
