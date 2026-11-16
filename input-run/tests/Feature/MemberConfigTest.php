<?php

declare(strict_types=1);

use App\Support\RoleLabel;
use App\Support\RoleScreens;
use WardenKobo\Auth\WkUser;

// 18.1 (R22.5, design 20.1): how each role is filled and the screen it opens; a real session is a member.

it('uses the package member model as the auth provider, so a browser session is a member (17.4 finding)', function () {
    expect(config('auth.providers.users.model'))->toBe(WkUser::class);
});

it('says how each InputRun role is filled', function () {
    $modes = collect(config('roles'))->map(fn (array $r): string => $r['mode'])->all();

    expect($modes)->toBe([
        'proposer' => 'self_serve', 'approver' => 'self_serve', 'buyer' => 'self_serve', 'seller' => 'owner',
        'carrier' => 'invited', 'origin' => 'owner', 'destination' => 'self_serve', 'resolver' => 'owner',
    ]);
});

it('keeps the labels the screens use', function (string $role, string $label) {
    expect(RoleLabel::for($role))->toBe($label);
})->with([['approver', 'Farmer'], ['seller', 'Feed Mill'], ['carrier', 'Haulage Truck Driver'], ['resolver', 'Platform Arbiter']]);

it('opens the screen of the role for the state', function () {
    expect(RoleScreens::route('seller', 'funded'))->toBe('orders.dispatch')
        ->and(RoleScreens::route('seller', 'return_at_origin'))->toBe('orders.collect')
        ->and(RoleScreens::route('buyer', 'arrived'))->toBe('orders.gate')
        ->and(RoleScreens::route('carrier', 'arrived'))->toBe('orders.code')
        ->and(RoleScreens::route('resolver', 'disputed_pending_resolution'))->toBe('orders.resolve');
});
