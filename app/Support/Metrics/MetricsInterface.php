<?php

declare(strict_types=1);

namespace App\Support\Metrics;

interface MetricsInterface
{
    public function increment(string $name, int $value = 1, array $context = []): void;

    public function timing(string $name, int $milliseconds, array $context = []): void;
}
