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
    ['proposer', 'Online vendor'], ['approver', 'Buyer'], ['buyer', 'Buyer'], ['seller', 'Online vendor'],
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
    PayoutAccounts::store($ws->id, 'vendor:1', 'Sample Bank', '0123456789');
    PayoutAccounts::store($ws->id, 'driver:1', 'Demo Wallet', '8012345678');
    $draft = $warden->draft(['total_minor' => 100, 'parties' => ['seller' => 'vendor:1', 'carrier' => 'driver:1', 'approver' => 'buyer:1']], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $resolver = app(PayoutAccountResolver::class);
    expect($resolver)->toBeInstanceOf(\WardenKobo\Accounts\MemberPayoutAccountResolver::class);

    $seller = $resolver->fingerprint((string) $deal->id, 'seller');
    expect($seller)->toBe(PayoutAccounts::fingerprintOf('Sample Bank', '0123456789'))
        ->and($resolver->fingerprint((string) $deal->id, 'carrier'))->toBe(PayoutAccounts::fingerprintOf('Demo Wallet', '8012345678'));

    PayoutAccounts::store($ws->id, 'vendor:1', 'Sample Bank', '9999999999');
    expect($resolver->fingerprint((string) $deal->id, 'seller'))->not->toBe($seller);
    expect(DB::table('payout_accounts')->where('party_ref', 'vendor:1')->value('account_number_masked'))->toBe('••••9999')
        ->and(json_encode(DB::table('payout_accounts')->get()))->not->toContain('9999999999');
});

it('every view label that names a role comes from config/roles.php', function () {
    expect(array_keys(config('roles')))->toBe(['proposer', 'approver', 'buyer', 'seller', 'carrier', 'origin', 'destination', 'resolver']);
});

// 17.1 (R22.5, design 20.1): each role says how it is filled and which screen it opens; the package reads neither.
it('declares how each role is filled: vendor and buyer self-serve, driver invited, park staff and resolver owner-assigned', function () {
    $modes = array_map(fn (array $role): string => $role['mode'], config('roles'));

    expect($modes)->toBe([
        'proposer' => 'self_serve', 'approver' => 'self_serve', 'buyer' => 'self_serve', 'seller' => 'self_serve',
        'carrier' => 'invited', 'origin' => 'owner', 'destination' => 'owner', 'resolver' => 'owner',
    ]);
});

it('names a route for the screen of each role and state, and every route exists', function () {
    foreach (config('roles') as $role => $entry) {
        expect($entry['screen'])->toHaveKey('default');
        foreach ($entry['screen'] as $state => $route) {
            expect(\Illuminate\Support\Facades\Route::has($route))->toBeTrue("{$role}/{$state} names missing route {$route}");
        }
    }
});

it('resolves the screen of a role for a deal state, falling back to its default', function () {
    expect(\App\Support\RoleScreens::route('buyer', 'drafted'))->toBe('deals.pay')
        ->and(\App\Support\RoleScreens::route('buyer', 'arrived'))->toBe('deals.parcel')
        ->and(\App\Support\RoleScreens::route('buyer', 'funded'))->toBe('deals.track')
        ->and(\App\Support\RoleScreens::route('seller', 'funded'))->toBe('deals.dispatch')
        ->and(\App\Support\RoleScreens::route('carrier', 'arrived'))->toBe('deals.code')
        ->and(\App\Support\RoleScreens::route('resolver', 'disputed_pending_resolution'))->toBe('deals.resolve');
});
