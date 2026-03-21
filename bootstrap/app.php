<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
    ])
    ->withSchedule(function (Schedule $schedule): void {
        if (! (bool) config('automation.enabled', true)) {
            return;
        }

        $minutes = max(1, (int) config('automation.schedule.poll_every_minutes', 5));

        $event = $schedule
            ->command('youtube:check-channel')
            ->withoutOverlapping();

        if ($minutes === 1) {
            $event->everyMinute();

            return;
        }

        if ($minutes === 5) {
            $event->everyFiveMinutes();

            return;
        }

        $event
            ->everyMinute()
            ->when(static fn (): bool => now()->minute % $minutes === 0);
    })
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
