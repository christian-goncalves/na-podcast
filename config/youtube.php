<?php

return [
    'enabled' => env('YOUTUBE_ENABLED', true),

    'source' => env('YOUTUBE_SOURCE', 'rss'),

    'channel' => [
        'id' => env('YOUTUBE_CHANNEL_ID', ''),
        'rss_url' => env('YOUTUBE_RSS_URL', ''),
    ],

    'api' => [
        'base_url' => env('YOUTUBE_API_BASE_URL', 'https://www.googleapis.com/youtube/v3'),
        'key' => env('YOUTUBE_API_KEY', ''),
    ],

    'fallback' => [
        'enabled' => env('YOUTUBE_FALLBACK_ENABLED', true),
        'when_rss_empty' => env('YOUTUBE_FALLBACK_WHEN_RSS_EMPTY', true),
        'when_rss_error' => env('YOUTUBE_FALLBACK_WHEN_RSS_ERROR', true),
    ],

    'cache' => [
        'ttl' => (int) env('YOUTUBE_CACHE_TTL', 300),
    ],

    'timeouts' => [
        'upstream_ms' => (int) env('YOUTUBE_UPSTREAM_TIMEOUT_MS', 1200),
    ],

    'limits' => [
        'max_items' => (int) env('YOUTUBE_MAX_ITEMS', 10),
    ],
];