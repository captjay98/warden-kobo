<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Members;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Workspace\CurrentWorkspace;

// The shared ops panel (WardenKobo\Ops) is inherited as is; this app adds only its profile and the Carriers & Links tab.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

/** Staff exactly as `warden:staff` makes them: warden:member, then warden:grant. */
function wbStaff(string $phone, string $name, string $role, ?string $scope = null): \WardenKobo\Auth\WkUser
{
    expect(Artisan::call('warden:member', ['phone' => $phone, 'name' => $name, '--password' => 'staff-password-1']))->toBe(0);
    expect(Artisan::call('warden:grant', ['phone' => $phone, 'role' => $role] + ($scope === null ? [] : ['--scope' => $scope])))->toBe(0);

    return \WardenKobo\Auth\WkUser::where('phone', \WardenKobo\Accounts\PhoneNumber::parse($phone))->firstOrFail();
}

it('refuses a plain member and lets the resolver, origin and destination desks in', function () {
    $this->actingAs(Members::make('Plain'))->get('/ops')->assertForbidden();
    $this->actingAs(wbStaff('08030000103', 'Dispute Resolver', 'resolver'))->get('/ops')->assertOk();
    $this->actingAs(wbStaff('08030000101', 'Jibowu Park Staff', 'origin', 'jibowu'))->get('/ops')->assertOk();
    $this->actingAs(wbStaff('08030000102', 'Kawo Park Staff', 'destination', 'kawo'))->get('/ops')->assertOk();
});

it('presents itself with the app profile', function () {
    $profile = app(OpsRegistry::class)->profile();
    expect($profile->appLabel)->toBe('WaybillSafe')->and($profile->entityLabel)->toBe('Deal')
        ->and($profile->roleLabel('carrier'))->toBe('Motor Park Driver')
        ->and($profile->roleLabel('resolver'))->toBe('Platform Dispute Resolver')
        ->and($profile->resolveLink('ABC123'))->toBe(route('deals.resolve', 'ABC123', false))
        ->and($profile->proofLink(7))->toContain('/proofs/7/photo')->toContain('signature=');
    $this->actingAs(wbStaff('08030000103', 'Dispute Resolver', 'resolver'))->get('/ops')->assertSee('WaybillSafe');
});

it('serves the Carriers & Links tab to staff and refuses a plain member', function () {
    ['vendor' => $vendor, 'driver' => $driver] = Members::trio();
    $staff = wbStaff('08030000103', 'Dispute Resolver', 'resolver');
    $page = $this->actingAs($staff)->get('/ops/m/carriers')->assertOk()->assertSee('Carriers &amp; Links', false)
        ->assertSee($vendor->name)->assertSee($driver->name)->getContent();
    expect($page)->not->toContain('token')->not->toContain($driver->phone);
    $this->actingAs($staff)->get('/ops')->assertSee('Carriers &amp; Links', false);
    $this->actingAs(Members::make('Plain'))->get('/ops/m/carriers')->assertForbidden();
});

it('links an escrow detail to the app resolve page', function () {
    $w = Members::trio();
    $draft = Members::draft($w['vendor'], $w['driver']);
    Members::claim($w['buyer'], $draft);
    \Livewire\Livewire::actingAs($w['buyer'])->test(\App\Livewire\DealApproval::class, ['ref' => $draft->ref])->call('approve');
    $staff = wbStaff('08030000103', 'Dispute Resolver', 'resolver');
    $this->actingAs($staff)->get('/ops/escrows/'.$draft->ref)->assertOk()->assertSee('/deals/'.$draft->ref.'/resolve');
});

it('refuses a bearer token on the custom tab', function () {
    $this->withHeader('Authorization', 'Bearer not-a-session')->get('/ops/m/carriers')->assertForbidden();
});
