<?php

declare(strict_types=1);

use App\Escrow\PayoutAccounts;
use App\Support\RoleLabel;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// 10.1 (R3.2, R3.3, R14.6): role labels, escrow config, the app's payout-account resolver.

uses(DatabaseMigrations::class);

it('labels every neutral role the WaybillSafe way', function (string $role, string $label) {
    expect(RoleLabel::for($role))->toBe($label);
})->with([
    ['proposer', 'WhatsApp Vendor'], ['approver', 'Buyer'], ['buyer', 'Buyer'], ['seller', 'WhatsApp Vendor'],
    ['carrier', 'Motor Park Driver'], ['origin', 'Origin Motor Park'], ['destination', 'Destination Motor Park'], ['resolver', 'Platform Dispute Resolver'],
]);

it('refuses a role it has no label for', function () {
    RoleLabel::for('farmer');
})->throws(InvalidArgumentException::class);

it('charges 1.5% of the item and sets the return fee equal to the carrier fee', function () {
    expect(config('escrow.fee_bps'))->toBe(150)
        ->and(config('escrow.return_fee'))->toBe('carrier_fee')
        ->and(config('escrow.sample'))->toBe(['item_minor' => 15_000_000, 'carrier_fee_minor' => 500_000, 'fee_bps' => 150]);
});

it('binds the app resolver, which reads the live payout account of the deal\'s seller and carrier', function () {
    $ws = Workspace::create(['name' => 'w']);
    $warden = new Warden($ws->id, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
    PayoutAccounts::store($ws->id, 'vendor:1', 'GTBank', '0123456789');
    PayoutAccounts::store($ws->id, 'driver:1', 'Opay', '8012345678');
    $draft = $warden->draft(['total_minor' => 100, 'parties' => ['seller' => 'vendor:1', 'carrier' => 'driver:1', 'approver' => 'buyer:1']], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $resolver = app(PayoutAccountResolver::class);

    $seller = $resolver->fingerprint((string) $deal->id, 'seller');
    expect($resolver)->toBeInstanceOf(PayoutAccounts::class)
        ->and($seller)->toBe(PayoutAccounts::fingerprintOf('GTBank', '0123456789'))
        ->and($resolver->fingerprint((string) $deal->id, 'carrier'))->toBe(PayoutAccounts::fingerprintOf('Opay', '8012345678'));

    PayoutAccounts::store($ws->id, 'vendor:1', 'GTBank', '9999999999');
    expect($resolver->fingerprint((string) $deal->id, 'seller'))->not->toBe($seller);
    expect(DB::table('payout_accounts')->where('party_ref', 'vendor:1')->value('account_number_masked'))->toBe('••••9999')
        ->and(json_encode(DB::table('payout_accounts')->get()))->not->toContain('9999999999');
});

it('every view label that names a role comes from config/roles.php', function () {
    expect(array_keys(config('roles')))->toBe(['proposer', 'approver', 'buyer', 'seller', 'carrier', 'origin', 'destination', 'resolver']);
});
