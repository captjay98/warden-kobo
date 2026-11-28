<?php

declare(strict_types=1);

use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\Workspace;

// Fix round 7 (server): a caretaker is never paid a fee (the kind is stored when the landlord invites, not inferred from the
// fee), the flat names who listed it, the invite names its kind, My lettings says which lettings are open, refund_due has one message.
// Uses the f6* helpers of Fix6ServerTest (run the Feature folder, as Fix6bServerTest does).

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
});

function f7Listing(array $over = []): array
{
    return $over + [
        'title' => '2-bed flat, Barnawa', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ];
}

/** A landlord with a verified meter and one linked carrier of the given kind. Returns [landlord, carrier]. */
function f7Linked(string $kind): array
{
    [$landlord, $carrier] = f6Landlord($kind);
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();

    return [$landlord, $carrier];
}

// N2 ------------------------------------------------------------------------------------------------------------------

test('a caretaker posting a listing with a fee is refused with a plain 422, and with no fee is accepted', function (): void {
    [$landlord, $caretaker] = f7Linked('caretaker');
    Sanctum::actingAs($caretaker);

    $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlord->phone, 'agency_fee_minor' => 12_000_000]))
        ->assertStatus(422)->assertJsonPath('error.fields.violations.0.code', 'caretaker_fee');
    $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlord->phone, 'agency_fee_bps' => 1000]))->assertStatus(422);

    $id = $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlord->phone]))->assertCreated()->json('data.id');
    $this->getJson("/api/v1/listings/{$id}")->assertOk()->assertJsonPath('data.agency_fee_minor', 0)->assertJsonPath('data.verified.role', 'caretaker');
});

test('a caretaker drafting a letting pays the caretaker nothing, and a listing that carries a fee cannot be drafted through one', function (): void {
    [$landlord, $caretaker] = f7Linked('caretaker');
    Sanctum::actingAs($caretaker);
    $id = $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlord->phone]))->assertCreated()->json('data.id');
    [, $phone] = f6Member('Tenant '.random_int(1, 9999));
    Sanctum::actingAs($caretaker);
    $res = $this->postJson('/api/v1/lettings', ['listing_id' => $id, 'tenant_phone' => $phone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])->assertCreated();
    expect($res->json('data.agency_fee_minor'))->toBe(0)->and($res->json('data.total_hold_minor'))->toBe(120_000_000);

    // The landlord's own listing with a fee, drafted while the only linked carrier is a caretaker: refused, no fee is paid.
    Sanctum::actingAs($landlord);
    $feeId = $this->postJson('/api/v1/listings', f7Listing(['agency_fee_minor' => 12_000_000, 'street_address' => '9 Other Road']))->assertCreated()->json('data.id');
    $this->postJson('/api/v1/lettings', ['listing_id' => $feeId, 'tenant_phone' => $phone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])
        ->assertStatus(422)->assertJsonPath('error.fields.violations.0.code', 'caretaker_fee');
});

test('an agent still earns the fee, and an agent listing at no fee still reads agent (the kind is stored, not inferred)', function (): void {
    [$landlord, $agent] = f7Linked('agent');
    Sanctum::actingAs($agent);
    $paid = $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlord->phone, 'agency_fee_minor' => 12_000_000]))->assertCreated()->json('data.id');
    $free = $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlord->phone, 'street_address' => '3 Free Road']))->assertCreated()->json('data.id');

    $this->getJson("/api/v1/listings/{$paid}")->assertJsonPath('data.verified.role', 'agent');
    $this->getJson("/api/v1/listings/{$free}")->assertJsonPath('data.verified.role', 'agent');
});

// N1 ------------------------------------------------------------------------------------------------------------------

test('the flat names who listed it, apart from the landlord, for each role', function (): void {
    [$landlord, $caretaker] = f7Linked('caretaker');
    Sanctum::actingAs($landlord);
    $own = $this->postJson('/api/v1/listings', f7Listing())->assertCreated()->json('data.id');
    $viaCaretaker = (function () use ($landlord, $caretaker) {
        Sanctum::actingAs($caretaker);

        return test()->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlord->phone, 'street_address' => '5 Care Road']))->assertCreated()->json('data.id');
    })();

    $this->getJson("/api/v1/listings/{$own}")->assertOk()
        ->assertJsonPath('data.listed_by', ['name' => $landlord->name, 'role' => 'landlord'])
        ->assertJsonPath('data.landlord', ['name' => $landlord->name, 'linked' => true]);
    $this->getJson("/api/v1/listings/{$viaCaretaker}")->assertOk()
        ->assertJsonPath('data.listed_by', ['name' => $caretaker->name, 'role' => 'caretaker'])
        ->assertJsonPath('data.landlord', ['name' => $landlord->name, 'linked' => true]);

    [$landlord2, $agent] = f7Linked('agent');
    Sanctum::actingAs($agent);
    $viaAgent = $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlord2->phone, 'agency_fee_minor' => 12_000_000]))->assertCreated()->json('data.id');
    $this->getJson("/api/v1/listings/{$viaAgent}")->assertOk()
        ->assertJsonPath('data.listed_by', ['name' => $agent->name, 'role' => 'agent'])
        ->assertJsonPath('data.landlord.name', $landlord2->name);
});

// N6 ------------------------------------------------------------------------------------------------------------------

test('the invite the carrier sees says its kind and the landlord name; an invite sent without a kind is an agent invite', function (): void {
    [$landlord] = f6Member('Landlord '.random_int(1, 9999));
    [$care, $carePhone] = f6Member('Care '.random_int(1, 9999));
    [$agent, $agentPhone] = f6Member('Agent '.random_int(1, 9999));
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/agents/invite', ['phone' => $carePhone, 'kind' => 'caretaker'])->assertCreated()->assertJsonPath('data.kind', 'caretaker');
    $this->postJson('/api/v1/agents/invite', ['phone' => $agentPhone])->assertCreated()->assertJsonPath('data.kind', 'agent');
    $this->postJson('/api/v1/agents/invite', ['phone' => $agentPhone, 'kind' => 'driver'])->assertStatus(422);

    Sanctum::actingAs($care);
    $this->getJson('/api/v1/agents/invites')->assertOk()
        ->assertJsonPath('data.0.kind', 'caretaker')->assertJsonPath('data.0.landlord_name', $landlord->name)->assertJsonPath('data.0.from_name', $landlord->name);
    Sanctum::actingAs($agent);
    $this->getJson('/api/v1/agents/invites')->assertJsonPath('data.0.kind', 'agent');
});

// N4 ------------------------------------------------------------------------------------------------------------------

test('is_open is false once the deal is in a terminal state', function (): void {
    [, $tenant, , $ref] = f6Locked();
    f6Checkout($tenant, $ref)->assertOk();
    f6Transfer($ref, 120_000_000, 701)->assertOk()->assertJsonPath('data.credited', true);
    Sanctum::actingAs($tenant);
    $this->getJson("/api/v1/lettings/{$ref}")->assertJsonPath('data.is_open', true);

    DB::table('escrow_deals')->where('id', DB::table('lettings')->where('ref', $ref)->value('deal_id'))->update(['state' => 'completed_released']);
    $this->getJson("/api/v1/lettings/{$ref}")->assertJsonPath('data.is_open', false);
    $row = collect($this->getJson('/api/v1/lettings')->json('data.lettings'))->firstWhere('ref', $ref);
    expect($row['is_open'])->toBeFalse();
});

test('is_open is false on a refund_due letting, and the transfer carries one refund_message', function (): void {
    [$landlord, , , $refA] = f6Locked();
    [$tenantB, $phoneB] = f6Member('Tenant B');
    $refB = f6Draft($landlord, $phoneB, 'Flat B', ['2027-06-01', '2028-05-31']);
    f6Lock($landlord, $refB)->assertOk();
    f6Checkout($tenantB, $refB)->assertOk();
    f6Transfer($refB, 48_000_000, 711)->assertOk();
    $tenantA = WkUser::query()->findOrFail(DB::table('lettings')->where('ref', $refA)->value('tenant_user_id'));
    f6Checkout($tenantA, $refA)->assertOk();
    f6Transfer($refA, 120_000_000, 712)->assertOk();
    f6Transfer($refB, 72_000_000, 713)->assertOk()->assertJsonPath('data.reason', 'double_letting');

    Sanctum::actingAs($tenantB);
    $data = $this->getJson("/api/v1/lettings/{$refB}")->assertOk()->json('data');
    expect($data['is_open'])->toBeFalse()->and($data['transfer']['state'])->toBe('refund_due')
        ->and($data['transfer']['refund_message'])->toBeString()->toContain('1,200,000')->toContain('returned')
        ->and($data['transfer']['refunds'])->not->toBeEmpty();
});

test('refund_message is null when no refund is due', function (): void {
    [, $tenant, , $ref] = f6Locked();
    Sanctum::actingAs($tenant);
    $transfer = $this->getJson("/api/v1/lettings/{$ref}")->json('data.transfer');
    expect(array_key_exists('refund_message', $transfer))->toBeTrue()->and($transfer['refund_message'])->toBeNull();
});

// Fix 7b ----------------------------------------------------------------------------------------------------------------

test('/me lists the caller\'s own carrier links with their kind, and nothing for a member with none', function (): void {
    [$landlord, $caretaker] = f6Landlord('caretaker');
    [$landlord2, $agent] = f6Landlord('agent');
    [$plain] = f6Member('Plain '.random_int(1, 9999));

    Sanctum::actingAs($caretaker);
    expect($this->getJson('/api/v1/me')->assertOk()->json('data.user.carrier_links'))->toBe([['landlord_name' => $landlord->name, 'kind' => 'caretaker']]);
    Sanctum::actingAs($agent);
    expect($this->getJson('/api/v1/me')->json('data.user.carrier_links'))->toBe([['landlord_name' => $landlord2->name, 'kind' => 'agent']]);
    Sanctum::actingAs($landlord);
    expect($this->getJson('/api/v1/me')->json('data.user.carrier_links'))->toBe([]);
    Sanctum::actingAs($plain);
    expect($this->getJson('/api/v1/me')->json('data.user.carrier_links'))->toBe([]);
});

test('the kind follows the landlord named: one person agent for one landlord and caretaker for another', function (): void {
    [$landlordA, $both] = f7Linked('agent');
    [$landlordB] = f6Member('Landlord B '.random_int(1, 9999));
    Sanctum::actingAs($landlordB);
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334466'])->assertOk();
    $this->postJson('/api/v1/agents/invite', ['phone' => $both->phone, 'kind' => 'caretaker'])->assertCreated();
    Sanctum::actingAs($both);
    $invite = collect($this->getJson('/api/v1/agents/invites')->json('data'))->firstWhere('landlord_name', $landlordB->name);
    $this->postJson("/api/v1/agents/invites/{$invite['id']}/accept", [])->assertOk();

    expect(collect($this->getJson('/api/v1/me')->json('data.user.carrier_links'))->pluck('kind', 'landlord_name')->all())
        ->toBe([$landlordA->name => 'agent', $landlordB->name => 'caretaker']);

    $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlordA->phone, 'agency_fee_minor' => 12_000_000]))->assertCreated();
    $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlordB->phone, 'agency_fee_minor' => 12_000_000]))
        ->assertStatus(422)->assertJsonPath('error.fields.violations.0.code', 'caretaker_fee');
    $this->postJson('/api/v1/listings', f7Listing(['landlord_phone' => $landlordB->phone]))->assertCreated();
});
