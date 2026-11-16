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
        $this->app->bind(\WardenKobo\Workspace\SampleDealSeeder::class, \App\Catalog\SampleSeeder::class);
        // Warden re-checks the live payout accounts of a deal through this at execute time (design 5.3).
        $this->app->singleton(\WardenKobo\Warden\PayoutAccountResolver::class, \App\Escrow\PayoutAccounts::class);
        $this->app->bind(\App\Agent\AgentClient::class, \App\Agent\HttpAgentClient::class);
        // Live conditions: every Warden built in this app re-reads the limit and the allowlist at commit time (R5.4).
        $this->app->bind(\App\Escrow\BudgetCapCondition::class);
        $this->app->bind(\App\Escrow\SupplierAllowlistCondition::class);
        $this->app->tag([\App\Escrow\BudgetCapCondition::class, \App\Escrow\SupplierAllowlistCondition::class], \WardenKobo\Warden\Warden::LIVE_CONDITIONS_TAG);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // S1 (judge sign-up and sign-in) is drawn in the farm look; the package only supplies the form.
        config(['warden-kobo.judge.layout' => 'layouts.judge', 'warden-kobo.judge.home' => '/chat']);
        \App\Mcp\InputRunServer::registerAs('input-run', \App\Mcp\InputRunServer::REVIEWED_TOOLS);
    }
}
