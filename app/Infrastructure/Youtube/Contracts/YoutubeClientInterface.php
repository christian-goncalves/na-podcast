<?php

declare(strict_types=1);

namespace App\Infrastructure\Youtube\Contracts;

interface YoutubeClientInterface
{
    /**
     * @return array<int, array{
     *     youtube_id: string,
     *     title: string,
     *     url: string,
     *     thumbnail: string|null,
     *     published_at: string|null
     * }>
     */
    public function fetchLatestVideos(): array;
}
