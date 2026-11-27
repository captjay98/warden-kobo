<?php

declare(strict_types=1);

use App\Models\VirtualAccount;
use App\Services\Payments\SandboxVirtualAccount;
use App\Services\Quotes\RegexQuoteParser;
use Carbon\CarbonImmutable;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// The API gaps the phone mock needs closed (screens 04, 06, 07, 08, 19), each proved over HTTP only.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
});

/** Sign up and verify the phone over the API. Returns [user, phone]. */
function gapMember(string $name): array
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

/** A landlord who has locked a bank and a meter, with the agent linked. Returns [landlord, agent, tenant, tenantPhone, landlordPhone]. */
function gapCast(): array
{
    [$landlord, $landlordPhone] = gapMember('Landlord Bello');
    [$agent, $agentPhone] = gapMember('Agent Folake');
    [$tenant, $tenantPhone] = gapMember('Tenant Ada');

    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();
    test()->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])->assertOk();
    Sanctum::actingAs($agent);
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/agents/invite', ['phone' => $agentPhone])->assertCreated();
    Sanctum::actingAs($agent);
    $invites = test()->getJson('/api/v1/agents/invites')->assertOk()->json('data');
    test()->postJson('/api/v1/agents/invites/'.$invites[0]['id'].'/accept', [])->assertOk();

    return [$landlord, $agent, $tenant, $tenantPhone, $landlordPhone];
}

function agentListingBody(string $landlordPhone, array $over = []): array
{
    return $over + [
        'title' => '2-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna', 'street_address' => '12 Kachia Road',
        'rent_minor' => 120_000_000, 'agency_fee_bps' => 1000, 'caution_minor' => 0, 'landlord_phone' => $landlordPhone,
    ];
}

// 1 · the agent drafts, the landlord locks -------------------------------------------------------------------------------

test('an agent drafting a letting for a linked landlord does not become its landlord, and only the landlord can lock it', function (): void {
    [$landlord, $agent, $tenant, $tenantPhone, $landlordPhone] = gapCast();

    Sanctum::actingAs($agent);
    $listing = $this->postJson('/api/v1/listings', agentListingBody($landlordPhone))->assertCreated();
    expect($listing->json('data.agency_fee_minor'))->toBe(12_000_000);
    $row = DB::table('listings')->find($listing->json('data.id'));
    expect((int) $row->owner_user_id)->toBe((int) $landlord->id)->and((int) $row->agent_user_id)->toBe((int) $agent->id);

    $draft = $this->postJson('/api/v1/lettings', ['listing_id' => $listing->json('data.id'), 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])->assertCreated();
    expect($draft->json('data.landlord_user_id'))->toBe((int) $landlord->id)
        ->and($draft->json('data.agent_user_id'))->toBe((int) $agent->id)
        ->and($draft->json('data.tenant_user_id'))->toBe((int) $tenant->id);
    $ref = $draft->json('data.ref');

    // The agent cannot sign the landlord's deed, nor can the tenant.
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertStatus(403);
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertStatus(403);
    expect(DB::table('landlord_approvals')->count())->toBe(0);

    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();
    expect(DB::table('landlord_approvals')->where('landlord_user_id', $landlord->id)->count())->toBe(1);
});

test('an agent cannot name a landlord who has not linked them', function (): void {
    [, $agent] = gapCast();
    [, $strangerPhone] = gapMember('Stranger');

    Sanctum::actingAs($agent);
    $this->postJson('/api/v1/listings', agentListingBody($strangerPhone))->assertStatus(404);
    expect(DB::table('listings')->count())->toBe(0);
});

test('a landlord_phone that names the caller is just their own listing', function (): void {
    [$landlord, , , , $landlordPhone] = gapCast();

    Sanctum::actingAs($landlord);
    $id = $this->postJson('/api/v1/listings', agentListingBody($landlordPhone))->assertCreated()->json('data.id');
    expect((int) DB::table('listings')->where('id', $id)->value('owner_user_id'))->toBe((int) $landlord->id);
});

// 2 · the draft from the mock's fields ------------------------------------------------------------------------------------

test('a listing is made from state, rent, fee percent and caution alone, and a fee over the cap is refused by the server', function (): void {
    [$landlord] = gapCast();
    Sanctum::actingAs($landlord);

    $ok = $this->postJson('/api/v1/listings', ['state' => 'LA', 'city' => 'Lagos', 'street_address' => '4 Allen Avenue', 'rent_minor' => 250_000_000, 'agency_fee_bps' => 1000, 'caution_minor' => 5_000_000])
        ->assertCreated();
    expect($ok->json('data.agency_fee_minor'))->toBe(25_000_000)->and($ok->json('data.legal_fee_minor'))->toBe(0)
        ->and($ok->json('data.caution_minor'))->toBe(5_000_000)->and($ok->json('data.title'))->toContain('Lagos');

    // The cap is applied by the server at the draft: a 15% fee in Lagos is law-refused when the letting is drafted, and the
    // app's own pre-check (POST /quotes/check) says so earlier.
    [$tenant, $tenantPhone] = gapMember('Tenant Lola');
    Sanctum::actingAs($landlord);
    $over = $this->postJson('/api/v1/listings', ['state' => 'LA', 'city' => 'Lagos', 'street_address' => '4 Allen Avenue', 'rent_minor' => 250_000_000, 'agency_fee_bps' => 1500, 'caution_minor' => 0])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/lettings', ['listing_id' => $over, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])
        ->assertStatus(422)->assertJsonPath('error.code', 'STATE_RULE_VIOLATION');
});

// 3 · the quote check -----------------------------------------------------------------------------------------------------

test('the quote check returns lines, the legal total, short labels and the legal status of each violation', function (): void {
    [$member] = gapMember('Checker');
    Sanctum::actingAs($member);

    $text = '2-bed flat Yaba Lagos. Rent ₦2.5M per year. Agency fee 15% (₦375k). Legal fee 10%. Inspection fee ₦20,000.';
    $r = $this->postJson('/api/v1/quotes/check', ['text' => $text, 'state' => 'LA'])->assertOk()->json('data');

    expect($r['verdict'])->toBe('flagged')
        ->and($r['rule'])->toMatchArray(['state' => 'LA', 'legal_status' => 'law'])
        ->and(array_column($r['lines'], 'amount_minor', 'key'))->toMatchArray(['rent' => 250_000_000, 'agency' => 37_500_000, 'inspection' => 2_000_000]);

    $by = array_column($r['violations'], null, 'code');
    expect($by['agency_over_cap']['legal_status'])->toBe('law')
        ->and($by['agency_over_cap']['label'])->toBe('Over 10% Lagos law')
        ->and($by['inspection_fee_refused']['label'])->toBe('Banned in Lagos');
    // The legal total is the rent plus every fee that stays after the refused ones are cut back to the cap.
    expect($r['legal_total_minor'])->toBe(250_000_000 + 25_000_000 + 25_000_000)->and($r['legal_total_display'])->toBe('₦3,000,000');
    expect($r['blocked_fees_minor'])->toBeGreaterThan(0)->and($r['lines'][0])->toHaveKeys(['key', 'label', 'amount_minor', 'display', 'status']);
});

test('a platform-rule state labels its violation as a platform rule, never law', function (): void {
    [$member] = gapMember('Checker');
    Sanctum::actingAs($member);

    $r = $this->postJson('/api/v1/quotes/check', ['text' => 'Rent ₦1,200,000 per year. Agency fee 15%.', 'state' => 'KD'])->assertOk()->json('data');

    expect($r['rule']['legal_status'])->toBe('platform_rule');
    expect($r['violations'][0]['legal_status'])->toBe('platform_rule')->and($r['violations'][0]['label'])->toBe('Over 10% platform rule');
});

test('the parser reads M, k and bracketed amounts', function (): void {
    $p = (new RegexQuoteParser)->parse('Rent ₦2.5M per year, agency fee (₦375k), caution ₦1.2m, legal fee N150k');

    expect($p['rent_naira'])->toBe(2_500_000)->and($p['agency_naira'])->toBe(375_000)
        ->and($p['caution_naira'])->toBe(1_200_000)->and($p['legal_naira'])->toBe(150_000);
});

// 8 · the invite carries who verified it ----------------------------------------------------------------------------------

test('an invite from a verified landlord carries their name, the masked meter and the other tenants on it', function (): void {
    [$landlord] = gapCast();
    Sanctum::actingAs($landlord);

    $invite = $this->postJson('/api/v1/listings/import', ['raw_text' => 'Rent ₦1,200,000 per year. Agency fee 10%. Barnawa GRA, Kaduna'])->assertOk()->json('data.invite');

    expect($invite['verified']['landlord_name'])->toBe('Landlord Bello')->and($invite['verified']['meter_masked'])->toMatch('/^•+4455$/u')->and($invite['verified']['other_tenants'])->toBe(0);
    expect(json_encode($invite))->not->toContain('041122334455');
});

test('an invite from a member with no verified meter carries no verified block', function (): void {
    [$member] = gapMember('Nobody');
    Sanctum::actingAs($member);

    $invite = $this->postJson('/api/v1/listings/import', ['raw_text' => 'Rent ₦1,200,000 per year. Barnawa GRA, Kaduna'])->assertOk()->json('data.invite');
    expect($invite['verified'])->toBeNull();
});

test('a listing of a verified landlord carries the same verified block', function (): void {
    [$landlord, , , , $landlordPhone] = gapCast();
    Sanctum::actingAs($landlord);
    $id = $this->postJson('/api/v1/listings', agentListingBody($landlordPhone))->assertCreated()->json('data.id');

    $this->getJson("/api/v1/listings/{$id}")->assertOk()->assertJsonPath('data.verified.landlord_name', 'Landlord Bello')
        ->assertJsonPath('data.verified.other_tenants', 0);
});

// 4 · the bank screen resolves a name -------------------------------------------------------------------------------------

test('a NUBAN resolves to an account name before anything is saved, and the number never comes back whole', function (): void {
    [$member] = gapMember('Aisha Bello');
    Sanctum::actingAs($member);

    $r = $this->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'gtbank', 'account_number' => '0123456789'])->assertOk()->json('data');
    expect($r)->toMatchArray(['account_name' => 'Aisha Bello', 'bank' => 'gtbank', 'account_number_masked' => '••••••6789', 'name_matches_profile' => true]);
    expect(json_encode($r))->not->toContain('0123456789')->and(DB::table('landlord_kyc_checks')->count())->toBe(0);

    $other = $this->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'access', 'account_number' => '0123456789'])->assertOk()->json('data');
    expect($other['name_matches_profile'])->toBeFalse();

    $this->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'gtbank', 'account_number' => '12345'])->assertStatus(422);
    $this->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'nobank', 'account_number' => '0123456789'])->assertStatus(422);
});

// 6 · the inbox titles ----------------------------------------------------------------------------------------------------

test('the landlord lock writes a notice to the tenant and agent, and every message carries a title with the place', function (): void {
    [$landlord, $agent, $tenant, $tenantPhone, $landlordPhone] = gapCast();
    Sanctum::actingAs($agent);
    $listingId = $this->postJson('/api/v1/listings', agentListingBody($landlordPhone, ['neighborhood' => 'Barnawa GRA']))->assertCreated()->json('data.id');
    $ref = $this->postJson('/api/v1/lettings', ['listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])->assertCreated()->json('data.ref');
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();

    Sanctum::actingAs($tenant);
    $messages = $this->getJson('/api/v1/inbox')->assertOk()->json('data.messages');
    $locked = collect($messages)->firstWhere('kind', 'locked');
    expect($locked)->not->toBeNull()
        ->and($locked['title'])->toBe('Landlord locked ••••6789')
        ->and($locked['body'])->toContain('Landlord Bello');
    foreach ($messages as $m) {
        expect($m['title'])->toBeString()->not->toBe('');
    }
    // The agent hears of it too; the landlord who just locked does not.
    Sanctum::actingAs($agent);
    expect(collect($this->getJson('/api/v1/inbox')->json('data.messages'))->where('kind', 'locked'))->toHaveCount(1);
    Sanctum::actingAs($landlord);
    expect(collect($this->getJson('/api/v1/inbox')->json('data.messages'))->where('kind', 'locked'))->toHaveCount(0);
});

test('a rejected handover tells the tenant the whole hold came back, with the place in the title and no code in the text', function (): void {
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
    [$landlord, $agent, $tenant, $tenantPhone, $landlordPhone] = gapCast();
    Sanctum::actingAs($agent);
    $listingId = $this->postJson('/api/v1/listings', agentListingBody($landlordPhone, ['neighborhood' => 'Barnawa GRA']))->assertCreated()->json('data.id');
    $ref = $this->postJson('/api/v1/lettings', ['listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])->assertCreated()->json('data.ref');
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();
    $va = VirtualAccount::query()->where('letting_id', DB::table('lettings')->where('ref', $ref)->value('id'))->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va);
    $this->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')])->assertOk();
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($agent);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk();
    Sanctum::actingAs($tenant);
    $codes = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertOk()->json('data');
    Sanctum::actingAs($agent);
    $this->postJson("/api/v1/lettings/{$ref}/codes/submit", ['kind' => 'reject', 'code' => $codes['reject'], 'key' => 'gap-reject-1'])->assertOk();

    Sanctum::actingAs($tenant);
    $refunded = collect($this->getJson('/api/v1/inbox')->assertOk()->json('data.messages'))->firstWhere('kind', 'refunded');
    expect($refunded['title'])->toBe('Barnawa GRA letting refunded')->and($refunded['body'])->toContain('returned to your account')
        ->and($refunded['body'])->not->toContain($codes['reject'])->not->toContain($codes['release']);
    $arrival = collect($this->getJson('/api/v1/inbox')->json('data.messages'))->firstWhere('kind', 'arrival');
    expect($arrival['title'])->toBe('Keys ready at Barnawa GRA');
});

// 9 · the meter is looked up before it is bound (screen 05) -----------------------------------------------------------------

test('a meter lookup names the holder and address and counts the active lettings, masks the meter and binds nothing', function (): void {
    [$member] = gapMember('Looker');
    Sanctum::actingAs($member);

    $r = $this->postJson('/api/v1/verifications/property/meter/lookup', ['disco' => 'kaduna-electric', 'meter_number' => '0411-2233-4455'])->assertOk()->json('data');

    expect($r['holder_name'])->toBe('Aisha Bello')->and($r['address'])->toBe('12 Barnawa GRA, Kaduna')
        ->and($r['active_lettings'])->toBe(0)->and($r['meter_masked'])->toMatch('/^•+4455$/u')->and($r['disco'])->toBe('KAEDCO');
    expect(json_encode($r))->not->toContain('041122334455');
    expect(DB::table('property_verifications')->count())->toBe(0);
});

test('a meter lookup counts the active lettings on that meter and refuses an unknown DisCo', function (): void {
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
    [$landlord, $agent, $tenant, $tenantPhone, $landlordPhone] = gapCast();
    Sanctum::actingAs($agent);
    $listingId = $this->postJson('/api/v1/listings', agentListingBody($landlordPhone))->assertCreated()->json('data.id');
    $ref = $this->postJson('/api/v1/lettings', ['listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])->assertCreated()->json('data.ref');
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();
    $va = VirtualAccount::query()->where('letting_id', DB::table('lettings')->where('ref', $ref)->value('id'))->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va);
    $this->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')])->assertOk();

    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/property/meter/lookup', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455'])
        ->assertOk()->assertJsonPath('data.active_lettings', 1);
    $this->postJson('/api/v1/verifications/property/meter/lookup', ['disco' => 'kaduna-electric', 'meter_number' => '999988887777'])
        ->assertOk()->assertJsonPath('data.active_lettings', 0);
    $this->postJson('/api/v1/verifications/property/meter/lookup', ['disco' => 'nowhere-electric', 'meter_number' => '041122334455'])->assertStatus(422);
});

// Fix 3 · Lagos bans caution deposits; the virtual account lasts 30 minutes -------------------------------------------------

test('Lagos refuses a caution deposit, so the mock quote shows its banned row, the legal total and the saving', function (): void {
    [$member] = gapMember('Checker');
    Sanctum::actingAs($member);

    $text = '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% (₦375k), legal 10% (₦250k), caution ₦200k, inspection ₦15k.';
    $r = $this->postJson('/api/v1/quotes/check', ['text' => $text, 'state' => 'LA'])->assertOk()->json('data');

    $by = array_column($r['violations'], null, 'code');
    expect($by['caution_deposit_refused']['label'])->toBe('Banned in Lagos')->and($by['caution_deposit_refused']['legal_status'])->toBe('law');

    $lines = array_column($r['lines'], null, 'key');
    expect($lines['caution']['status'])->toBe('refused')->and($lines['caution']['legal_minor'])->toBe(0)
        ->and($lines['inspection']['status'])->toBe('refused');

    // Rent 2.5M + agency cut to 250k + legal 250k; nothing for caution or inspection.
    expect($r['legal_total_minor'])->toBe(300_000_000)->and($r['legal_total_display'])->toBe('₦3,000,000')
        // The saving: 125k agency excess + 200k caution + 15k inspection.
        ->and($r['savings_minor'])->toBe(34_000_000)->and($r['savings_display'])->toBe('₦340,000');
});

test('a caution deposit is allowed outside Lagos, and a Lagos letting drafted with a caution is refused by the server', function (): void {
    [$member] = gapMember('Checker');
    Sanctum::actingAs($member);
    $r = $this->postJson('/api/v1/quotes/check', ['text' => 'Rent ₦1,200,000 per year. Caution ₦100,000.', 'state' => 'KD'])->assertOk()->json('data');
    expect($r['verdict'])->toBe('clean')->and($r['savings_minor'])->toBe(0)->and($r['legal_total_minor'])->toBe(130_000_000);

    [$landlord] = gapCast();
    [$tenant, $tenantPhone] = gapMember('Tenant Lola');
    Sanctum::actingAs($landlord);
    $id = $this->postJson('/api/v1/listings', ['state' => 'LA', 'city' => 'Lagos', 'street_address' => '4 Allen Avenue', 'rent_minor' => 250_000_000, 'agency_fee_bps' => 1000, 'caution_minor' => 5_000_000])->assertCreated()->json('data.id');
    $this->postJson('/api/v1/lettings', ['listing_id' => $id, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])
        ->assertStatus(422)->assertJsonPath('error.code', 'STATE_RULE_VIOLATION');
});

/** A tenant at the checkout of a locked letting, the clock frozen at a known time. Returns [ref, FakeClock]. */
function gapCheckoutReady(): array
{
    $clock = new FakeClock(CarbonImmutable::parse('2026-12-01T10:00:00+01:00'));
    app()->instance(Engine::BASE_CLOCK, $clock);
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
    [$landlord, $agent, $tenant, $tenantPhone, $landlordPhone] = gapCast();
    Sanctum::actingAs($agent);
    $listingId = test()->postJson('/api/v1/listings', agentListingBody($landlordPhone))->assertCreated()->json('data.id');
    $ref = test()->postJson('/api/v1/lettings', ['listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'])->assertCreated()->json('data.ref');
    Sanctum::actingAs($landlord);
    test()->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();
    Sanctum::actingAs($tenant);

    return [$ref, $clock];
}

function gapPay(VirtualAccount $va): TestResponse
{
    $payload = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va);

    return test()->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')]);
}

test('the virtual account lasts 24 hours from the app clock, and asking again restarts the count on the same account', function (): void {
    [$ref, $clock] = gapCheckoutReady();

    $first = $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->json('data');
    expect(CarbonImmutable::parse($first['expires_at'])->equalTo(CarbonImmutable::parse('2026-12-02T10:00:00+01:00')))->toBeTrue()->and($first['status'])->toBe('pending');

    $clock->advanceSeconds(3 * 3600);
    $again = $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->json('data');
    // restarted, but never past the deed's own end (24 hours from drafting, also 2 Dec 10:00 here)
    expect($again['account_number'])->toBe($first['account_number'])
        ->and(CarbonImmutable::parse($again['expires_at'])->equalTo(CarbonImmutable::parse('2026-12-02T10:00:00+01:00')))->toBeTrue();

    config(['mai-gida.payments.account_hours' => 6]);
    $short = $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->json('data');
    expect(CarbonImmutable::parse($short['expires_at'])->equalTo(CarbonImmutable::parse('2026-12-01T19:00:00+01:00')))->toBeTrue();
});

test('a transfer after the account closes is not lost: it becomes a paid_late refund, and asking again gives a fresh account that can be paid', function (): void {
    config(['mai-gida.payments.account_hours' => 6]); // inside the deed's 24 hours, so a fresh account can still fund it
    [$ref, $clock] = gapCheckoutReady();
    $first = $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->json('data');
    $old = VirtualAccount::query()->where('account_number', $first['account_number'])->firstOrFail();

    $clock->advanceSeconds(6 * 3600 + 1);
    $late = gapPay($old)->assertOk()->json('data');
    expect($late['credited'])->toBeFalse()->and($late['reason'])->toBe('paid_late')
        ->and($late['message'])->toContain('will be returned')->not->toContain('no money was taken in');
    expect($old->refresh()->status)->toBe('expired')->and($old->funded_at)->toBeNull();

    $fresh = $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->json('data');
    expect($fresh['account_number'])->not->toBe($first['account_number'])
        ->and(CarbonImmutable::parse($fresh['expires_at'])->equalTo(CarbonImmutable::parse('2026-12-01T22:00:01+01:00')))->toBeTrue()->and($fresh['status'])->toBe('pending');

    $payload = app(SandboxVirtualAccount::class)->simulateTransfer(VirtualAccount::query()->where('account_number', $fresh['account_number'])->firstOrFail(), (int) $fresh['expected_minor'], 777);
    $this->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')])
        ->assertOk()->assertJsonPath('data.credited', true);
});
