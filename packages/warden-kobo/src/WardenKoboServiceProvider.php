<?php

declare(strict_types=1);

namespace WardenKobo;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\ServiceProvider;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Console\OwnerCommand;
use WardenKobo\Console\SweepCommand;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\JudgeSignup;

final class WardenKoboServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/warden-kobo.php', 'warden-kobo');

        // Tokens only: no cookie or session ever authenticates an MCP call (R20.13).
        $this->app['config']->set('sanctum.stateful', []);

        $this->app->bind(JudgeSignup::class, fn ($app) => new JudgeSignup(
            $app->bound(JudgeSignup::REAL_CLOCK) ? $app->make(JudgeSignup::REAL_CLOCK) : new SystemClock(),
        ));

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
        $this->loadRoutesFrom(dirname(__DIR__).'/routes/judge.php');

        if ($this->app->runningInConsole()) {
            $this->commands([SweepCommand::class, OwnerCommand::class]);
        }
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('warden:sweep')->everyMinute());
    }
}
