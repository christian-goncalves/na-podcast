<?php

declare(strict_types=1);

namespace App\Services\Videos;

use App\Models\Video;

final class RegisterNewVideosService
{
    /**
     * @param array<int, array{
     *     youtube_id: string,
     *     title: string,
     *     url: string,
     *     thumbnail: string|null,
     *     published_at: string|null
     * }> $videos
     * @return array{
     *     created: int,
     *     skipped: int,
     *     created_ids: array<int, int>
     * }
     */
    public function handle(array $videos): array
    {
        if ($videos === []) {
            return [
                'created' => 0,
                'skipped' => 0,
                'created_ids' => [],
            ];
        }

        $inputByYoutubeId = [];

        foreach ($videos as $video) {
            $youtubeId = trim((string) ($video['youtube_id'] ?? ''));
            $title = trim((string) ($video['title'] ?? ''));
            $url = trim((string) ($video['url'] ?? ''));

            if ($youtubeId === '' || $title === '' || $url === '') {
                continue;
            }

            // Mantem a ultima ocorrencia para o mesmo youtube_id dentro do lote.
            $inputByYoutubeId[$youtubeId] = [
                'youtube_id' => $youtubeId,
                'title' => $title,
                'url' => $url,
                'thumbnail' => $this->normalizeNullableString($video['thumbnail'] ?? null),
                'published_at' => $this->normalizeNullableString($video['published_at'] ?? null),
                'sent_to_whatsapp' => false,
                'send_attempts' => 0,
                'last_error' => null,
            ];
        }

        if ($inputByYoutubeId === []) {
            return [
                'created' => 0,
                'skipped' => count($videos),
                'created_ids' => [],
            ];
        }

        $youtubeIds = array_keys($inputByYoutubeId);
        $existingIds = Video::query()
            ->whereIn('youtube_id', $youtubeIds)
            ->pluck('youtube_id')
            ->all();

        $existingLookup = array_fill_keys(array_map('strval', $existingIds), true);
        $createdIds = [];

        foreach ($inputByYoutubeId as $youtubeId => $payload) {
            if (isset($existingLookup[$youtubeId])) {
                continue;
            }

            $video = Video::query()->create($payload);
            $createdIds[] = (int) $video->id;
        }

        $created = count($createdIds);
        $skipped = count($videos) - $created;

        return [
            'created' => $created,
            'skipped' => max(0, $skipped),
            'created_ids' => $createdIds,
        ];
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
