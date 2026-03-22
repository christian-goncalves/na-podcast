<?php

declare(strict_types=1);

namespace App\Support;

final class YoutubeUrl
{
    public static function extractVideoId(string $url): ?string
    {
        $url = trim($url);

        if ($url === '') {
            return null;
        }

        $parts = parse_url($url);

        if (! is_array($parts)) {
            return null;
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        $host = preg_replace('/^www\./', '', $host) ?? $host;
        $path = trim((string) ($parts['path'] ?? ''), '/');

        if ($host === 'youtu.be') {
            $segments = $path === '' ? [] : explode('/', $path);
            return self::validateVideoId($segments[0] ?? null);
        }

        if (
            $host === 'youtube.com'
            || $host === 'm.youtube.com'
            || $host === 'music.youtube.com'
            || $host === 'youtube-nocookie.com'
        ) {
            if ($path === 'watch') {
                $query = [];
                parse_str((string) ($parts['query'] ?? ''), $query);

                return self::validateVideoId(is_string($query['v'] ?? null) ? $query['v'] : null);
            }

            $segments = $path === '' ? [] : explode('/', $path);
            $prefix = $segments[0] ?? '';

            if (in_array($prefix, ['shorts', 'embed', 'live'], true)) {
                return self::validateVideoId($segments[1] ?? null);
            }
        }

        return null;
    }

    public static function canonicalWatchUrl(string $videoId): string
    {
        return 'https://www.youtube.com/watch?v=' . $videoId;
    }

    private static function validateVideoId(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value) !== 1) {
            return null;
        }

        return $value;
    }
}