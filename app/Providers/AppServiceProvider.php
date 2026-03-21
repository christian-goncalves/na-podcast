<?php

namespace App\Providers;

use App\Infrastructure\Whatsapp\Contracts\EvolutionApiClientInterface;
use App\Infrastructure\Whatsapp\EvolutionApiClient;
use App\Infrastructure\Youtube\Contracts\YoutubeClientInterface;
use App\Infrastructure\Youtube\YoutubeClient;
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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
