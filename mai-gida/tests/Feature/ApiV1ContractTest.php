<?php

declare(strict_types=1);

use App\Models\Letting;
use App\Models\Listing;
use App\Models\VirtualAccount;
use App\Services\Payments\SandboxVirtualAccount;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyVerificationService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Parties\Grants;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// M2.3 (MG-R10, design §8): the complete Sanctum REST API over /api/v1/* — auth + OTP through the
// package Accounts, verifications, explore, quotes, lettings, checkout, handover, disputes,
// receipts, inbox and settings. Thin controllers, the standard envelope, integer-kobo money only,
// and never a secret or code where it does not belong.
//
// (Per-request identity in tests uses `Sanctum::actingAs` — the Sanctum RequestGuard caches its
// resolved user per app instance, so a second raw-bearer request inside one test would replay the
// first user. The register/login endpoints themselves still prove a fresh Bearer token works: the
// first authenticated request of the first test rides the token the API just issued.)

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    $this->workspace = Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);

    $this->agent = avMember('Agent');
    app(PayoutAccountStore::class)->save($this->agent, 'uba', '0987654321');
});

/** A verified member of the live workspace with a phone (setup-only accounts). */
function avMember(string $name): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower($name).'-'.uniqid().'@maigida.test', 'password' => 'x',
        'kind' => 'member', 'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

/** The landlord's standing carrier relationship with the agent (R23.9), via the package invites flow. */
function avLinkCarrier(WkUser $landlord, WkUser $agent): void
{
    if (app(CarrierLinks::class)->isLinked((int) $landlord->id, (int) $agent->id)) {
        return;
    }
    $inviteId = app(CarrierLinks::class)->invite($landlord, PhoneNumber::parse((string) $agent->phone));
    app(Invites::class)->acceptCarrier($agent, $inviteId);
}

/** The six OTP digits out of the member's own simulated inbox (R21.6) — the raw stored SMS. */
function avOtp(int $userId): string
{
    $body = (string) DB::table('sms_messages')->where('to_user_id', $userId)->where('kind', 'otp')->orderByDesc('id')->value('body');

    return preg_match('/(\d{6})/', $body, $m) === 1 ? $m[1] : '';
}

/** Register + phone-verify a member over the API; returns [user array, WkUser]. */
function avRegisteredMember(string $name): array
{
    $res = test()->postJson('/api/v1/auth/register', [
        'name' => $name, 'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'password' => 'correct-horse',
    ])->assertCreated()->assertJsonPath('ok', true);

    $user = $res->json('data.user');
    Sanctum::actingAs(WkUser::query()->findOrFail($user['id']));

    test()->postJson('/api/v1/auth/otp/verify', ['code' => avOtp((int) $user['id'])])
        ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('data.verified', true);

    return [$user, WkUser::query()->find($user['id'])];
}

/** A letting taken from listing to funded over the API, for the shorter contract tests. */
function avFundedLetting(WkUser $landlord, WkUser $tenant, array $listingInput = []): string
{
    Sanctum::actingAs($landlord);
    $listingId = test()->postJson('/api/v1/listings', $listingInput !== [] ? $listingInput : [
        'title' => '2-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna',
        'neighborhood' => 'Barnawa GRA', 'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B',
        'bedrooms' => 2, 'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000,
        'legal_fee_minor' => 12_000_000, 'caution_minor' => 5_000_000,
        'agent_user_id' => (int) test()->agent->id,
    ])->assertCreated()->json('data.id');

    app(PayoutAccountStore::class)->save($landlord, 'gtbank', '0123456789');
    app(BankIdentityService::class)->verifyAndRecord(
        (int) test()->workspace->id, (int) $landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello',
    );
    app(PropertyVerificationService::class)->verifyMeter(
        (int) test()->workspace->id, (int) $landlord->id, 'kaduna-electric', '041122334455',
    );

    $ref = test()->postJson('/api/v1/lettings', [
        'listing_id' => $listingId, 'tenant_id' => (int) $tenant->id,
        'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31',
    ])->assertCreated()->json('data.ref');

    test()->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk()->assertJsonPath('ok', true);

    Sanctum::actingAs($tenant);
    test()->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->assertJsonPath('ok', true);
    $letting = Letting::query()->where('ref', $ref)->firstOrFail();
    $va = VirtualAccount::query()->where('letting_id', $letting->id)->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va);
    $signature = hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), (string) config('mai-gida.payments.webhook_secret'));
    test()->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => $signature])
        ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('data.credited', true);

    return $ref;
}

/** Funded -> flat ready -> keys ready, ready for the codes. */
function avArrived(string $ref, WkUser $landlord, WkUser $agent): void
{
    Sanctum::actingAs($landlord);
    test()->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk()->assertJsonPath('ok', true);

    Sanctum::actingAs($agent);
    test()->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk()->assertJsonPath('ok', true);
}

test('end-to-end happy path & reject path over /api/v1/*', function (): void {
    // Sign-up + OTP over the API; the first authenticated request rides the real Bearer token.
    [$landlordData, $landlord] = avRegisteredMember('Landlord');
    [$tenantData, $tenant] = avRegisteredMember('Tenant');

    avLinkCarrier($landlord, $this->agent);

    // Happy path: verify, list, draft, lock, checkout, fund, handover, release — every step over /api/v1.
    Sanctum::actingAs($landlord);
    $listingId = $this->postJson('/api/v1/listings', [
        'title' => '2-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna',
        'neighborhood' => 'Barnawa GRA', 'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B',
        'bedrooms' => 2, 'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000,
        'legal_fee_minor' => 12_000_000, 'caution_minor' => 5_000_000,
        'agent_user_id' => (int) $this->agent->id,
    ])->assertCreated()->assertJsonPath('data.rent_display', '₦1,200,000')->json('data.id');

    app(PayoutAccountStore::class)->save($landlord, 'gtbank', '0123456789');
    $this->postJson('/api/v1/verifications/bank', [
        'bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello',
    ])->assertOk()->assertJsonPath('data.kind', 'bank_identity')->assertJsonPath('data.account_number_masked', '••••••6789');
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455', 'unit_label' => 'Flat B'])
        ->assertOk()->assertJsonPath('data.kind', 'property_proof');

    $ref = $this->postJson('/api/v1/lettings', [
        'listing_id' => $listingId, 'tenant_id' => (int) $tenantData['id'],
        'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31',
    ])->assertCreated()->json('data.ref');

    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();

    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])
        ->assertOk()->assertJsonPath('data.bank_name', 'Wema Bank')->assertJsonPath('data.expected_minor', 149_000_000);

    $letting = Letting::query()->where('ref', $ref)->firstOrFail();
    $va = VirtualAccount::query()->where('letting_id', $letting->id)->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va);
    $signature = hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), (string) config('mai-gida.payments.webhook_secret'));
    $this->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => $signature])
        ->assertOk()->assertJsonPath('data.credited', true);

    avArrived($ref, $landlord, $this->agent);

    // The tenant alone reveals the single-use codes over the API.
    Sanctum::actingAs($tenant);
    $codes = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertOk()->json('data');
    expect($codes['release'])->toMatch('/^\d{4}$/')->and($codes['reject'])->toMatch('/^\d{4}$/');

    $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->assertJsonPath('data.deal_state', 'arrived')
        ->assertJsonPath('data.tenant_name', $tenant->name)
        ->assertJsonPath('data.landlord_name', $landlord->name);

    Sanctum::actingAs($this->agent);
    $this->postJson("/api/v1/lettings/{$ref}/codes/submit", ['kind' => 'release', 'code' => $codes['release'], 'key' => 'av-release-1'])
        ->assertOk()->assertJsonPath('ok', true)->assertJsonPath('data.event', 'release')->assertJsonPath('data.to', 'completed_released');

    // The Row 8 split: the landlord takes the item, the agent exactly the capped agency fee.
    $credit = fn (string $ref): int => (int) (DB::table('kobo_entries')
        ->join('kobo_accounts', 'kobo_accounts.id', '=', 'kobo_entries.account_id')
        ->where('kobo_accounts.kind', 'party')->where('kobo_accounts.ref', $ref)
        ->where('kobo_entries.direction', 'credit')->sum('kobo_entries.amount_minor'));

    expect($credit('user:'.$landlord->id))->toBe(137_000_000)
        ->and($credit('user:'.$this->agent->id))->toBe(12_000_000);

    // The stamped receipt downloads over the API and the inbox reads cleanly.
    Sanctum::actingAs($tenant);
    $this->get("/api/v1/lettings/{$ref}/receipt.pdf")->assertOk()->assertHeader('content-type', 'application/pdf');
    $inbox = $this->getJson('/api/v1/inbox')->assertOk()->json('data');
    expect($inbox['messages'])->not->toBeEmpty()->and($inbox['has_more'])->toBeFalse();

    // Reject path: a second flat walks the same route but submits the Reject Code — Row 18.
    Sanctum::actingAs($landlord);
    $listing2 = $this->postJson('/api/v1/listings', [
        'title' => '3-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna',
        'neighborhood' => 'Barnawa GRA', 'street_address' => '14 Kachia Road', 'unit_label' => 'Flat C',
        'bedrooms' => 3, 'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000,
        'legal_fee_minor' => 12_000_000, 'caution_minor' => 5_000_000,
        'agent_user_id' => (int) $this->agent->id,
    ])->assertCreated()->json('data.id');

    $ref2 = $this->postJson('/api/v1/lettings', [
        'listing_id' => $listing2, 'tenant_id' => (int) $tenantData['id'],
        'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31',
    ])->assertCreated()->json('data.ref');

    // R-08: one meter can feed several flats; the landlord verifies it for each unit.
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455', 'unit_label' => 'Flat C'])->assertOk();
    $this->postJson("/api/v1/lettings/{$ref2}/landlord-lock", [])->assertOk();

    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref2}/checkout", [])->assertOk();
    $letting2 = Letting::query()->where('ref', $ref2)->firstOrFail();
    $va2 = VirtualAccount::query()->where('letting_id', $letting2->id)->firstOrFail();
    $payload2 = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va2);
    $sig2 = hash_hmac('sha512', (string) json_encode($payload2, JSON_THROW_ON_ERROR), (string) config('mai-gida.payments.webhook_secret'));
    $this->postJson('/api/v1/webhooks/nip', $payload2, ['x-paystack-signature' => $sig2])->assertOk()->assertJsonPath('data.credited', true);

    avArrived($ref2, $landlord, $this->agent);

    Sanctum::actingAs($tenant);
    $codes2 = $this->postJson("/api/v1/lettings/{$ref2}/codes/reveal", [])->assertOk()->json('data');
    Sanctum::actingAs($this->agent); // the tenant reads the code out; only the carrier enters it (R22.11)
    $this->postJson("/api/v1/lettings/{$ref2}/codes/submit", ['kind' => 'reject', 'code' => $codes2['reject'], 'key' => 'av-reject-1'])
        ->assertOk()->assertJsonPath('data.event', 'reject_no_return')->assertJsonPath('data.to', 'completed_rejected_refunded');

    // 100% back to the tenant (the payer), ₦0 more to the agent, and the flat is back on Explore (Row 18, MGP5).
    $payer = Warden::payerReference((int) $this->workspace->id, (int) $letting2->draft_id);
    expect($credit($payer))->toBe(149_000_000)
        ->and($credit('user:'.$this->agent->id))->toBe(12_000_000) // the release fee only, nothing from the reject
        ->and(Listing::query()->findOrFail($letting2->listing_id)->status->value)->toBe('available');
});

test('non-party gets 404 not found', function (): void {
    [$landlordData, $landlord] = avRegisteredMember('Landlord');
    [$tenantData, $tenant] = avRegisteredMember('Tenant');
    avLinkCarrier($landlord, $this->agent);

    $ref = avFundedLetting($landlord, $tenant);

    // A member of the same workspace who was never a party is "not found", never forbidden-and-leaky.
    Sanctum::actingAs(avMember('Stranger'));
    $this->getJson("/api/v1/lettings/{$ref}")->assertNotFound()
        ->assertJsonPath('ok', false)->assertJsonPath('error.code', 'NOT_FOUND');
    $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
    $this->postJson("/api/v1/lettings/{$ref}/codes/submit", ['kind' => 'release', 'code' => '1234', 'key' => 'k'])->assertNotFound();
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertNotFound();
    $this->postJson("/api/v1/lettings/{$ref}/disputes", [])->assertNotFound();

    // And the letting never shows up in a non-party's list.
    $refs = collect($this->getJson('/api/v1/lettings')->assertOk()->json('data.lettings'))->pluck('ref');
    expect($refs->contains($ref))->toBeFalse();
});

test('no float money accepted', function (): void {
    [$landlordData, $landlord] = avRegisteredMember('Landlord');
    [$tenantData, $tenant] = avRegisteredMember('Tenant');
    avLinkCarrier($landlord, $this->agent);

    // A listing whose rent arrives as a JSON float is a VALIDATION_ERROR, never a stored kobo.
    Sanctum::actingAs($landlord);
    $res = $this->postJson('/api/v1/listings', [
        'title' => 'Float flat', 'state' => 'KD', 'city' => 'Kaduna', 'street_address' => '1 Float Road',
        'rent_minor' => 1_200_000.5, 'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 12_000_000,
        'caution_minor' => 5_000_000,
    ])->assertStatus(422)->assertJsonPath('ok', false);
    expect($res->json('error.code'))->toBe('VALIDATION_ERROR')->and($res->json('error.fields'))->not->toBeEmpty();
    expect(DB::table('listings')->where('title', 'Float flat')->count())->toBe(0);

    // A resolver allocation that arrives as a float is refused the same way, before the ledger.
    $ref = avFundedLetting($landlord, $tenant);
    avArrived($ref, $landlord, $this->agent);
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/disputes", [
        'evidence' => [['type' => 'photo', 'key' => mediaKeyFor($tenant)]],
    ])->assertOk()->assertJsonPath('data.event', 'dispute');

    app(Grants::class)->grant($landlord, 'resolver');
    Sanctum::actingAs($landlord);
    $ledgerRows = DB::table('kobo_entries')->count() + DB::table('kobo_postings')->count();
    $res = $this->postJson("/api/v1/lettings/{$ref}/resolve", [
        'buyer' => 137_000_000.5, 'seller' => 0, 'carrier' => 0, 'platform' => 0,
    ])->assertStatus(422)->assertJsonPath('ok', false);
    expect($res->json('error.code'))->toBe('VALIDATION_ERROR')
        ->and(DB::table('kobo_entries')->count() + DB::table('kobo_postings')->count())->toBe($ledgerRows);
});

test('zero secrets/codes leaked', function (): void {
    [$landlordData, $landlord] = avRegisteredMember('Landlord');
    [$tenantData, $tenant] = avRegisteredMember('Tenant');
    avLinkCarrier($landlord, $this->agent);
    $ref = avFundedLetting($landlord, $tenant);

    avArrived($ref, $landlord, $this->agent);

    Sanctum::actingAs($tenant);
    $codes = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertOk()->json('data');
    $release = (string) $codes['release'];
    $reject = (string) $codes['reject'];

    // Sign in over the API: the Bearer token is issued exactly once, in this response alone.
    $login = $this->postJson('/api/v1/auth/login', ['phone' => $landlordData['phone'], 'password' => 'correct-horse'])
        ->assertOk()->assertJsonPath('ok', true)->json('data');
    expect($login['token'])->toMatch('#^[a-f0-9]+\|.{30,}$#')
        ->and($login['user']['id'])->toBe((int) $landlordData['id']);

    $bodies = [];
    $bodies[] = (string) json_encode($this->getJson('/api/v1/me')->assertOk()->json());
    $bodies[] = (string) json_encode($this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json());
    $bodies[] = (string) json_encode($this->getJson('/api/v1/lettings')->assertOk()->json());
    $bodies[] = (string) json_encode($this->getJson('/api/v1/inbox')->assertOk()->json());
    $bodies[] = (string) json_encode($this->patchJson('/api/v1/settings', ['name' => 'Aisha B.'])->assertOk()->json());

    foreach ($bodies as $body) {
        expect($body)->not->toContain($release)
            ->and($body)->not->toContain($reject)
            ->and($body)->not->toContain((string) $login['token'])
            ->and($body)->not->toContain('correct-horse');
    }

    // No log line ever carries a code or a password (R7.4, R20.8).
    $log = (string) @file_get_contents(storage_path('logs/laravel.log'));
    expect($log)->not->toContain($release)
        ->and($log)->not->toContain($reject)
        ->and($log)->not->toContain('correct-horse');

    // The receipt still never carries a code either.
    $pdf = (string) $this->get("/api/v1/lettings/{$ref}/receipt.pdf")->getContent();
    expect($pdf)->not->toContain($release);
});
