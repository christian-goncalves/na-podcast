<?php

namespace App\Providers;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use App\Infrastructure\Whatsapp\EvolutionApiClient;
use App\Infrastructure\Youtube\Contracts\YoutubeClientInterface;
use App\Infrastructure\Youtube\YoutubeClient;
use App\Support\Metrics\CacheMetrics;
use App\Support\Metrics\MetricsInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(YoutubeClientInterface::class, YoutubeClient::class);
        $this->app->bind(EvolutionApiClientInterface::class, EvolutionApiClient::class);
        $this->app->singleton(MetricsInterface::class, CacheMetrics::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
