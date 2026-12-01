<?php

declare(strict_types=1);

use App\Models\Letting;
use App\Models\VirtualAccount;
use App\Services\Payments\SandboxVirtualAccount;
use Carbon\CarbonImmutable;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Parties\Grants;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// Fix 10 (server): a silent tenant gets one automatic extension, arrival is confirmed by the tenant and can carry
// evidence, and the tenancy start may be up to five years away. Everything goes through the HTTP API.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
});

/** Sign up and verify the phone. Returns [user, phone]. */
function f10Member(string $name): array
{
    $phone = '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT);
    $res = test()->postJson('/api/v1/auth/register', ['name' => $name, 'phone' => $phone, 'password' => 'correct-horse-staple'])->assertCreated();
    $user = WkUser::query()->findOrFail($res->json('data.user.id'));
    Sanctum::actingAs($user);
    preg_match('/\b(\d{6})\b/', json_encode(test()->getJson('/api/v1/inbox')->json('data'), JSON_THROW_ON_ERROR), $m);
    test()->postJson('/api/v1/auth/otp/verify', ['code' => $m[1]])->assertOk();

    return [$user->refresh(), $phone];
}

/** The landlord's caretaker (₦0 fee) who carries the keys. */
function f10Caretaker(WkUser $landlord): WkUser
{
    [$caretaker, $phone] = f10Member('Caretaker '.random_int(1, 9999));
    postBank(['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/agents/invite', ['phone' => $phone, 'kind' => 'caretaker'])->assertCreated();
    Sanctum::actingAs($caretaker);
    $invites = test()->getJson('/api/v1/agents/invites')->assertOk()->json('data');
    test()->postJson('/api/v1/agents/invites/'.$invites[0]['id'].'/accept', [])->assertOk();

    return $caretaker;
}

/**
 * List a unit and draft a letting for the tenant as the signed-in landlord; returns the create response.
 *
 * @param  array{0: string, 1: string}  $dates
 */
function f10Draft(string $tenantPhone, string $unit, array $dates): TestResponse
{
    test()->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455', 'unit_label' => $unit])->assertOk();
    $listingId = test()->postJson('/api/v1/listings', [
        'title' => "2-bed flat, {$unit}", 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'unit_label' => $unit, 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ])->assertCreated()->json('data.id');

    return test()->postJson('/api/v1/lettings', ['listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => $dates[0], 'tenancy_end_date' => $dates[1]]);
}

function f10Transfer(string $ref, int $amount, int $eventId): TestResponse
{
    $va = VirtualAccount::query()->where('letting_id', DB::table('lettings')->where('ref', $ref)->value('id'))->orderByDesc('id')->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateTransfer($va, $amount, $eventId);

    return test()->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')]);
}

/**
 * A funded letting with a caretaker, on a frozen clock at 1 Dec 2026 10:00 (Lagos), tenancy from 1 Jan 2027.
 * Returns [tenant, landlord, caretaker, ref, FakeClock].
 *
 * @param  array{0: string, 1: string}  $dates
 */
function f10Funded(array $dates = ['2027-01-01', '2027-12-31'], bool $pay = true, string $unit = 'Flat B'): array
{
    $clock = new FakeClock(CarbonImmutable::parse('2026-12-01T10:00:00+01:00'));
    app()->instance(Engine::BASE_CLOCK, $clock);
    [$landlord] = f10Member('Landlord '.random_int(1, 9999));
    [$tenant, $tenantPhone] = f10Member('Tenant '.random_int(1, 9999));
    $caretaker = f10Caretaker($landlord);
    Sanctum::actingAs($landlord);
    postBank(['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();
    $ref = f10Draft($tenantPhone, $unit, $dates)->assertCreated()->json('data.ref');
    test()->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();
    if ($pay) {
        Sanctum::actingAs($tenant);
        test()->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();
        f10Transfer($ref, 120_000_000, random_int(1000, 9_999_999))->assertOk()->assertJsonPath('data.credited', true);
    }

    return [$tenant, $landlord, $caretaker, $ref, $clock];
}

/** Landlord marks the flat ready; the caretaker confirms the keys (1 Dec 10:00, pickup ends 6 Jan 00:00). */
function f10Arrive(WkUser $landlord, WkUser $caretaker, string $ref, array $body = []): TestResponse
{
    Sanctum::actingAs($landlord);
    test()->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($caretaker);

    return test()->postJson("/api/v1/lettings/{$ref}/keys-ready", $body);
}

function f10Deal(string $ref): object
{
    return DB::table('escrow_deals')->where('id', DB::table('lettings')->where('ref', $ref)->value('deal_id'))->first();
}

function f10Row(string $ref): object
{
    return DB::table('lettings')->where('ref', $ref)->first();
}

function f10Sweep(FakeClock $clock): void
{
    $resolver = app()->bound(PayoutAccountResolver::class) ? app(PayoutAccountResolver::class) : null;
    (new DeadlineSweeper($clock, $resolver))->sweep();
}

function f10Notices(WkUser $user, string $key = 'window'): int
{
    return DB::table('sms_messages')->where('to_user_id', $user->id)->where('kind', $key)->count();
}

// 1. A tenant who never shows up -------------------------------------------------------------------------------------

test('a silent tenant gets exactly one 72 hour extension at the 95 percent point, and no second one', function (): void {
    [$tenant, $landlord, $caretaker, $ref, $clock] = f10Funded();
    f10Arrive($landlord, $caretaker, $ref)->assertOk();
    $end = CarbonImmutable::parse(f10Deal($ref)->deadline_at);
    expect($end->equalTo(CarbonImmutable::parse('2027-01-06T00:00:00+01:00')))->toBeTrue();

    // 1 Dec 10:00 to 6 Jan 00:00 is 854 h. 95% is 811.3 h in; at 800 h nothing happens.
    $clock->advanceSeconds(800 * 3600);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect(CarbonImmutable::parse(f10Deal($ref)->deadline_at)->equalTo($end))->toBeTrue()
        ->and(f10Row($ref)->window_auto_extended_at)->toBeNull();

    $clock->advanceSeconds(12 * 3600);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect(CarbonImmutable::parse(f10Deal($ref)->deadline_at)->equalTo($end->addHours(72)))->toBeTrue()
        ->and(f10Row($ref)->window_auto_extended_at)->not->toBeNull();
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect(CarbonImmutable::parse(f10Deal($ref)->deadline_at)->equalTo($end->addHours(72)))->toBeTrue();

    // Both the tenant and the carrier are told.
    foreach ([$tenant, $caretaker] as $who) {
        Sanctum::actingAs($who);
        expect(json_encode($this->getJson('/api/v1/inbox')->json('data'), JSON_THROW_ON_ERROR))->toContain('No response');
    }

    // A second silent period is not extended: run the job through the whole new window.
    $clock->advanceSeconds(70 * 3600);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    $clock->advanceSeconds(20 * 3600);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect(CarbonImmutable::parse(f10Deal($ref)->deadline_at)->equalTo($end->addHours(72)))->toBeTrue()
        ->and((int) f10Row($ref)->window_auto_extensions)->toBe(1);

    // The timeline says so, and the money rule is the package's: silence to the end pays the landlord.
    Sanctum::actingAs($tenant);
    $labels = collect($this->getJson("/api/v1/lettings/{$ref}")->json('data.timeline'))->pluck('label', 'event_key');
    expect($labels['window_auto_extended'])->toBe('No response from the tenant: the window was extended once');
    $clock->advanceSeconds(30 * 3600); // past the extended end (926 h)
    f10Sweep($clock);
    expect(f10Deal($ref)->state)->toBe('completed_auto_released');
});

test('a tenant who looked at the letting after arrival gets no automatic extension', function (): void {
    [$tenant, $landlord, $caretaker, $ref, $clock] = f10Funded();
    Sanctum::actingAs($tenant);
    $this->getJson("/api/v1/lettings/{$ref}")->assertOk(); // before arrival: does not count
    expect(f10Row($ref)->tenant_seen_at)->toBeNull();
    f10Arrive($landlord, $caretaker, $ref)->assertOk();
    Sanctum::actingAs($landlord);
    $this->getJson("/api/v1/lettings/{$ref}")->assertOk(); // another party's read does not count
    Sanctum::actingAs($caretaker);
    $this->getJson("/api/v1/lettings/{$ref}")->assertOk();
    expect(f10Row($ref)->tenant_seen_at)->toBeNull();

    Sanctum::actingAs($tenant);
    $this->getJson("/api/v1/lettings/{$ref}")->assertOk();
    expect(f10Row($ref)->tenant_seen_at)->not->toBeNull();

    $end = CarbonImmutable::parse(f10Deal($ref)->deadline_at);
    $clock->advanceSeconds(830 * 3600);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect(CarbonImmutable::parse(f10Deal($ref)->deadline_at)->equalTo($end))->toBeTrue()
        ->and(f10Row($ref)->window_auto_extended_at)->toBeNull();
});

test('opening the codes, or the inbox after arrival, also counts as the tenant being there', function (): void {
    [$tenant, $landlord, $caretaker, $ref] = f10Funded();
    f10Arrive($landlord, $caretaker, $ref)->assertOk();
    Sanctum::actingAs($tenant);
    $this->getJson('/api/v1/inbox')->assertOk();
    expect(f10Row($ref)->tenant_seen_at)->not->toBeNull();

    DB::table('lettings')->where('ref', $ref)->update(['tenant_seen_at' => null]);
    $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertOk();
    expect(f10Row($ref)->tenant_seen_at)->not->toBeNull();
});

test('the automatic extension is a config setting, and it stacks with the tenant\'s own 48 hours only up to the limits', function (): void {
    config(['escrow.rent_windows.silent_extend_max' => 0]);
    [$tenant, $landlord, $caretaker, $ref, $clock] = f10Funded();
    f10Arrive($landlord, $caretaker, $ref)->assertOk();
    $end = CarbonImmutable::parse(f10Deal($ref)->deadline_at);
    $clock->advanceSeconds(830 * 3600);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect(CarbonImmutable::parse(f10Deal($ref)->deadline_at)->equalTo($end))->toBeTrue(); // switched off

    config(['escrow.rent_windows.silent_extend_max' => 1, 'escrow.rent_windows.silent_extend_hours' => 24]);
    $this->artisan('maigida:window-reminders')->assertSuccessful();
    expect(CarbonImmutable::parse(f10Deal($ref)->deadline_at)->equalTo($end->addHours(24)))->toBeTrue(); // the hours are config

    // The tenant's own 48 hours is separate and still once: 24 + 48 on top of the first end, then nothing more.
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/extend", [])->assertOk();
    $this->postJson("/api/v1/lettings/{$ref}/extend", [])->assertStatus(422);
    expect(CarbonImmutable::parse(f10Deal($ref)->deadline_at)->equalTo($end->addHours(72)))->toBeTrue();
});

// 2. A false arrival --------------------------------------------------------------------------------------------------

test('arrival tells the tenant at once to report a problem, and the tenant confirms with Keys received (no state change)', function (): void {
    [$tenant, $landlord, $caretaker, $ref] = f10Funded();
    f10Arrive($landlord, $caretaker, $ref)->assertOk();

    Sanctum::actingAs($tenant);
    $inbox = collect($this->getJson('/api/v1/inbox')->json('data.messages'));
    $notice = $inbox->firstWhere('kind', 'arrival_ask');
    expect($notice['body'])->toContain('Did the keys get handed over? If not, report a problem now');

    $show = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data');
    expect($show['arrival_confirmed_by_tenant'])->toBeNull()->and($show['tenant_keys_received_at'])->toBeNull();
    $state = f10Deal($ref)->state;

    $first = $this->postJson("/api/v1/lettings/{$ref}/keys-received", [])->assertOk()->json('data');
    expect($first['tenant_keys_received_at'])->not->toBeNull();
    $second = $this->postJson("/api/v1/lettings/{$ref}/keys-received", [])->assertOk()->json('data');
    expect($second['tenant_keys_received_at'])->toBe($first['tenant_keys_received_at'])
        ->and(f10Deal($ref)->state)->toBe($state);
    $show = $this->getJson("/api/v1/lettings/{$ref}")->json('data');
    expect($show['arrival_confirmed_by_tenant'])->toBe($first['tenant_keys_received_at']);
    $keys = collect($show['timeline'])->pluck('event_key');
    expect($keys)->toContain('keys_received');

    foreach ([$landlord, $caretaker] as $other) {
        Sanctum::actingAs($other);
        $this->postJson("/api/v1/lettings/{$ref}/keys-received", [])->assertStatus(403);
    }
});

test('Keys received is refused before the keys are ready, and opening the codes counts as receiving them', function (): void {
    [$tenant, $landlord, $caretaker, $ref] = f10Funded();
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/keys-received", [])->assertStatus(422);

    f10Arrive($landlord, $caretaker, $ref)->assertOk();
    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertOk();
    expect(f10Row($ref)->tenant_keys_received_at)->not->toBeNull();
});

test('arrival may carry a photo or a live video, shown to the tenant and in the timeline; a stranger\'s or wrong-purpose key is refused', function (): void {
    [$tenant, $landlord, $caretaker, $ref] = f10Funded();
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($caretaker);

    $theirs = mediaKeyFor($tenant, 'arrival_photo');
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $theirs, 'media_purpose' => 'arrival_photo'])->assertStatus(422);
    $wrong = mediaKeyFor($caretaker, 'dispute_evidence');
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $wrong, 'media_purpose' => 'arrival_photo'])->assertStatus(422);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $wrong, 'media_purpose' => 'listing_photo'])->assertStatus(422);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['lat' => 10.5])->assertStatus(422); // no GPS is asked for or kept
    expect(f10Deal($ref)->state)->toBe('dispatched');

    $key = mediaKeyFor($caretaker, 'arrival_photo');
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $key, 'media_purpose' => 'arrival_photo'])->assertOk();
    expect(f10Row($ref)->arrival_media_key)->toBe($key)
        ->and(DB::table('media_uploads')->where('key', $key)->value('attached_at'))->not->toBeNull();

    Sanctum::actingAs($tenant);
    $arrival = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data.arrival');
    expect($arrival['evidence']['kind'])->toBe('photo')->and($arrival['evidence']['purpose'])->toBe('arrival_photo')
        ->and($arrival['evidence']['url'])->toContain('/media/')
        ->and($arrival['evidence'])->not->toHaveKey('key');
    $events = collect($this->getJson("/api/v1/lettings/{$ref}")->json('data.timeline'))->pluck('event_key');
    expect($events)->toContain('arrival_evidence');
});

test('an arrival with a live video is accepted and keys-ready with no evidence still works', function (): void {
    [, $landlord, $caretaker, $ref] = f10Funded();
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($caretaker);
    $key = mediaKeyFor($caretaker, 'live_video', 'video');
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $key, 'media_purpose' => 'live_video'])->assertOk();
    expect(f10Row($ref)->arrival_media_kind)->toBe('video');

    [, $landlord2, $caretaker2, $ref2] = f10Funded(['2027-01-01', '2027-12-31'], true, 'Flat K');
    f10Arrive($landlord2, $caretaker2, $ref2)->assertOk();
    expect(f10Row($ref2)->arrival_media_key)->toBeNull();
});

test('a dispute opened before the tenant confirmed the keys is flagged arrival_unconfirmed for the resolver, and one after is not', function (): void {
    foreach ([false, true] as $confirmed) {
        [$tenant, $landlord, $caretaker, $ref] = f10Funded(['2027-01-01', '2027-12-31'], true, $confirmed ? 'Flat Y' : 'Flat X');
        $resolver = f10Member('Resolver '.random_int(1, 9999))[0];
        app(Grants::class)->grant($resolver, 'resolver');
        $key = mediaKeyFor($caretaker, 'arrival_photo');
        f10Arrive($landlord, $caretaker, $ref, ['media_key' => $key, 'media_purpose' => 'arrival_photo'])->assertOk();

        Sanctum::actingAs($tenant);
        if ($confirmed) {
            $this->postJson("/api/v1/lettings/{$ref}/keys-received", [])->assertOk();
        }
        $this->postJson("/api/v1/lettings/{$ref}/disputes", ['reasons' => ['keys_do_not_open']])->assertOk();

        Sanctum::actingAs($resolver);
        $dispute = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data.dispute');
        expect($dispute['arrival_unconfirmed'])->toBe(! $confirmed)
            ->and($dispute['arrival_evidence_kind'])->toBe('photo')
            ->and($dispute['summary'])->toHaveCount(3);

        // The tenant and the other parties never get the resolver-only flag.
        Sanctum::actingAs($tenant);
        expect($this->getJson("/api/v1/lettings/{$ref}")->json('data.dispute'))->not->toHaveKey('arrival_unconfirmed');
    }
});

// 3. Date horizon -----------------------------------------------------------------------------------------------------

test('the tenancy start may be up to five years ahead; later is refused with the last allowed date; the past is refused', function (): void {
    $clock = new FakeClock(CarbonImmutable::parse('2026-12-01T10:00:00+01:00'));
    app()->instance(Engine::BASE_CLOCK, $clock);
    [$landlord] = f10Member('Landlord');
    [, $tenantPhone] = f10Member('Tenant');
    Sanctum::actingAs($landlord);
    postBank(['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();

    expect(config('mai-gida.lettings.max_start_days'))->toBe(1825);
    // 1825 days after 1 Dec 2026 is 30 Nov 2031.
    f10Draft($tenantPhone, 'Flat A', ['2031-11-30', '2032-11-29'])->assertCreated();
    $late = f10Draft($tenantPhone, 'Flat B', ['2031-12-01', '2032-11-30'])->assertStatus(422)->assertJsonPath('error.code', 'VALIDATION_ERROR');
    expect($late->json('error.fields.tenancy_start_date.0'))->toContain('30 November 2031');
    $past = f10Draft($tenantPhone, 'Flat C', ['2026-11-30', '2027-11-29'])->assertStatus(422);
    expect($past->json('error.fields.tenancy_start_date.0'))->toContain('today');
    f10Draft($tenantPhone, 'Flat D', ['2026-12-01', '2027-11-30'])->assertCreated(); // today is allowed

    config(['mai-gida.lettings.max_start_days' => 30]);
    f10Draft($tenantPhone, 'Flat E', ['2027-01-15', '2028-01-14'])->assertStatus(422);
});

test('hold_months_estimate counts the months from the expected payment to the tenancy start', function (): void {
    [$tenant, $landlord, , $ref] = f10Funded(['2027-06-01', '2028-05-31'], false, 'Flat H');
    Sanctum::actingAs($tenant);
    // Unpaid: payment is expected within the 24 h account life (2 Dec 10:00); the deed lasts 14 days, so 24 h wins.
    // 2 Dec 2026 to 1 Jun 2027 is 181 days, about 5.9 months, so 6.
    $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->assertJsonPath('data.hold_months_estimate', 6);
    $this->getJson('/api/v1/lettings')->assertOk()->assertJsonPath('data.lettings.0.hold_months_estimate', 6);

    // Funded: counted from the day the money was held (1 Dec).
    $this->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();
    f10Transfer($ref, 120_000_000, 92)->assertOk();
    $this->getJson("/api/v1/lettings/{$ref}")->assertJsonPath('data.hold_months_estimate', 6);

    [$tenant2, , , $near] = f10Funded(['2026-12-05', '2027-12-04'], false, 'Flat N');
    Sanctum::actingAs($tenant2);
    $this->getJson("/api/v1/lettings/{$near}")->assertJsonPath('data.hold_months_estimate', 0);
});

test('the double-letting guard still refuses an overlap, now for a start years away', function (): void {
    [$tenant, $landlord, , $ref] = f10Funded(['2030-01-01', '2030-12-31']);
    [, $phoneB] = f10Member('Second tenant');
    Sanctum::actingAs($landlord);
    $second = f10Draft($phoneB, 'Flat B', ['2030-06-01', '2031-05-31'])->assertCreated()->json('data.ref');
    $this->postJson("/api/v1/lettings/{$second}/landlord-lock", [])->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING');
    expect(Letting::query()->where('ref', $ref)->exists())->toBeTrue();
});

// Closing fix B1: a Carbon written through Eloquent has no offset on the wire, so the database session time zone decided what
// it meant (Africa/Lagos on the dev server: a UTC 03:30 was stored as 03:30 Lagos, an hour early, and sorted before the landlord's step).
test('arrival times are Lagos-local and in order, in the timeline and the inbox', function (): void {
    [$tenant, $landlord, $caretaker, $ref, $clock] = f10Funded();
    $clock->set(CarbonImmutable::parse('2026-12-01T03:30:00Z')); // 04:30 in Lagos
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    $clock->advanceSeconds(60);
    Sanctum::actingAs($caretaker);
    $key = mediaKeyFor($caretaker, 'arrival_photo');
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $key, 'media_purpose' => 'arrival_photo'])->assertOk();

    Sanctum::actingAs($tenant);
    $timeline = collect($this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data.timeline'));
    $ready = $timeline->firstWhere('event_key', 'dispatch');
    $evidence = $timeline->firstWhere('event_key', 'arrival_evidence');
    expect($ready['at'])->toBe('2026-12-01T04:30:00+01:00')
        ->and($evidence['at'])->toBe('2026-12-01T04:31:00+01:00')
        ->and($timeline->pluck('event_key')->search('arrival_evidence'))->toBeGreaterThan($timeline->pluck('event_key')->search('dispatch'))
        ->and($this->getJson("/api/v1/lettings/{$ref}")->json('data.arrival.evidence.at'))->toBe('2026-12-01T04:31:00+01:00');

    $inbox = collect($this->getJson('/api/v1/inbox')->assertOk()->json('data.messages'))->firstWhere('kind', 'arrival_ask');
    expect(CarbonImmutable::parse($inbox['delivered_at'])->setTimezone('Africa/Lagos')->format('H:i'))->toBe('04:31')
        ->and(DB::selectOne('show timezone')->TimeZone)->toBe('UTC');
});

test('an arrival video is accepted, shown to the tenant with no location, and a photo or video cannot pose as the other', function (): void {
    [$tenant, $landlord, $caretaker, $ref] = f10Funded();
    Storage::fake('local');
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($caretaker);

    // A video key cannot be sent as the photo purpose, nor a photo key as the video purpose, nor a live video as arrival_video.
    $video = mediaKeyFor($caretaker, 'arrival_video', 'video');
    $photo = mediaKeyFor($caretaker, 'arrival_photo');
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $video, 'media_purpose' => 'arrival_photo'])->assertStatus(422);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $photo, 'media_purpose' => 'arrival_video'])->assertStatus(422);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $video, 'media_purpose' => 'arrival_video', 'lat' => 10.5])->assertStatus(422);
    expect(f10Deal($ref)->state)->toBe('dispatched');

    $file = $this->post('/api/v1/media', ['purpose' => 'arrival_video', 'file' => UploadedFile::fake()->create('keys.mp4', 300, 'video/mp4')], ['Accept' => 'application/json'])->assertCreated();
    $key = (string) $file->json('data.key');
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", ['media_key' => $key, 'media_purpose' => 'arrival_video'])->assertOk();
    expect(f10Row($ref)->arrival_media_kind)->toBe('video')->and(f10Row($ref)->arrival_media_purpose)->toBe('arrival_video')
        ->and(DB::table('media_uploads')->where('key', $key)->value('attached_at'))->not->toBeNull();

    Sanctum::actingAs($tenant);
    $show = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data');
    $evidence = $show['arrival']['evidence'];
    expect($evidence['kind'])->toBe('video')->and($evidence['purpose'])->toBe('arrival_video')
        ->and($evidence['url'])->toContain('/media/')->and($evidence)->not->toHaveKey('key')
        ->and(json_encode($show['arrival']))->not->toMatch('/lat|lng|capture|claimed/i')
        ->and(collect($show['timeline'])->firstWhere('event_key', 'arrival_evidence')['label'])->toBe('Keys confirmed with a video');
    $this->get($evidence['url'])->assertOk()->assertHeader('Content-Type', 'video/mp4');
});

// Round 9, B6: a step on a letting that already went to the resolver says why, not a bare "not available".

test('B6: confirming keys after the transit window ran out says the letting is with the resolver', function (): void {
    [$tenant, $landlord, $caretaker, $ref, $clock] = f10Funded();
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();

    $clock->advanceHours(24 * 30);
    f10Sweep($clock);
    expect(f10Deal($ref)->state)->toBe('disputed_pending_resolution');

    Sanctum::actingAs($caretaker);
    $res = $this->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertStatus(422);
    expect($res->json('error.code'))->toBe('STATE_RULE_VIOLATION')
        ->and($res->json('error.message'))->toContain('with the resolver')->toContain('time limit')
        ->and($res->json('error.fields.reason'))->toBe('with_resolver')
        ->and($res->json('error.message'))->not->toContain('Refresh the screen');

    Sanctum::actingAs($tenant);
    $this->postJson("/api/v1/lettings/{$ref}/disputes", ['reasons' => []])->assertStatus(422)
        ->assertJsonPath('error.fields.reason', 'with_resolver');
});
