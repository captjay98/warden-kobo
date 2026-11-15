<?php

declare(strict_types=1);

namespace WardenKobo;

use Illuminate\Support\ServiceProvider;

final class WardenKoboServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/warden-kobo.php', 'warden-kobo');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
        $this->loadViewsFrom(dirname(__DIR__).'/resources/views', 'wk');
        $this->loadRoutesFrom(dirname(__DIR__).'/routes/webhooks.php');
    }
}
