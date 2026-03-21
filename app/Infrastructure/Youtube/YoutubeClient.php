<?php

declare(strict_types=1);

namespace App\Infrastructure\Youtube;

use App\Infrastructure\Youtube\Contracts\YoutubeClientInterface;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Arr;

final class YoutubeClient implements YoutubeClientInterface
{
    public function __construct(
        private readonly HttpFactory $http,
    ) {}

    public function fetchLatestVideos(): array
    {
        if (! (bool) config('youtube.enabled', true)) {
            return [];
        }

        $source = (string) config('youtube.source', 'rss');

        if ($source === 'api') {
            return $this->fetchFromApi();
        }

        return $this->fetchFromRss();
    }

    /**
     * @return array<int, array{
     *     youtube_id: string,
     *     title: string,
     *     url: string,
     *     thumbnail: string|null,
     *     published_at: string|null
     * }>
     */
    private function fetchFromApi(): array
    {
        $apiKey = (string) config('youtube.api.key', '');
        $channelId = (string) config('youtube.channel.id', '');

        if ($apiKey === '' || $channelId === '') {
            return [];
        }

        $maxItems = (int) config('youtube.limits.max_items', 10);
        $response = $this->http
            ->timeout($this->timeoutSeconds())
            ->acceptJson()
            ->get((string) config('youtube.api.base_url') . '/search', [
                'part' => 'snippet',
                'channelId' => $channelId,
                'maxResults' => $maxItems,
                'order' => 'date',
                'type' => 'video',
                'key' => $apiKey,
            ]);

        if (! $response->successful()) {
            return [];
        }

        $items = Arr::wrap($response->json('items', []));
        $normalized = [];

        foreach ($items as $item) {
            $youtubeId = (string) data_get($item, 'id.videoId', '');

            if ($youtubeId === '') {
                continue;
            }

            $normalized[] = [
                'youtube_id' => $youtubeId,
                'title' => (string) data_get($item, 'snippet.title', ''),
                'url' => 'https://www.youtube.com/watch?v=' . $youtubeId,
                'thumbnail' => data_get($item, 'snippet.thumbnails.high.url')
                    ?? data_get($item, 'snippet.thumbnails.medium.url')
                    ?? data_get($item, 'snippet.thumbnails.default.url'),
                'published_at' => data_get($item, 'snippet.publishedAt'),
            ];
        }

        return $normalized;
    }

    /**
     * @return array<int, array{
     *     youtube_id: string,
     *     title: string,
     *     url: string,
     *     thumbnail: string|null,
     *     published_at: string|null
     * }>
     */
    private function fetchFromRss(): array
    {
        $rssUrl = (string) config('youtube.channel.rss_url', '');

        if ($rssUrl === '') {
            return [];
        }

        $response = $this->http
            ->timeout($this->timeoutSeconds())
            ->get($rssUrl);

        if (! $response->successful()) {
            return [];
        }

        $xml = simplexml_load_string($response->body());

        if ($xml === false || ! isset($xml->entry)) {
            return [];
        }

        $maxItems = (int) config('youtube.limits.max_items', 10);
        $normalized = [];

        foreach ($xml->entry as $entry) {
            $youtubeId = $this->extractVideoIdFromRssEntry($entry);

            if ($youtubeId === '') {
                continue;
            }

            $normalized[] = [
                'youtube_id' => $youtubeId,
                'title' => (string) ($entry->title ?? ''),
                'url' => (string) ($entry->link['href'] ?? ('https://www.youtube.com/watch?v=' . $youtubeId)),
                'thumbnail' => null,
                'published_at' => isset($entry->published) ? (string) $entry->published : null,
            ];

            if (count($normalized) >= $maxItems) {
                break;
            }
        }

        return $normalized;
    }

    private function timeoutSeconds(): int
    {
        $timeoutMs = (int) config('youtube.timeouts.upstream_ms', 1200);

        return max(1, (int) ceil($timeoutMs / 1000));
    }

    private function extractVideoIdFromRssEntry(\SimpleXMLElement $entry): string
    {
        $youtubeNamespace = $entry->children('yt', true);
        $videoId = isset($youtubeNamespace->videoId)
            ? trim((string) $youtubeNamespace->videoId)
            : '';

        if ($videoId !== '') {
            return $videoId;
        }

        $url = (string) ($entry->link['href'] ?? '');
        $query = parse_url($url, PHP_URL_QUERY);

        if (! is_string($query) || $query === '') {
            return '';
        }

        parse_str($query, $params);

        return (string) ($params['v'] ?? '');
    }
}
