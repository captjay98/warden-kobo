<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Warden re-checks the live payout accounts of a deal through this at execute time (design 5.3).
        $this->app->singleton(\WardenKobo\Warden\PayoutAccountResolver::class, \App\Escrow\PayoutAccounts::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \App\Mcp\WaybillSafeServer::registerAs('waybill-safe', \App\Mcp\WaybillSafeServer::REVIEWED_TOOLS);
    }
}
