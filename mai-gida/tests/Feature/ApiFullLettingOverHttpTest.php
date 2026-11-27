<?php

declare(strict_types=1);

use App\Models\VirtualAccount;
use App\Services\Payments\SandboxVirtualAccount;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// The whole letting the way the Flutter app has to do it: HTTP only, no package call from the test. Three members sign
// up, the landlord verifies their bank and property and links their agent, lists the flat, drafts and locks the deed,
// the tenant checks out and the bank transfer lands, the landlord marks the flat ready, the agent confirms the keys on
// site, the tenant reveals the codes and the agent enters the release code. Every step here is a request the app makes.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
});

/** Sign up over the API and verify the phone with the code from the member's own inbox. Returns [token-holder user, phone]. */
function httpMember(string $name): array
{
    $phone = '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT);
    $res = test()->postJson('/api/v1/auth/register', ['name' => $name, 'phone' => $phone, 'password' => 'correct-horse-staple'])->assertCreated();
    $user = WkUser::query()->findOrFail($res->json('data.user.id'));
    Sanctum::actingAs($user);

    $inbox = test()->getJson('/api/v1/inbox')->assertOk()->json('data');
    $text = json_encode($inbox, JSON_THROW_ON_ERROR);
    expect(preg_match('/\b(\d{6})\b/', $text, $m))->toBe(1, "{$name}: no verification code in the in-app inbox");
    test()->postJson('/api/v1/auth/otp/verify', ['code' => $m[1]])->assertOk()->assertJsonPath('data.verified', true);

    return [$user->refresh(), $phone];
}

test('a full letting runs over HTTP alone, from sign-up to the release code', function (): void {
    [$landlord] = httpMember('Landlord');
    [$agent, $agentPhone] = httpMember('Agent');
    [$tenant, $tenantPhone] = httpMember('Tenant');

    // The landlord and the agent each verify a bank account (NUBAN + NIN). That also saves the payout account.
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();
    Sanctum::actingAs($agent);
    $this->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();

    // The landlord invites their agent by phone; the agent accepts from their invites.
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/agents/invite', ['phone' => $agentPhone])->assertCreated();
    Sanctum::actingAs($agent);
    $invites = $this->getJson('/api/v1/agents/invites')->assertOk()->json('data');
    expect($invites)->toHaveCount(1);
    $this->postJson('/api/v1/agents/invites/'.$invites[0]['id'].'/accept', [])->assertOk();
    Sanctum::actingAs($landlord);
    $agents = $this->getJson('/api/v1/agents')->assertOk()->json('data');
    expect(array_column($agents, 'id'))->toBe([(int) $agent->id]);

    // List the flat with that agent, draft the deed for the tenant (found by phone), and lock it.
    $listingId = $this->postJson('/api/v1/listings', [
        'title' => '2-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B', 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 0, 'caution_minor' => 0, 'agent_user_id' => (int) $agent->id,
    ])->assertCreated()->json('data.id');
    $ref = $this->postJson('/api/v1/lettings', [
        'listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31',
    ])->assertCreated()->json('data.ref');
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();

    // The tenant checks out; the sandbox bank transfer lands on the dedicated account (the bank's own webhook).
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();
    $va = VirtualAccount::query()->where('letting_id', DB::table('lettings')->where('ref', $ref)->value('id'))->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va);
    $this->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')])
        ->assertOk()->assertJsonPath('data.credited', true);
    expect($this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data.deal_state'))->toBe('funded');

    // Handover: the landlord marks the flat ready, the agent confirms the keys on site, the tenant reveals the codes.
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($agent);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk();
    Sanctum::actingAs($tenant);
    $codes = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertOk()->json('data');

    // The tenant reads the release code out; the agent enters it. Rent to the landlord, the fee to the agent.
    Sanctum::actingAs($agent);
    $this->postJson("/api/v1/lettings/{$ref}/codes/submit", ['kind' => 'release', 'code' => $codes['release'], 'key' => 'http-release-1'])
        ->assertOk()->assertJsonPath('data.to', 'completed_released');

    $credit = fn (string $ref): int => (int) DB::table('kobo_entries')->join('kobo_accounts', 'kobo_accounts.id', '=', 'kobo_entries.account_id')
        ->where('kobo_accounts.ref', $ref)->where('kobo_entries.direction', 'credit')->sum('kobo_entries.amount_minor');
    expect($credit('user:'.$landlord->id))->toBe(120_000_000)->and($credit('user:'.$agent->id))->toBe(12_000_000);
    expect(Warden::class)->toBeString();
});

test('an agent cannot accept an invite sent to another phone, and gets the error envelope', function (): void {
    [$landlord] = httpMember('Landlord');
    [$agent, $agentPhone] = httpMember('Agent');
    [$other] = httpMember('Other');

    Sanctum::actingAs($landlord);
    $inviteId = $this->postJson('/api/v1/agents/invite', ['phone' => $agentPhone])->assertCreated()->json('data.invite_id');

    Sanctum::actingAs($other);
    expect($this->getJson('/api/v1/agents/invites')->assertOk()->json('data'))->toBe([]);
    $this->postJson("/api/v1/agents/invites/{$inviteId}/accept", [])->assertStatus(422)
        ->assertJsonPath('ok', false)->assertJsonPath('error.code', 'VALIDATION_ERROR');

    Sanctum::actingAs($landlord);
    expect($this->getJson('/api/v1/agents')->assertOk()->json('data'))->toBe([]);
});

test('a flat posted without an agent uses the landlord\'s default linked agent, and an agency fee with no agent is refused', function (): void {
    [$landlord] = httpMember('Landlord');
    [$agent, $agentPhone] = httpMember('Agent');
    [, $tenantPhone] = httpMember('Tenant');
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();
    $flat = fn (): int => $this->postJson('/api/v1/listings', [
        'title' => '2-bed flat', 'state' => 'KD', 'city' => 'Kaduna', 'street_address' => '12 Kachia Road', 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ])->assertCreated()->json('data.id');
    $draft = fn (int $listingId) => $this->postJson('/api/v1/lettings', [
        'listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31',
    ]);

    // No agent linked yet: an agency fee with nobody to pay it would make a deed that can never be released.
    $draft($flat())->assertStatus(422)->assertJsonPath('ok', false);

    Sanctum::actingAs($agent);
    $this->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/agents/invite', ['phone' => $agentPhone])->assertCreated();
    Sanctum::actingAs($agent);
    $this->postJson('/api/v1/agents/invites/'.$this->getJson('/api/v1/agents/invites')->json('data.0.id').'/accept', [])->assertOk();

    Sanctum::actingAs($landlord);
    $letting = $draft($flat())->assertCreated()->json('data');
    expect((int) DB::table('lettings')->where('ref', $letting['ref'])->value('agent_user_id'))->toBe((int) $agent->id);
});

test('a tenant one-tap locks a direct flat for themselves, but cannot name anyone else', function (): void {
    [$landlord] = httpMember('Landlord');
    [$agent, $agentPhone] = httpMember('Agent');
    [$tenant] = httpMember('Tenant');
    [, $otherPhone] = httpMember('Other');
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();
    Sanctum::actingAs($agent);
    $this->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/agents/invite', ['phone' => $agentPhone])->assertCreated();
    Sanctum::actingAs($agent);
    $this->postJson('/api/v1/agents/invites/'.$this->getJson('/api/v1/agents/invites')->json('data.0.id').'/accept', [])->assertOk();
    Sanctum::actingAs($landlord);
    $listingId = $this->postJson('/api/v1/listings', [
        'title' => '2-bed flat', 'state' => 'KD', 'city' => 'Kaduna', 'street_address' => '12 Kachia Road', 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ])->assertCreated()->json('data.id');

    Sanctum::actingAs($tenant);
    $dates = ['tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'];
    $this->postJson('/api/v1/lettings', ['listing_id' => $listingId, 'tenant_phone' => $otherPhone] + $dates)->assertNotFound();

    $ref = $this->postJson('/api/v1/lettings', ['listing_id' => $listingId] + $dates)->assertCreated()->json('data.ref');
    $row = DB::table('lettings')->where('ref', $ref)->first();
    expect((int) $row->tenant_user_id)->toBe((int) $tenant->id)
        ->and((int) $row->landlord_user_id)->toBe((int) $landlord->id)
        ->and((int) $row->agent_user_id)->toBe((int) $agent->id);

    // The landlord still signs the exact deed before any money can move.
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();
});
