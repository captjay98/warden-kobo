<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// The shared ops panel (WardenKobo\Ops) is inherited as is; this app adds only its profile and the Listings, KYC & Refunds tab.

uses(RefreshDatabase::class);

afterEach(fn () => CurrentWorkspace::clear());

/** Staff exactly as `warden:staff` makes them: warden:member, then warden:grant. */
function mgStaff(string $phone, string $name, string $role, ?string $scope = null): WkUser
{
    expect(Artisan::call('warden:member', ['phone' => $phone, 'name' => $name, '--password' => 'staff-password-1']))->toBe(0);
    expect(Artisan::call('warden:grant', ['phone' => $phone, 'role' => $role] + ($scope === null ? [] : ['--scope' => $scope])))->toBe(0);

    return WkUser::where('phone', PhoneNumber::parse($phone))->firstOrFail();
}

function mgPlainMember(): WkUser
{
    return WkUser::forceCreate([
        'name' => 'Plain', 'email' => null, 'password' => 'x', 'kind' => 'member', 'phone' => '+2348031112222',
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

it('refuses a plain member and lets the three desks in', function () {
    $this->actingAs(mgPlainMember())->get('/ops')->assertForbidden();
    $this->actingAs(mgStaff('08030000301', 'Verification Desk', 'origin', 'kaduna'))->get('/ops')->assertOk();
    $this->actingAs(mgStaff('08030000302', 'Handover Desk', 'destination', 'kaduna'))->get('/ops')->assertOk();
    $this->actingAs(mgStaff('08030000303', 'MaiGida Dispute Resolver', 'resolver'))->get('/ops')->assertOk();
});

it('presents itself with the app profile', function () {
    $profile = app(OpsRegistry::class)->profile();
    expect($profile->appLabel)->toBe('MaiGida')->and($profile->entityLabel)->toBe('Letting')
        ->and($profile->roleLabel('seller'))->toBe('Landlord')
        ->and($profile->roleLabel('resolver'))->toBe('MaiGida Dispute Resolver')
        ->and($profile->resolveLink('ABC123'))->toBe('/app/')
        ->and($profile->proofUrl)->toBeNull();
    $this->actingAs(mgStaff('08030000303', 'MaiGida Dispute Resolver', 'resolver'))->get('/ops')->assertSee('MaiGida');
});

it('serves the Listings, KYC & Refunds tab to staff and refuses a plain member', function () {
    $staff = mgStaff('08030000303', 'MaiGida Dispute Resolver', 'resolver');
    DB::table('landlord_kyc_checks')->insert([
        'workspace_id' => Workspace::live()->id, 'user_id' => $staff->id, 'bank' => 'Sample Bank', 'account_number_masked' => '******4417',
        'account_number_hash' => str_repeat('a', 64), 'account_name' => 'Sample Landlord', 'provider' => 'sandbox', 'status' => 'verified',
        'created_at' => now(), 'updated_at' => now(),
    ]);
    $page = $this->actingAs($staff)->get('/ops/m/listings')->assertOk()->assertSee('Listings, KYC &amp; Refunds', false)
        ->assertSee('******4417')->getContent();
    expect($page)->not->toContain(str_repeat('a', 64));
    $this->actingAs($staff)->get('/ops')->assertSee('Listings, KYC &amp; Refunds', false);
    $this->actingAs(mgPlainMember())->get('/ops/m/listings')->assertForbidden();
});

it('links an escrow detail to the app root, the native resolve page', function () {
    $this->seed(\Database\Seeders\StateRulePackSeeder::class);
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    $judge = \Tests\Support\Judge::make();
    \Tests\Support\Judge::enter($judge);
    $rig = \WardenKobo\Heist\Rig::arm();
    $ref = (string) DB::table('warden_drafts')->where('id', $rig->draftId)->value('ref');

    $this->actingAs($judge)->get('/ops/escrows/'.$ref)->assertOk()->assertSee('href="/app/"', false);
});

it('refuses a bearer token on the custom tab', function () {
    $this->withHeader('Authorization', 'Bearer not-a-session')->get('/ops/m/listings')->assertForbidden();
});

it('keeps another workspace\'s rows out of the tab', function () {
    $staff = mgStaff('08030000303', 'MaiGida Dispute Resolver', 'resolver');
    $judge = \Tests\Support\Judge::make('Other');
    DB::table('landlord_kyc_checks')->insert([
        'workspace_id' => $judge->workspace_id, 'user_id' => $judge->id, 'bank' => 'Other Bank', 'account_number_masked' => '******9090',
        'account_number_hash' => str_repeat('b', 64), 'account_name' => 'Elsewhere', 'provider' => 'sandbox', 'status' => 'verified',
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs($staff)->get('/ops/m/listings')->assertOk()->assertDontSee('******9090')->assertDontSee('Elsewhere');
});
