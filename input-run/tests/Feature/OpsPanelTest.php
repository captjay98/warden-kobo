<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Tests\Support\Judge;
use Tests\Support\Members;
use Tests\Support\Orders;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Ops\OpsRegistry;
use WardenKobo\Workspace\CurrentWorkspace;

// The shared ops panel (WardenKobo\Ops) is inherited as is; this app adds only its profile and the Suppliers & Catalog tab.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

/** Staff exactly as `warden:staff` makes them: warden:member, then warden:grant (none for a driver). */
function irStaff(string $phone, string $name, ?string $role = null, ?string $scope = null): WkUser
{
    Members::live();
    expect(Artisan::call('warden:member', ['phone' => $phone, 'name' => $name, '--password' => 'staff-password-1']))->toBe(0);
    if ($role !== null) {
        expect(Artisan::call('warden:grant', ['phone' => $phone, 'role' => $role] + ($scope === null ? [] : ['--scope' => $scope])))->toBe(0);
    }

    return WkUser::where('phone', PhoneNumber::parse($phone))->firstOrFail();
}

it('lets only the Platform Arbiter through; the mill staff and the truck driver get 403', function () {
    $this->actingAs(Members::make('Plain'))->get('/ops')->assertForbidden();
    $this->actingAs(irStaff('08030000201', 'Kano Feed Mill Staff', 'seller', 'supplier:'.Members::supplierId()))->get('/ops')->assertForbidden();
    $this->actingAs(irStaff('08030000202', 'Haulage Truck Driver'))->get('/ops')->assertForbidden();
    $this->actingAs(irStaff('08030000203', 'Platform Arbiter', 'resolver'))->get('/ops')->assertOk();
});

it('presents itself with the app profile', function () {
    $profile = app(OpsRegistry::class)->profile();
    expect($profile->appLabel)->toBe('InputRun')->and($profile->entityLabel)->toBe('Order')
        ->and($profile->roleLabel('seller'))->toBe('Feed Mill')
        ->and($profile->roleLabel('resolver'))->toBe('Platform Arbiter')
        ->and($profile->resolveLink('ABC123'))->toBe(route('orders.resolve', 'ABC123', false))
        ->and($profile->proofLink(7))->toContain('/proofs/7/photo')->toContain('signature=');
    $this->actingAs(irStaff('08030000203', 'Platform Arbiter', 'resolver'))->get('/ops')->assertSee('InputRun');
});

it('serves the Suppliers & Catalog tab to the arbiter and refuses a plain member', function () {
    $arbiter = irStaff('08030000203', 'Platform Arbiter', 'resolver');
    $page = $this->actingAs($arbiter)->get('/ops/m/suppliers')->assertOk()->assertSee('Suppliers &amp; Catalog', false)
        ->assertSee('Sample Feed Mill Catalog')->assertSee('Kano Feed Mill')->getContent();
    expect($page)->toMatch('/[\d,]+ kobo/');
    $this->actingAs($arbiter)->get('/ops')->assertSee('Suppliers &amp; Catalog', false);
    $this->actingAs(Members::make('Plain'))->get('/ops/m/suppliers')->assertForbidden();
});

it('links an order detail to the app resolve page', function () {
    $judge = Judge::make('Ada', true);
    $f = Orders::funded($judge);
    $this->actingAs($judge)->get('/ops/escrows/'.$f['draft']->ref)->assertOk()->assertSee('/orders/'.$f['draft']->ref.'/resolve');
});

it('refuses a bearer token on the custom tab', function () {
    $this->withHeader('Authorization', 'Bearer not-a-session')->get('/ops/m/suppliers')->assertForbidden();
});

it('masks codes typed into an order request', function () {
    $staff = irStaff('08030000203', 'Platform Arbiter', 'resolver');
    DB::table('order_requests')->insert([
        'workspace_id' => $staff->workspace_id, 'request_text' => 'Code 482913 for the gate', 'budget_cap_minor' => 50_000_000,
        'created_at' => now(), 'updated_at' => now(),
    ]);

    $this->actingAs($staff)->get('/ops/m/suppliers')->assertOk()->assertDontSee('482913')->assertSee('for the gate');
});
