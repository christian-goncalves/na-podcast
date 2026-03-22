<?php

declare(strict_types=1);

namespace App\Support\Metrics;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

final class CacheMetrics implements MetricsInterface
{
    public function increment(string $name, int $value = 1, array $context = []): void
    {
        if (! (bool) config('automation.metrics.enabled', true)) {
            return;
        }

        if ($value <= 0) {
            return;
        }

        $metricName = $this->normalizeName($name);
        $key = 'metrics:' . $metricName;

        try {
            if (! Cache::has($key)) {
                Cache::put($key, 0, now()->addSeconds($this->ttlSeconds()));
            }

            Cache::increment($key, $value);

            Log::info('metric_increment', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'metrics',
                'result' => 'success',
                'metric' => $metricName,
                'value' => $value,
            ] + $context);
        } catch (\Throwable $e) {
            Log::warning('metric_increment_failed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'metrics',
                'result' => 'error',
                'metric' => $metricName,
                'error' => $e->getMessage(),
            ] + $context);
        }
    }

    public function timing(string $name, int $milliseconds, array $context = []): void
    {
        if (! (bool) config('automation.metrics.enabled', true)) {
            return;
        }

        $metricName = $this->normalizeName($name);
        $value = max(0, $milliseconds);

        try {
            Log::info('metric_timing', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'metrics',
                'result' => 'success',
                'metric' => $metricName,
                'value_ms' => $value,
            ] + $context);
        } catch (\Throwable $e) {
            Log::warning('metric_timing_failed', [
                'feature' => 'youtube_whatsapp_automation',
                'action' => 'metrics',
                'result' => 'error',
                'metric' => $metricName,
                'error' => $e->getMessage(),
            ] + $context);
        }
    }

    private function normalizeName(string $name): string
    {
        $prefix = trim((string) config('automation.metrics.prefix', 'automation_'));

        if ($prefix === '') {
            return $name;
        }

        return str_starts_with($name, $prefix) ? $name : $prefix . $name;
    }

    private function ttlSeconds(): int
    {
        return max(60, (int) config('automation.metrics.cache_ttl', 300));
    }
}
