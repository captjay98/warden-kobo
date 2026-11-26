<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\ListingFeedInterface;
use App\Contracts\QuoteParserInterface;
use App\Services\Listings\SeededExternalFeedAdapter;
use App\Services\Quotes\RegexQuoteParser;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if ((string) config('warden-kobo.webhook_secret') === '') {
            config(['warden-kobo.webhook_secret' => hash_hmac('sha256', 'sandbox-webhook', (string) config('app.key'))]);
        }

        // Sandbox drivers are the defaults (MG-R9.3, design §5); the live HTTP adapters bind later lanes.
        $this->app->bind(ListingFeedInterface::class, SeededExternalFeedAdapter::class);
        $this->app->bind(QuoteParserInterface::class, RegexQuoteParser::class);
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
