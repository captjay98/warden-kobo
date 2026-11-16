<?php

declare(strict_types=1);

use App\Escrow\PayoutAccounts;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;

// 11B.5: the testing-only command the Playwright twin uses to swap the mill's payout account after approval.

uses(DatabaseMigrations::class);

it('swaps the Kano Feed Mill payout account in a testing environment', function () {
    $judge = Judge::make();
    $ref = DB::table('suppliers')->where('name', 'Kano Feed Mill')->value('party_ref');
    $before = PayoutAccounts::forParty((int) $judge->workspace_id, $ref)->fingerprint;

    $code = Artisan::call('wk:swap-payout', ['workspace' => (string) $judge->workspace_id]);

    expect($code)->toBe(0)->and(PayoutAccounts::forParty((int) $judge->workspace_id, $ref)->fingerprint)->not->toBe($before);
});

it('refuses outside the testing environment', function () {
    $judge = Judge::make();
    app()->detectEnvironment(fn () => 'production');
    try {
        $code = Artisan::call('wk:swap-payout', ['workspace' => (string) $judge->workspace_id]);
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }

    expect($code)->toBe(1);
});
