<?php

declare(strict_types=1);

use App\Models\VirtualAccount;
use App\Services\Payments\SandboxVirtualAccount;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Parties\Grants;
use WardenKobo\Workspace\Workspace;

// Fix round 5 (server): a wrong step is a 4xx and never a 500, a flat that cannot be held is refused before money is
// asked for, money that arrives for a letting that can no longer be funded is returned, /states is whole, and a banned
// fee says it is banned.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
});

/** Sign up and verify the phone. Returns [user, phone]. */
function f5Member(string $name): array
{
    $phone = '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT);
    $res = test()->postJson('/api/v1/auth/register', ['name' => $name, 'phone' => $phone, 'password' => 'correct-horse-staple'])->assertCreated();
    $user = WkUser::query()->findOrFail($res->json('data.user.id'));
    Sanctum::actingAs($user);
    preg_match('/\b(\d{6})\b/', json_encode(test()->getJson('/api/v1/inbox')->json('data'), JSON_THROW_ON_ERROR), $m);
    test()->postJson('/api/v1/auth/otp/verify', ['code' => $m[1]])->assertOk();

    return [$user->refresh(), $phone];
}

/** The landlord links a caretaker (₦0 fee, so no agent fee), who confirms the keys. */
function f5Caretaker(WkUser $landlord): WkUser
{
    [$caretaker, $phone] = f5Member('Caretaker '.random_int(1, 9999));
    postBank(['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/agents/invite', ['phone' => $phone, 'kind' => 'caretaker'])->assertCreated();
    Sanctum::actingAs($caretaker);
    $invites = test()->getJson('/api/v1/agents/invites')->assertOk()->json('data');
    test()->postJson('/api/v1/agents/invites/'.$invites[0]['id'].'/accept', [])->assertOk();

    return $caretaker;
}

/**
 * A landlord (verified bank and meter) with one caretaker. Returns [landlord, caretaker]. Use f5Unit() for each flat.
 *
 * @return array{0: WkUser, 1: WkUser}
 */
function f5Landlord(): array
{
    [$landlord] = f5Member('Landlord '.random_int(1, 9999));
    $caretaker = f5Caretaker($landlord);
    Sanctum::actingAs($landlord);
    postBank(['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();

    return [$landlord, $caretaker];
}

/**
 * As the landlord: list a unit and draft the letting. With $lock the deed is also locked. Returns the ref.
 *
 * @param  array{0: string, 1: string}  $dates
 */
function f5Letting(WkUser $landlord, string $tenantPhone, string $unit, array $dates, bool $lock = true): string
{
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455', 'unit_label' => $unit])->assertOk();
    $listingId = test()->postJson('/api/v1/listings', [
        'title' => "2-bed flat, {$unit}", 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'unit_label' => $unit, 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ])->assertCreated()->json('data.id');
    $ref = test()->postJson('/api/v1/lettings', [
        'listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => $dates[0], 'tenancy_end_date' => $dates[1],
    ])->assertCreated()->json('data.ref');

    return $lock ? f5Lock($ref) : $ref;
}

/** The signed-in landlord locks the deed. Returns the ref. */
function f5Lock(string $ref): string
{
    test()->postJson("/api/v1/lettings/{$ref}/landlord-lock", [])->assertOk();

    return $ref;
}

function f5Transfer(string $ref, int $amount, int $eventId): TestResponse
{
    $va = VirtualAccount::query()->where('letting_id', DB::table('lettings')->where('ref', $ref)->value('id'))->orderByDesc('id')->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateTransfer($va, $amount, $eventId);

    return test()->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')]);
}

/** The tenant opens the checkout and pays the whole hold. */
function f5PayAll(WkUser $tenant, string $ref, int $eventId): TestResponse
{
    Sanctum::actingAs($tenant);
    test()->postJson("/api/v1/lettings/{$ref}/checkout", [])->assertOk();

    return f5Transfer($ref, 120_000_000, $eventId);
}

/** @return array{0: WkUser, 1: WkUser, 2: WkUser, 3: string, 4: WkUser} landlord, tenant, caretaker, ref, resolver-less stand-in */
function f5Locked(array $dates = ['2027-01-01', '2027-12-31']): array
{
    [$landlord, $caretaker] = f5Landlord();
    [$tenant, $phone] = f5Member('Tenant '.random_int(1, 9999));
    $ref = f5Letting($landlord, $phone, 'Flat B', $dates);

    return [$landlord, $tenant, $caretaker, $ref, $tenant];
}

function f5Refused(TestResponse $res, int $status, string $code, string $reason): void
{
    $res->assertStatus($status)->assertJsonPath('error.code', $code)->assertJsonPath('error.fields.reason', $reason);
    expect((string) $res->json('error.message'))->not->toContain('RuntimeException')->not->toContain('letting refused:')->not->toBe('');
}

// 1 · a wrong step is a 4xx -------------------------------------------------------------------------------------------

test('every handover action on a letting nobody has paid for is a 422 not_funded, never a 500', function (): void {
    [$landlord, $tenant, $caretaker, $ref] = f5Locked();

    $calls = [
        [$landlord, 'flat-ready', []], [$caretaker, 'keys-ready', []], [$tenant, 'codes/reveal', []],
        [$tenant, 'extend', []], [$caretaker, 'codes/submit', ['kind' => 'release', 'code' => '1234', 'key' => 'f5-k1']],
        [$tenant, 'disputes', ['reasons' => []]], [$tenant, 'resolve', ['buyer' => 1, 'seller' => 0, 'carrier' => 0, 'platform' => 0]],
    ];
    foreach ($calls as [$who, $route, $body]) {
        Sanctum::actingAs($who);
        $res = $this->postJson("/api/v1/lettings/{$ref}/{$route}", $body);
        expect($res->status())->toBeLessThan(500, "{$route} gave {$res->status()}");
        if ($route === 'extend') {
            continue; // the window refusal is its own stable code, covered by the R-07 test
        }
        expect($res->status())->toBe(422, "{$route} gave {$res->status()}: ".$res->getContent());
        f5Refused($res, 422, 'STATE_RULE_VIOLATION', 'not_funded');
        expect($res->json('error.fields.violations.0.code'))->toBe('not_funded');
    }
});

test('a step out of order on a funded letting is a 422 wrong_step, never a 500', function (): void {
    [$landlord, $tenant, $caretaker, $ref] = f5Locked();
    f5PayAll($tenant, $ref, 501)->assertOk()->assertJsonPath('data.credited', true);

    // Arrival before the landlord says the flat is ready.
    Sanctum::actingAs($caretaker);
    f5Refused($this->postJson("/api/v1/lettings/{$ref}/keys-ready", []), 422, 'STATE_RULE_VIOLATION', 'wrong_step');

    // A dispute and a resolution before the keys are even handed over.
    Sanctum::actingAs($tenant);
    f5Refused($this->postJson("/api/v1/lettings/{$ref}/disputes", ['reasons' => []]), 422, 'STATE_RULE_VIOLATION', 'wrong_step');
    [$resolver] = f5Member('Resolver');
    app(Grants::class)->grant($resolver, 'resolver');
    Sanctum::actingAs($resolver);
    // A resolver sees only a disputed letting: this one is not found, which is a 404 and not a 500.
    $this->postJson("/api/v1/lettings/{$ref}/resolve", ['buyer' => 120_000_000, 'seller' => 0, 'carrier' => 0, 'platform' => 0])->assertNotFound();

    // Flat ready twice: the same key replays, it does not move the deal again.
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();

    // Nothing moved the money.
    expect(DB::table('escrow_deals')->value('state'))->toBe('dispatched');
});

test('locking or asking for the account again on a letting that is already paid is refused with already_funded', function (): void {
    [$landlord, $tenant, , $ref] = f5Locked();
    f5PayAll($tenant, $ref, 511)->assertOk();

    Sanctum::actingAs($tenant);
    f5Refused($this->postJson("/api/v1/lettings/{$ref}/checkout", []), 422, 'STATE_RULE_VIOLATION', 'already_funded');
    Sanctum::actingAs($landlord);
    f5Refused($this->postJson("/api/v1/lettings/{$ref}/landlord-lock", []), 422, 'STATE_RULE_VIOLATION', 'already_funded');
    expect(VirtualAccount::query()->count())->toBe(1);
});

// 2 · a flat that cannot be held is refused early ---------------------------------------------------------------------

test('checkout and lock refuse an overlapping tenancy with DOUBLE_LETTING before any account is issued', function (): void {
    [$landlord, $caretaker] = f5Landlord();
    [$tenantA, $phoneA] = f5Member('Tenant A');
    [$tenantB, $phoneB] = f5Member('Tenant B');
    $refA = f5Letting($landlord, $phoneA, 'Flat B', ['2027-01-01', '2027-12-31']);
    $refB = f5Letting($landlord, $phoneB, 'Flat B', ['2027-06-01', '2028-05-31'], false); // drafted while A is only locked: fine
    f5PayAll($tenantA, $refA, 521)->assertOk()->assertJsonPath('data.credited', true);

    // The landlord cannot lock a deed for a flat that is held for those dates.
    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$refB}/landlord-lock", [])->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING');

    // Nor can a deed locked earlier take a checkout once the flat is held.
    $accounts = VirtualAccount::query()->count();
    DB::table('landlord_approvals')->insert([
        'letting_id' => DB::table('lettings')->where('ref', $refB)->value('id'), 'landlord_user_id' => $landlord->id,
        'approved_payload_hash' => 'x', 'locked_account_hash' => 'x', 'approved_at' => now(),
    ]);
    Sanctum::actingAs($tenantB);
    $this->postJson("/api/v1/lettings/{$refB}/checkout", [])->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING');
    expect(VirtualAccount::query()->count())->toBe($accounts);
});

test('part payment taken, the flat then held by another tenant, the rest arrives: the whole amount becomes a refund task and a notice', function (): void {
    [$landlord] = f5Landlord();
    [$tenantA, $phoneA] = f5Member('Tenant A');
    [$tenantB, $phoneB] = f5Member('Tenant B');
    $refA = f5Letting($landlord, $phoneA, 'Flat B', ['2027-01-01', '2027-12-31']);
    $refB = f5Letting($landlord, $phoneB, 'Flat B', ['2027-06-01', '2028-05-31']);

    // B asks for the account and sends 40%.
    Sanctum::actingAs($tenantB);
    $this->postJson("/api/v1/lettings/{$refB}/checkout", [])->assertOk();
    f5Transfer($refB, 48_000_000, 531)->assertOk()->assertJsonPath('data.reason', 'partial');

    // A pays in full: the flat is held.
    f5PayAll($tenantA, $refA, 532)->assertOk()->assertJsonPath('data.credited', true);

    // B sends the rest. The bank has taken 1,200,000 in all; it cannot fund a hold.
    $rest = f5Transfer($refB, 72_000_000, 533);
    $rest->assertOk()->assertJsonPath('data.credited', false)->assertJsonPath('data.reason', 'double_letting')->assertJsonPath('data.refund_minor', 120_000_000);

    $task = DB::table('refund_tasks')->where('letting_id', DB::table('lettings')->where('ref', $refB)->value('id'))->get();
    expect($task)->toHaveCount(1)->and((int) $task[0]->amount_minor)->toBe(120_000_000)->and($task[0]->status)->toBe('open')->and($task[0]->reason)->toBe('cannot_fund');
    expect(DB::table('lettings')->where('ref', $refB)->value('deal_id'))->toBeNull();
    expect(DB::table('transfer_receipts')->where('letting_id', DB::table('lettings')->where('ref', $refB)->value('id'))->where('outcome', '!=', 'refund_due')->count())->toBe(0);

    Sanctum::actingAs($tenantB);
    $status = $this->getJson("/api/v1/lettings/{$refB}")->assertOk()->json('data.transfer');
    expect($status['state'])->toBe('refund_due')->and($status['pending_minor'])->toBe(0)->and($status['refunds'][0]['amount_minor'])->toBe(120_000_000);
    expect(json_encode($this->getJson('/api/v1/inbox')->json('data'), JSON_UNESCAPED_UNICODE))->toContain('₦1,200,000')->toContain('returned');

    // The bank retrying the same delivery changes nothing.
    f5Transfer($refB, 72_000_000, 533)->assertOk()->assertJsonPath('data.reason', 'duplicate');
    expect(DB::table('refund_tasks')->count())->toBe(1);
});

// 3 · /states -------------------------------------------------------------------------------------------------------

test('/states gives all 37 entries to a signed-in member and to the app\'s request shape', function (): void {
    [$member] = f5Member('Reader');
    Sanctum::actingAs($member);
    expect($this->getJson('/api/v1/states')->assertOk()->json('data.states'))->toHaveCount(37);
    expect($this->withHeaders(['Accept' => 'application/json', 'Content-Type' => 'application/json'])->get('/api/v1/states')->assertOk()->json('data.states'))->toHaveCount(37);
    expect($this->get('/api/v1/states')->assertOk()->json('data.states'))->toHaveCount(37);
    expect($this->getJson('/api/v1/states?state=LA&limit=3')->assertOk()->json('data.states'))->toHaveCount(37);
});

// 4 · wording of a ban --------------------------------------------------------------------------------------------------

test('a banned fee says it is banned, and a capped fee says it is capped', function (): void {
    [$member] = f5Member('Checker');
    Sanctum::actingAs($member);
    $text = '2-Bed Yaba, Lagos: Rent ₦2.5M, agency 15% (₦375k), caution ₦200k.';
    $by = array_column($this->postJson('/api/v1/quotes/check', ['text' => $text, 'state' => 'LA'])->assertOk()->json('data.violations'), null, 'code');

    expect($by['caution_deposit_refused']['detail'])->toContain('Lagos law bans this fee')->not->toContain('caps')
        ->and($by['agency_over_cap']['detail'])->toContain('Lagos law caps this fee')->not->toContain('bans');

    // A platform rule is never called law.
    $kd = array_column($this->postJson('/api/v1/quotes/check', ['text' => 'Rent ₦1,200,000. Agency 20%.', 'state' => 'KD'])->assertOk()->json('data.violations'), null, 'code');
    expect($kd['agency_over_cap']['detail'])->toContain('platform rule')->not->toContain('law caps');
});

// Fix round 9b · N3 -----------------------------------------------------------------------------------------------------
// The package stores only an HMAC of each code, so a second reveal can only issue a new pair and revoke the old one.
// The app therefore asks the tenant to confirm before the second open, and says when the first open happened.

/** A funded letting taken to `arrived`. Returns [landlord, tenant, caretaker, ref]. */
function f9Arrived(): array
{
    [$landlord, $tenant, $caretaker, $ref] = f5Locked();
    f5PayAll($tenant, $ref, 901)->assertOk();
    Sanctum::actingAs($landlord);
    test()->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($caretaker);
    test()->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk();

    return [$landlord, $tenant, $caretaker, $ref];
}

test('a second reveal of the codes is refused unless the tenant confirms, and the old codes stop working', function (): void {
    [, $tenant, $caretaker, $ref] = f9Arrived();
    Sanctum::actingAs($tenant);
    expect($this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data.codes_revealed_at'))->toBeNull();

    $first = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertOk()->json('data');
    expect($this->getJson("/api/v1/lettings/{$ref}")->json('data.codes_revealed_at'))->not->toBeNull();

    $res = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", [])->assertStatus(422);
    expect($res->json('error.fields.violations.0.code'))->toBe('codes_already_revealed')
        ->and($res->json('error.fields.violations.0.message'))->toBe('You already opened your codes. Opening them again makes a new pair and the old pair stops working.')
        ->and(json_encode($res->json(), JSON_THROW_ON_ERROR))->not->toContain($first['release'])->not->toContain($first['reject']);

    // The refused call changed nothing: the first pair still works until a confirmed re-open.
    $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", ['confirm_replace' => false])->assertStatus(422);
    $second = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", ['confirm_replace' => true])->assertOk()->json('data');

    while ($second['release'] === $first['release']) { // a 1 in 10,000 chance the new pair repeats the old one
        $second = $this->postJson("/api/v1/lettings/{$ref}/codes/reveal", ['confirm_replace' => true])->assertOk()->json('data');
    }

    Sanctum::actingAs($caretaker);
    $old = $this->postJson("/api/v1/lettings/{$ref}/codes/submit", ['kind' => 'release', 'code' => $first['release'], 'key' => 'f9-old']);
    $old->assertStatus(422)->assertJsonPath('error.message', 'That code is not right.');
    $this->postJson("/api/v1/lettings/{$ref}/codes/submit", ['kind' => 'release', 'code' => $second['release'], 'key' => 'f9-new'])
        ->assertOk()->assertJsonPath('data.to', 'completed_released');
});

// Fix round 9b · N5 -----------------------------------------------------------------------------------------------------
// Measured on the dev DB (48 lettings): the list took 1068 queries and about 590 ms, now 26 and about 200 ms; the detail
// takes 14 to 21 queries. The caps below leave room for a new field but not for a query per row.

/** Run a GET and return [response, number of queries it ran]. */
function f9Queries(string $uri): array
{
    DB::flushQueryLog();
    DB::enableQueryLog();
    $res = test()->getJson($uri)->assertOk();
    $n = count(DB::getQueryLog());
    DB::disableQueryLog();

    return [$res, $n];
}

test('the lettings list costs the same few queries for 2 lettings or for 8, and the detail stays under its cap', function (): void {
    [$landlord, $caretaker] = f5Landlord();
    [$tenant, $phone] = f5Member('Tenant '.random_int(1, 9999));
    $refs = [];
    foreach (['A', 'B'] as $unit) {
        $refs[] = f5Letting($landlord, $phone, "Flat {$unit}", ['2027-01-01', '2027-12-31']);
    }
    Sanctum::actingAs($tenant);
    [, $few] = f9Queries('/api/v1/lettings');

    foreach (['C', 'D', 'E', 'F', 'G', 'H'] as $unit) {
        $refs[] = f5Letting($landlord, $phone, "Flat {$unit}", ['2027-01-01', '2027-12-31']);
    }
    Sanctum::actingAs($tenant);
    [$res, $many] = f9Queries('/api/v1/lettings');

    expect($res->json('data.lettings'))->toHaveCount(8)
        ->and($many)->toBe($few, "list queries grew with the rows: {$few} for 2, {$many} for 8")
        ->and($many)->toBeLessThanOrEqual(40);

    [, $detail] = f9Queries("/api/v1/lettings/{$refs[0]}");
    expect($detail)->toBeLessThanOrEqual(30);
});
