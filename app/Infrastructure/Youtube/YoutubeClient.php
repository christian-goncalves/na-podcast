<?php

declare(strict_types=1);

namespace App\Infrastructure\Youtube;

use App\Infrastructure\Youtube\Contracts\YoutubeClientInterface;
use App\Support\Metrics\MetricsInterface;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Throwable;

final class YoutubeClient implements YoutubeClientInterface
{
    public function __construct(
        private readonly HttpFactory $http,
        private readonly MetricsInterface $metrics,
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

        $rss = $this->fetchFromRssWithMeta();

        if ($rss['status'] === 'success') {
            return $rss['videos'];
        }

        if ($rss['status'] === 'empty') {
            $this->metrics->increment('youtube_rss_empty_count');
        }

        if (! $this->shouldUseFallback($rss['status'])) {
            return $rss['videos'];
        }

        $this->metrics->increment('youtube_fallback_api_count');

        if ($rss['status'] === 'empty') {
            Log::warning('youtube_rss_empty_fallback_api', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'check_channel',
                'result' => 'warning',
            ]);
        }

        if ($rss['status'] === 'error') {
            Log::warning('youtube_rss_error_fallback_api', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'check_channel',
                'result' => 'warning',
            ]);
        }

        $apiVideos = $this->fetchFromApi();

        if ($apiVideos === []) {
            Log::warning('youtube_fallback_api_empty', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'check_channel',
                'result' => 'warning',
            ]);

            return [];
        }

        $this->metrics->increment('youtube_fallback_api_success_count');

        Log::info('youtube_fallback_api_success', [
            'feature' => 'youtube_whatsapp_automation',
            'action' => 'check_channel',
            'result' => 'success',
            'fetched' => count($apiVideos),
        ]);

        return $apiVideos;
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

        try {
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
        } catch (Throwable) {
            return [];
        }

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
     * @return array{
     *     status: 'success'|'empty'|'error',
     *     videos: array<int, array{
     *         youtube_id: string,
     *         title: string,
     *         url: string,
     *         thumbnail: string|null,
     *         published_at: string|null
     *     }>
     * }
     */
    private function fetchFromRssWithMeta(): array
    {
        $rssUrl = (string) config('youtube.channel.rss_url', '');

        if ($rssUrl === '') {
            return [
                'status' => 'error',
                'videos' => [],
            ];
        }

        try {
            $response = $this->http
                ->timeout($this->timeoutSeconds())
                ->get($rssUrl);
        } catch (Throwable) {
            return [
                'status' => 'error',
                'videos' => [],
            ];
        }

        if (! $response->successful()) {
            return [
                'status' => 'error',
                'videos' => [],
            ];
        }

        $xml = simplexml_load_string($response->body());

        if ($xml === false) {
            return [
                'status' => 'error',
                'videos' => [],
            ];
        }

        $entries = $xml->entry;

        if (count($entries) === 0) {
            $atom = $xml->children('http://www.w3.org/2005/Atom');
            $entries = $atom->entry;
        }

        if (count($entries) === 0) {
            return [
                'status' => 'empty',
                'videos' => [],
            ];
        }

        $maxItems = (int) config('youtube.limits.max_items', 10);
        $normalized = [];

        foreach ($entries as $entry) {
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

        return [
            'status' => $normalized === [] ? 'empty' : 'success',
            'videos' => $normalized,
        ];
    }

    private function shouldUseFallback(string $rssStatus): bool
    {
        if (! (bool) config('youtube.fallback.enabled', true)) {
            return false;
        }

        if ($rssStatus === 'empty' && (bool) config('youtube.fallback.when_rss_empty', true)) {
            return true;
        }

        if ($rssStatus === 'error' && (bool) config('youtube.fallback.when_rss_error', true)) {
            return true;
        }

        return false;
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