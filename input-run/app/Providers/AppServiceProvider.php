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
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // S1 (judge sign-up and sign-in) is drawn in the farm look; the package only supplies the form.
        config(['warden-kobo.judge.layout' => 'layouts.judge']);
    }
}
