<?php

declare(strict_types=1);

use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\Workspace;

// Fix round 1 for screens 08 to 13: what the invite names, and what a tenant may see of the landlord's payout.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
});

/** Sign up and verify the phone over the API. Returns [user, phone]. */
function fxMember(string $name): array
{
    $phone = '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT);
    $res = test()->postJson('/api/v1/auth/register', ['name' => $name, 'phone' => $phone, 'password' => 'correct-horse-staple'])->assertCreated();
    $user = WkUser::query()->findOrFail($res->json('data.user.id'));
    Sanctum::actingAs($user);
    $text = json_encode(test()->getJson('/api/v1/inbox')->assertOk()->json('data'), JSON_THROW_ON_ERROR);
    preg_match('/\b(\d{6})\b/', $text, $m);
    test()->postJson('/api/v1/auth/otp/verify', ['code' => $m[1]])->assertOk();

    return [$user->refresh(), $phone];
}

/** A landlord with a bank and a meter, a listing in Barnawa GRA and a draft letting for a tenant. [landlord, tenant, ref, listingId] */
function fxLetting(): array
{
    [$landlord, $landlordPhone] = fxMember('Landlord Bello');
    [$tenant, $tenantPhone] = fxMember('Tenant Ada');
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();
    test()->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();
    $listingId = test()->postJson('/api/v1/listings', [
        'title' => '2-Bed Flat', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA', 'street_address' => '12 Kachia Road',
        'rent_minor' => 120_000_000, 'agency_fee_bps' => 0, 'caution_minor' => 0, 'landlord_phone' => $landlordPhone,
    ])->assertCreated()->json('data.id');
    $ref = test()->postJson('/api/v1/lettings', ['listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])->assertCreated()->json('data.ref');

    return [$landlord, $tenant, $ref, $listingId];
}

// 08 · the invite names the place and the landlord who verified the flat -----------------------------------------------------

test('an invite made from a listing carries that listing\'s place and its landlord\'s verification, not the sharer\'s', function (): void {
    [, , , $listingId] = fxLetting();
    [$sharer] = fxMember('Sharer Zainab');
    Sanctum::actingAs($sharer);

    $invite = $this->postJson('/api/v1/listings/import', ['raw_text' => '2-Bed Flat. Rent ₦1,200,000 per year.', 'listing_id' => $listingId])->assertOk()->json('data.invite');

    expect($invite['location'])->toBe('Barnawa GRA, Kaduna')->and($invite['flat'])->toBe('2-Bed Flat')
        ->and($invite['verified']['landlord_name'])->toBe('Landlord Bello')
        ->and($invite['verified']['meter_masked'])->toMatch('/^•+4455$/u');
    expect(json_encode($invite))->not->toContain('041122334455');
});

test('an invite made from a paste carries the place the paste names, and null when it names none', function (): void {
    [$member] = fxMember('Pasting Member');
    Sanctum::actingAs($member);

    $named = $this->postJson('/api/v1/listings/import', ['raw_text' => '2 bedroom flat at Barnawa GRA, Kaduna. Rent ₦1,200,000 per year.'])->assertOk()->json('data.invite');
    $none = $this->postJson('/api/v1/listings/import', ['raw_text' => 'Rent ₦1,200,000 per year.'])->assertOk()->json('data.invite');

    expect($named['location'])->toBe('Barnawa GRA, Kaduna')->and($named['flat'])->toBe('2-Bed Flat')->and($none['location'])->toBeNull()->and($none['flat'])->toBe('Flat');
});

test('an unknown listing id is refused, never guessed', function (): void {
    [$member] = fxMember('Pasting Member');
    Sanctum::actingAs($member);

    $this->postJson('/api/v1/listings/import', ['raw_text' => 'Rent ₦1,200,000 per year.', 'listing_id' => 999_999])->assertStatus(422);
});

// 10 · the tenant sees the landlord's masked payout and a Verified flag once the landlord has locked --------------------------

test('a tenant sees the landlord\'s masked payout and verified flag only after the landlord locked', function (): void {
    [$landlord, $tenant, $ref] = fxLetting();

    Sanctum::actingAs($tenant);
    $before = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data');
    expect($before['landlord_payout'])->toBeNull()->and($before['landlord_verified'])->toBeFalse();

    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();

    Sanctum::actingAs($tenant);
    $after = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data');
    expect($after['landlord_payout'])->toEndWith('••••6789')->and($after['landlord_verified'])->toBeTrue();
    expect(json_encode($after))->not->toContain('0123456789');
});

test('a stranger gets no letting and so no payout line', function (): void {
    [$landlord, , $ref] = fxLetting();
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();

    [$stranger] = fxMember('Stranger');
    Sanctum::actingAs($stranger);
    $this->getJson("/api/v1/lettings/{$ref}")->assertStatus(404);
});
