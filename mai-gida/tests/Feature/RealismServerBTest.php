<?php

declare(strict_types=1);

use App\Models\VirtualAccount;
use App\Services\Payments\SandboxVirtualAccount;
use App\Services\Verification\PropertyAddress;
use App\Services\Verification\PropertyVerificationService;
use Carbon\CarbonImmutable;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// Realism server B (R-06 to R-09): partial and late transfers, escrow windows, the double-letting guard and the
// letting with no agent. Everything goes through the HTTP API, the way the Flutter app does.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
});

/** Sign up and verify the phone. Returns [user, phone]. */
function rbMember(string $name): array
{
    $phone = '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT);
    $res = test()->postJson('/api/v1/auth/register', ['name' => $name, 'phone' => $phone, 'password' => 'correct-horse-staple'])->assertCreated();
    $user = WkUser::query()->findOrFail($res->json('data.user.id'));
    Sanctum::actingAs($user);
    preg_match('/\b(\d{6})\b/', json_encode(test()->getJson('/api/v1/inbox')->json('data'), JSON_THROW_ON_ERROR), $m);
    test()->postJson('/api/v1/auth/otp/verify', ['code' => $m[1]])->assertOk();

    return [$user->refresh(), $phone];
}

/**
 * A landlord with a verified bank and meter, a flat (no agent and no agency fee unless $withAgent), a tenant and a
 * locked deed. Returns [landlord, tenant, agent|null, ref, listingId].
 *
 * @param  array{0: string, 1: string}  $dates
 */
function rbLockedLetting(bool $withAgent = false, array $dates = ['2027-01-01', '2027-12-31'], bool $caretaker = true): array
{
    [$landlord] = rbMember('Landlord '.random_int(1, 9999));
    [$tenant, $tenantPhone] = rbMember('Tenant '.random_int(1, 9999));
    $agent = null;
    if (! $withAgent && $caretaker) {
        $agent = rbCaretaker($landlord);
    }
    if ($withAgent) {
        [$agent] = rbMember('Agent '.random_int(1, 9999));
        Sanctum::actingAs($agent);
        test()->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();
    }
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();
    [$ref, $listingId] = rbLetUnit($tenantPhone, 'Flat B', $dates, $withAgent ? (int) $agent->id : null);

    return [$landlord, $tenant, $agent, $ref, $listingId];
}

/** The landlord links a caretaker (R-09): invited by phone like an agent, accepted, then carried on a ₦0 fee. */
function rbCaretaker(WkUser $landlord): WkUser
{
    [$caretaker, $phone] = rbMember('Caretaker '.random_int(1, 9999));
    // The package seats a carrier only with a saved payout account, even on a ₦0 fee.
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/agents/invite', ['phone' => $phone, 'kind' => 'caretaker'])->assertCreated();
    Sanctum::actingAs($caretaker);
    $invites = test()->getJson('/api/v1/agents/invites')->assertOk()->json('data');
    test()->postJson('/api/v1/agents/invites/'.$invites[0]['id'].'/accept', [])->assertOk();

    return $caretaker;
}

/** The inbox as text, ₦ kept as itself. */
function rbInbox(): string
{
    return json_encode(test()->getJson('/api/v1/inbox')->json('data'), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
}

/**
 * As the signed-in landlord: verify the shared meter for one unit, list that unit, draft the letting for the tenant
 * and lock the deed. Returns [ref, listingId].
 *
 * @param  array{0: string, 1: string}  $dates
 */
function rbLetUnit(string $tenantPhone, string $unit, array $dates, ?int $agentId = null): array
{
    test()->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455', 'unit_label' => $unit])->assertOk();
    $listingId = test()->postJson('/api/v1/listings', [
        'title' => "2-bed flat, {$unit}", 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'unit_label' => $unit, 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => $agentId === null ? 0 : 12_000_000, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ] + ($agentId === null ? [] : ['agent_user_id' => $agentId]))->assertCreated()->json('data.id');
    $ref = test()->postJson('/api/v1/lettings', [
        'listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => $dates[0], 'tenancy_end_date' => $dates[1],
    ])->assertCreated()->json('data.ref');
    test()->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();

    return [$ref, $listingId];
}

/** The tenant pays the whole hold. */
function rbPay(WkUser $tenant, string $ref, int $eventId): TestResponse
{
    Sanctum::actingAs($tenant);
    test()->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();

    return rbTransfer($ref, 120_000_000, $eventId);
}

function rbTransfer(string $ref, int $amount, int $eventId): TestResponse
{
    $va = VirtualAccount::query()->where('letting_id', DB::table('lettings')->where('ref', $ref)->value('id'))->orderByDesc('id')->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateTransfer($va, $amount, $eventId);

    return test()->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')]);
}

// R-09 ---------------------------------------------------------------------------------------------------------------

test('a letting with no agent and no caretaker is refused at checkout, before any money is asked for', function (): void {
    [, $tenant, , $ref] = rbLockedLetting(false, ['2027-01-01', '2027-12-31'], false);
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertStatus(422)
        ->assertJsonPath('error.fields.violations.0.code', 'no_caretaker');
    expect(VirtualAccount::query()->count())->toBe(0);
});

test('a letting with no agent fee runs from lock to release, a named caretaker confirming the keys', function (): void {
    [$landlord, $tenant, $caretaker, $ref] = rbLockedLetting();
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();
    rbTransfer($ref, 120_000_000, 1)->assertOk()->assertJsonPath('data.credited', true);

    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($caretaker);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk();
    Sanctum::actingAs($tenant);
    $codes = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertOk()->json('data');
    Sanctum::actingAs($caretaker);
    $this->postJson("/api/v1/lettings/{$ref}/codes/submit", ['kind' => 'release', 'code' => $codes['release'], 'key' => 'rb-release-1'])
        ->assertOk()->assertJsonPath('data.to', 'completed_released');

    $credit = fn (int $userId): int => (int) DB::table('kobo_entries')->join('kobo_accounts', 'kobo_accounts.id', '=', 'kobo_entries.account_id')
        ->where('kobo_accounts.ref', 'user:'.$userId)->where('kobo_entries.direction', 'credit')->sum('kobo_entries.amount_minor');
    expect($credit((int) $landlord->id))->toBe(120_000_000)->and($credit((int) $caretaker->id))->toBe(0);
});

// R-06 ---------------------------------------------------------------------------------------------------------------

/** A locked no-agent letting at the checkout, the clock frozen. Returns [tenant, landlord, ref, FakeClock]. */
function rbCheckout(): array
{
    $clock = new FakeClock(CarbonImmutable::parse('2026-12-01T10:00:00+01:00'));
    app()->instance(Engine::BASE_CLOCK, $clock);
    [$landlord, $tenant, , $ref] = rbLockedLetting();
    Sanctum::actingAs($tenant);
    test()->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();

    return [$tenant, $landlord, $ref, $clock];
}

test('part payments wait as a pending balance, and the exact total funds the hold once', function (): void {
    [$tenant, , $ref] = rbCheckout();

    rbTransfer($ref, 50_000_000, 11)->assertOk()->assertJsonPath('data.reason', 'partial')->assertJsonPath('data.pending_minor', 50_000_000)->assertJsonPath('data.remaining_minor', 70_000_000);
    $status = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data');
    expect($status['deal_state'])->toBeNull()->and($status['transfer']['state'])->toBe('partial')->and($status['transfer']['pending_minor'])->toBe(50_000_000);
    expect((int) DB::table('kobo_entries')->count())->toBe(0); // nothing posted to the ledger yet

    rbTransfer($ref, 70_000_000, 12)->assertOk()->assertJsonPath('data.credited', true);
    $after = $this->getJson("/api/v1/lettings/{$ref}")->json('data');
    expect($after['deal_state'])->toBe('funded')->and($after['transfer']['state'])->toBe('paid')->and($after['transfer']['refunds'])->toBe([]);

    // the same event again does nothing
    rbTransfer($ref, 70_000_000, 12)->assertOk()->assertJsonPath('data.reason', 'duplicate');
    $inbox = rbInbox();
    expect($inbox)->toContain('₦500,000')->toContain('₦700,000');
});

test('an over-payment funds the hold and refunds the excess with a notice naming it', function (): void {
    [, , $ref] = rbCheckout();

    rbTransfer($ref, 130_000_000, 21)->assertOk()->assertJsonPath('data.credited', true)->assertJsonPath('data.refund_minor', 10_000_000);
    $t = $this->getJson("/api/v1/lettings/{$ref}")->json('data.transfer');
    expect($t['refunds'])->toHaveCount(1)->and($t['refunds'][0]['reason'])->toBe('overpaid')->and($t['refunds'][0]['amount_minor'])->toBe(10_000_000)->and($t['refunds'][0]['status'])->toBe('open');
    expect(rbInbox())->toContain('₦100,000');
});

test('a part payment left when the account closes is underpaid: a refund task for that amount, and a new account starts clean', function (): void {
    config(['mai-gida.payments.account_hours' => 6]); // inside the deed's own 24 hours, so a new account can still fund it
    [, , $ref, $clock] = rbCheckout();
    rbTransfer($ref, 50_000_000, 31)->assertOk();

    $clock->advanceSeconds(6 * 3600 + 5);
    $this->artisan('maigida:close-transfers')->assertSuccessful();
    $t = $this->getJson("/api/v1/lettings/{$ref}")->json('data.transfer');
    expect($t['state'])->toBe('underpaid')->and($t['pending_minor'])->toBe(0)->and($t['refunds'][0]['reason'])->toBe('underpaid')->and($t['refunds'][0]['amount_minor'])->toBe(50_000_000);

    $this->artisan('maigida:close-transfers')->assertSuccessful(); // acts once
    expect(DB::table('refund_tasks')->count())->toBe(1);

    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();
    rbTransfer($ref, 120_000_000, 32)->assertOk()->assertJsonPath('data.credited', true);
});

test('asking again keeps the part payment and restarts the count', function (): void {
    config(['mai-gida.payments.account_hours' => 6]);
    [, , $ref, $clock] = rbCheckout();
    rbTransfer($ref, 50_000_000, 41)->assertOk();
    $clock->advanceSeconds(5 * 3600);
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->assertJsonPath('data.transfer.pending_minor', 50_000_000);
    $clock->advanceSeconds(2 * 3600); // past the first 6 hours, inside the restarted ones
    rbTransfer($ref, 70_000_000, 42)->assertOk()->assertJsonPath('data.credited', true);
    expect(DB::table('refund_tasks')->count())->toBe(0);
});

test('a deed locked three days before payment still takes the checkout and funds the hold', function (): void {
    [$tenant, , $ref, $clock] = rbCheckout();
    $clock->advanceSeconds(3 * 86400);
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();
    rbTransfer($ref, 120_000_000, 95)->assertOk()->assertJsonPath('data.credited', true);
    expect($this->getJson("/api/v1/lettings/{$ref}")->json('data.deal_state'))->toBe('funded');
});

test('the deed lasts 14 days by default (config warden-kobo.draft_ttl_hours), and the account is still capped at its end', function (): void {
    expect(config('warden-kobo.draft_ttl_hours'))->toBe(336);
    [, , $ref, $clock] = rbCheckout();
    $deedEnds = CarbonImmutable::parse((string) DB::table('warden_drafts')->where('id', DB::table('lettings')->where('ref', $ref)->value('draft_id'))->value('expires_at'));
    expect($deedEnds->equalTo(CarbonImmutable::parse('2026-12-15T10:00:00+01:00')))->toBeTrue();

    $clock->advanceSeconds(13 * 86400 + 20 * 3600); // 4 hours before the deed ends
    $expires = $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->json('data.expires_at');
    expect(CarbonImmutable::parse($expires)->equalTo($deedEnds))->toBeTrue();
});

test('the account never outlives the deed it pays: asking again late runs only to the deed end', function (): void {
    config(['warden-kobo.draft_ttl_hours' => 24]); // a short deed, so the cap shows inside one account life
    [, , $ref, $clock] = rbCheckout();
    $deedEnds = CarbonImmutable::parse((string) DB::table('warden_drafts')->where('id', DB::table('lettings')->where('ref', $ref)->value('draft_id'))->value('expires_at'));
    $clock->advanceSeconds(20 * 3600);
    $expires = $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk()->json('data.expires_at');
    expect(CarbonImmutable::parse($expires)->equalTo($deedEnds))->toBeTrue();

    $clock->advanceSeconds(5 * 3600); // past the deed's end
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertStatus(422)->assertJsonPath('error.fields.violations.0.code', 'deed_expired');
});

test('money sent after the account closed is paid_late: refunded, never called no money taken in', function (): void {
    [, , $ref, $clock] = rbCheckout();
    $clock->advanceSeconds(24 * 3600 + 5);
    $r = rbTransfer($ref, 120_000_000, 51)->assertOk()->json('data');
    expect($r['reason'])->toBe('paid_late')->and($r['message'])->toContain('returned')->not->toContain('no money was taken in');
    expect(DB::table('refund_tasks')->where('reason', 'paid_late')->value('amount_minor'))->toBe(120_000_000);
    expect(rbInbox())->toContain('₦1,200,000');
});

test('a second transfer after the letting is funded is refunded as overpaid', function (): void {
    [, , $ref] = rbCheckout();
    rbTransfer($ref, 120_000_000, 61)->assertOk()->assertJsonPath('data.credited', true);
    rbTransfer($ref, 5_000_000, 62)->assertOk()->assertJsonPath('data.reason', 'overpaid');
    expect(DB::table('refund_tasks')->where('reason', 'overpaid')->value('amount_minor'))->toBe(5_000_000);
});

// R-07 ---------------------------------------------------------------------------------------------------------------

/** A funded no-agent letting (caretaker carries), paid on 1 Dec 2026 for a tenancy starting 1 Jan 2027. */
function rbFunded(): array
{
    [$tenant, $landlord, $ref, $clock] = rbCheckout();
    rbTransfer($ref, 120_000_000, 91)->assertOk()->assertJsonPath('data.credited', true);
    $caretaker = WkUser::query()->findOrFail((int) DB::table('lettings')->where('ref', $ref)->value('agent_user_id'));

    return [$tenant, $landlord, $caretaker, $ref, $clock];
}

/** The package sweeper on the test's frozen clock (the bound one runs on real time). */
function rbSweep(FakeClock $clock): void
{
    $resolver = app()->bound(PayoutAccountResolver::class) ? app(PayoutAccountResolver::class) : null;
    (new DeadlineSweeper($clock, $resolver))->sweep();
}

function rbDeal(string $ref): object
{
    return DB::table('escrow_deals')->where('id', DB::table('lettings')->where('ref', $ref)->value('deal_id'))->first();
}

test('the dispatch window runs to seven days after the tenancy start, not 24 or 72 hours after payment', function (): void {
    [, $landlord, , $ref, $clock] = rbFunded();
    $deal = rbDeal($ref);
    expect($deal->deadline_kind)->toBe('dispatch')
        ->and(CarbonImmutable::parse($deal->deadline_at)->equalTo(CarbonImmutable::parse('2027-01-08T00:00:00+01:00')))->toBeTrue();

    $clock->advanceSeconds(10 * 86400);
    rbSweep($clock);
    expect(rbDeal($ref)->state)->toBe('funded'); // the old 72 hours would have refunded the tenant here

    $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->assertJsonPath('data.window.kind', 'dispatch')
        ->assertJsonPath('data.window.ends_at', '2027-01-08T00:00:00+01:00');
});

test('the landlord is reminded at 50, 80 and 95 percent of the dispatch window, once each', function (): void {
    [, $landlord, , $ref, $clock] = rbFunded();
    // 1 Dec 10:00 to 8 Jan 00:00 is 37 days 14 hours (902 h). 50% is 451 h in.
    $notices = fn (): int => DB::table('sms_messages')->where('to_user_id', $landlord->id)->where('kind', 'window')->count();

    $clock->advanceSeconds(450 * 3600);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect($notices())->toBe(0);
    $clock->advanceSeconds(2 * 3600);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect($notices())->toBe(1);
    $clock->advanceSeconds(300 * 3600); // past 80% (721.6 h)
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect($notices())->toBe(2);
    $clock->advanceSeconds(120 * 3600); // past 95% (856.9 h)
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect($notices())->toBe(3);
    Sanctum::actingAs($landlord);
    expect(rbInbox())->toContain('Mark the flat ready')->toContain('Simulated SMS');
});

test('the pickup window is five days from keys ready, never earlier than five days from the tenancy start', function (): void {
    [$tenant, $landlord, $caretaker, $ref, $clock] = rbFunded();
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($caretaker);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk(); // 1 Dec, a month before the start
    $deal = rbDeal($ref);
    expect($deal->deadline_kind)->toBe('pickup')
        ->and(CarbonImmutable::parse($deal->deadline_at)->equalTo(CarbonImmutable::parse('2027-01-06T00:00:00+01:00')))->toBeTrue();

    $clock->advanceSeconds(7 * 86400);
    rbSweep($clock);
    expect(rbDeal($ref)->state)->toBe('arrived'); // the old 48 hours would have paid the landlord here
});

test('the tenant can extend the pickup window by 48 hours, once, before it runs out', function (): void {
    [$tenant, $landlord, $caretaker, $ref, $clock] = rbFunded();
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/extend", [])->assertStatus(422); // no pickup window yet
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    $this->postJson("/api/v1/lettings/{$ref}/extend", [])->assertStatus(403); // the tenant's choice only
    Sanctum::actingAs($caretaker);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk();
    $before = CarbonImmutable::parse(rbDeal($ref)->deadline_at);

    Sanctum::actingAs($tenant);
    $this->getJson("/api/v1/lettings/{$ref}")->assertJsonPath('data.window.kind', 'pickup')->assertJsonPath('data.window.can_extend', true);
    $this->postJson("/api/v1/lettings/{$ref}/extend", [])->assertOk()->assertJsonPath('data.window.can_extend', false);
    expect(CarbonImmutable::parse(rbDeal($ref)->deadline_at)->equalTo($before->addHours(48)))->toBeTrue();
    $this->postJson("/api/v1/lettings/{$ref}/extend", [])->assertStatus(422);

    $clock->advanceSeconds(901 * 3600); // 7 Jan 23:00: past the first end (6 Jan), inside the extension (8 Jan)
    rbSweep($clock);
    expect(rbDeal($ref)->state)->toBe('arrived');
    $clock->advanceSeconds(2 * 3600);
    rbSweep($clock);
    expect(rbDeal($ref)->state)->toBe('completed_auto_released');
});

// R-08 ---------------------------------------------------------------------------------------------------------------

test('addresses written differently are one place, and different units are not', function (): void {
    expect(PropertyAddress::normalize('No. 12, Barnawa G.R.A.'))->toBe(PropertyAddress::normalize('12 barnawa gra'));
    expect(PropertyAddress::normalize('12 Kachia Rd.'))->toBe('12 kachia road');
    $a = new PropertyAddress('KD', 'Kaduna South', 'No. 12, Barnawa G.R.A.', 'Flat B');
    $b = new PropertyAddress('kd', 'kaduna  south', '12 Barnawa GRA', 'flat b');
    $c = new PropertyAddress('KD', 'Kaduna South', '12 Barnawa GRA', 'Flat C');
    expect($a->fingerprint())->toBe($b->fingerprint())->and($a->fingerprint())->not->toBe($c->fingerprint());
    expect(PropertyVerificationService::meterFingerprint('0411 2233 4455', 'Flat B'))->toBe('041122334455#b');
});

test('one meter can feed two flats, but the same unit cannot be held twice', function (): void {
    [$landlord] = rbMember('Landlord');
    $caretaker = rbCaretaker($landlord);
    [$tenantA, $phoneA] = rbMember('Tenant A');
    [$tenantB, $phoneB] = rbMember('Tenant B');
    [$tenantC, $phoneC] = rbMember('Tenant C');
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();

    [$refA] = rbLetUnit($phoneA, 'Flat A', ['2027-01-01', '2027-12-31']);
    [$refB] = rbLetUnit($phoneB, 'Flat B', ['2027-01-01', '2027-12-31']);

    rbPay($tenantA, $refA, 71)->assertOk()->assertJsonPath('data.credited', true);
    rbPay($tenantB, $refB, 72)->assertOk()->assertJsonPath('data.credited', true);
    // Flat B is held for those dates: the landlord cannot lock a second deed for it (fix 5), and no account is issued.
    Sanctum::actingAs($landlord);
    $this->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455', 'unit_label' => 'flat b'])->assertOk();
    $listing = $this->postJson('/api/v1/listings', ['title' => '2-bed flat, flat b', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA', 'street_address' => '12 Kachia Road', 'unit_label' => 'flat b', 'bedrooms' => 2, 'rent_minor' => 120_000_000, 'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0])->assertCreated()->json('data.id');
    $refB2 = $this->postJson('/api/v1/lettings', ['listing_id' => $listing, 'tenant_phone' => $phoneC, 'tenancy_start_date' => '2027-06-01', 'tenancy_end_date' => '2028-05-31'])->assertCreated()->json('data.ref');
    $this->postJson("/api/v1/lettings/{$refB2}/landlord-lock", [])->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING');
    expect(VirtualAccount::query()->count())->toBe(2);
});

test('a released tenancy keeps the flat until its end date', function (): void {
    [$landlord, $tenant, , $ref] = rbLockedLetting(false, ['2027-01-01', '2027-12-31']);
    rbPay($tenant, $ref, 81)->assertOk();
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    DB::table('escrow_deals')->update(['state' => 'completed_released']); // the released state, set directly: the flow to it is the R-09 test

    [$tenant2, $phone2] = rbMember('Tenant 2');
    Sanctum::actingAs($landlord);
    $listing = $this->postJson('/api/v1/listings', ['title' => '2-bed flat, Flat B', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA', 'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B', 'bedrooms' => 2, 'rent_minor' => 120_000_000, 'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0])->assertCreated()->json('data.id');
    $overlap = $this->postJson('/api/v1/lettings', ['listing_id' => $listing, 'tenant_phone' => $phone2, 'tenancy_start_date' => '2027-06-01', 'tenancy_end_date' => '2028-05-31'])->assertCreated()->json('data.ref');
    $this->postJson("/api/v1/lettings/{$overlap}/landlord-lock", [])->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING'); // fix 5
    Sanctum::actingAs($landlord);
    [$after] = rbLetUnit($phone2, 'Flat B', ['2028-01-01', '2028-12-31']);
    rbPay($tenant2, $after, 83)->assertOk()->assertJsonPath('data.credited', true);
});
