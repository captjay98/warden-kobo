<?php

declare(strict_types=1);

use App\Escrow\PayoutAccounts;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Judge;

// 10B.6: the testing-only command the Playwright twin uses to swap a payout account after approval.

uses(DatabaseMigrations::class);

it('swaps the vendor payout account in a testing environment', function () {
    $judge = Judge::make();
    $before = PayoutAccounts::forParty((int) $judge->workspace_id, "seller:ws{$judge->workspace_id}")->fingerprint;

    $code = Artisan::call('wk:swap-payout', ['workspace' => (string) $judge->workspace_id]);

    expect($code)->toBe(0)
        ->and(PayoutAccounts::forParty((int) $judge->workspace_id, "seller:ws{$judge->workspace_id}")->fingerprint)->not->toBe($before);
});

it('refuses outside the testing environment', function () {
    $judge = Judge::make();
    app()->detectEnvironment(fn () => 'production');
    try {
        $code = Artisan::call('wk:swap-payout', ['workspace' => (string) $judge->workspace_id]);
    } finally {
        app()->detectEnvironment(fn () => 'testing'); // the migration teardown must not see production
    }

    expect($code)->toBe(1);
});
