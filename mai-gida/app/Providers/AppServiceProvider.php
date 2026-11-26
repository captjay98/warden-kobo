<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ((string) config('warden-kobo.webhook_secret') === '') {
            config(['warden-kobo.webhook_secret' => hash_hmac('sha256', 'sandbox-webhook', (string) config('app.key'))]);
        }
    }

    public function boot(): void
    {
        config([
            'warden-kobo.accounts.home' => '/app/',
            'warden-kobo.judge.home' => '/console',
            'warden-kobo.demo.naive_mcp' => true,
        ]);
    }
}
