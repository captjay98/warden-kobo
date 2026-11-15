<?php

declare(strict_types=1);

namespace WardenKobo;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Console\SweepCommand;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Warden\PayoutAccountResolver;

final class WardenKoboServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/warden-kobo.php', 'warden-kobo');

        $this->app->bind(DeadlineSweeper::class, fn ($app) => new DeadlineSweeper(
            new SystemClock(),
            $app->bound(PayoutAccountResolver::class) ? $app->make(PayoutAccountResolver::class) : null,
        ));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
        $this->loadViewsFrom(dirname(__DIR__).'/resources/views', 'wk');
        $this->loadRoutesFrom(dirname(__DIR__).'/routes/webhooks.php');

        if ($this->app->runningInConsole()) {
            $this->commands([SweepCommand::class]);
        }
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('warden:sweep')->everyMinute());
    }
}
