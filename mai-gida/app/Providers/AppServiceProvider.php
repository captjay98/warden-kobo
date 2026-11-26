<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\BankIdentityInterface;
use App\Contracts\ListingFeedInterface;
use App\Contracts\MeterVerifierInterface;
use App\Contracts\QuoteParserInterface;
use App\Services\Ai\BillExtractorInterface;
use App\Services\Ai\MetadataBillExtractor;
use App\Services\Lettings\PropertyDoubleLettingCondition;
use App\Services\Listings\SeededExternalFeedAdapter;
use App\Services\Quotes\RegexQuoteParser;
use App\Services\Verification\PaystackBankIdentity;
use App\Services\Verification\SandboxBankIdentity;
use App\Services\Verification\SandboxMeterVerifier;
use App\Services\Verification\VtpassMeterVerifier;
use Illuminate\Support\ServiceProvider;
use WardenKobo\Warden\Warden;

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

        // Verification drivers: deterministic Sandbox by default; Live HTTP only when a deployment opts in.
        $this->app->bind(MeterVerifierInterface::class, fn ($app) => config('mai-gida.verification.live')
            ? $app->make(VtpassMeterVerifier::class)
            : $app->make(SandboxMeterVerifier::class));

        $this->app->bind(BankIdentityInterface::class, fn ($app) => config('mai-gida.verification.live')
            ? $app->make(PaystackBankIdentity::class)
            : $app->make(SandboxBankIdentity::class));

        $this->app->bind(BillExtractorInterface::class, MetadataBillExtractor::class);
    }

    public function boot(): void
    {
        config([
            'warden-kobo.accounts.home' => '/app/',
            'warden-kobo.judge.home' => '/console',
            'warden-kobo.demo.naive_mcp' => true,
        ]);

        // Every Warden built in this app runs MaiGida's commit-time guards (R5.4).
        $this->app->singleton(PropertyDoubleLettingCondition::class);
        $this->app->tag([PropertyDoubleLettingCondition::class], Warden::LIVE_CONDITIONS_TAG);
    }
}
