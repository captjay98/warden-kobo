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
use WardenKobo\Workspace\Workspace;

// Fix round 6 (server): the checkout answers with the money's state once money is in, two drafts for one flat, the pickup
// window says its end in words, list rows tell lettings apart, and a name mismatch says what to do next.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
});

function f6Member(string $name): array
{
    $phone = '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT);
    $res = test()->postJson('/api/v1/auth/register', ['name' => $name, 'phone' => $phone, 'password' => 'correct-horse-staple'])->assertCreated();
    $user = WkUser::query()->findOrFail($res->json('data.user.id'));
    Sanctum::actingAs($user);
    preg_match('/\b(\d{6})\b/', json_encode(test()->getJson('/api/v1/inbox')->json('data'), JSON_THROW_ON_ERROR), $m);
    test()->postJson('/api/v1/auth/otp/verify', ['code' => $m[1]])->assertOk();

    return [$user->refresh(), $phone];
}

/** @return array{0: WkUser, 1: WkUser} landlord (verified bank) and the caretaker they linked */
function f6Landlord(): array
{
    [$landlord] = f6Member('Landlord '.random_int(1, 9999));
    [$caretaker, $cPhone] = f6Member('Caretaker '.random_int(1, 9999));
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902', 'account_name' => 'Folake Adeyemi'])->assertOk();
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/agents/invite', ['phone' => $cPhone])->assertCreated();
    Sanctum::actingAs($caretaker);
    $id = test()->getJson('/api/v1/agents/invites')->assertOk()->json('data.0.id');
    test()->postJson("/api/v1/agents/invites/{$id}/accept", [])->assertOk();
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])->assertOk();

    return [$landlord, $caretaker];
}

/** As the landlord: list a unit and draft a letting for the tenant. Returns the ref (the deed is not locked). */
function f6Draft(WkUser $landlord, string $tenantPhone, string $unit, array $dates): string
{
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/verifications/property/meter', ['disco' => 'kaduna-electric', 'meter_number' => '041122334455', 'unit_label' => $unit])->assertOk();
    $listingId = test()->postJson('/api/v1/listings', [
        'title' => "2-bed flat, {$unit}", 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'unit_label' => $unit, 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ])->assertCreated()->json('data.id');

    return test()->postJson('/api/v1/lettings', [
        'listing_id' => $listingId, 'tenant_phone' => $tenantPhone, 'tenancy_start_date' => $dates[0], 'tenancy_end_date' => $dates[1],
    ])->assertCreated()->json('data.ref');
}

function f6Lock(WkUser $landlord, string $ref): TestResponse
{
    Sanctum::actingAs($landlord);

    return test()->postJson("/api/v1/lettings/{$ref}/landlord-lock", []);
}

function f6Transfer(string $ref, int $amount, int $eventId): TestResponse
{
    $va = VirtualAccount::query()->where('letting_id', DB::table('lettings')->where('ref', $ref)->value('id'))->orderByDesc('id')->firstOrFail();
    $payload = app(SandboxVirtualAccount::class)->simulateTransfer($va, $amount, $eventId);

    return test()->postJson('/api/v1/webhooks/nip', $payload, ['x-paystack-signature' => hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), 'whsec_test_maigida')]);
}

function f6Checkout(WkUser $tenant, string $ref): TestResponse
{
    Sanctum::actingAs($tenant);

    return test()->postJson("/api/v1/lettings/{$ref}/checkout", []);
}

/** One locked letting with a tenant, ready to pay. Returns [landlord, tenant, caretaker, ref]. */
function f6Locked(array $dates = ['2027-01-01', '2027-12-31']): array
{
    [$landlord, $caretaker] = f6Landlord();
    [$tenant, $phone] = f6Member('Tenant '.random_int(1, 9999));
    $ref = f6Draft($landlord, $phone, 'Flat B', $dates);
    f6Lock($landlord, $ref)->assertOk();

    return [$landlord, $tenant, $caretaker, $ref];
}

// 1 · F1: the checkout shows where the money is ------------------------------------------------------------------------

test('part payment, then the flat is taken: checkout answers 200 with the part-paid transfer view, not DOUBLE_LETTING', function (): void {
    [$landlord, , , $refA] = f6Locked();
    [$tenantB, $phoneB] = f6Member('Tenant B');
    $refB = f6Draft($landlord, $phoneB, 'Flat B', ['2027-06-01', '2028-05-31']);
    f6Lock($landlord, $refB)->assertOk();

    f6Checkout($tenantB, $refB)->assertOk();
    f6Transfer($refB, 48_000_000, 601)->assertOk()->assertJsonPath('data.reason', 'partial');
    $tenantA = WkUser::query()->findOrFail(DB::table('lettings')->where('ref', $refA)->value('tenant_user_id'));
    f6Checkout($tenantA, $refA)->assertOk();
    f6Transfer($refA, 120_000_000, 602)->assertOk()->assertJsonPath('data.credited', true);

    $res = f6Checkout($tenantB, $refB)->assertOk();
    $show = $this->getJson("/api/v1/lettings/{$refB}")->assertOk()->json('data.transfer');
    expect($res->json('data.transfer.state'))->toBe('partial')
        ->and($res->json('data.transfer.pending_minor'))->toBe(48_000_000)
        ->and($res->json('data.transfer'))->toBe($show);
});

test('refund_due: checkout answers 200 with refunds[] and no open account', function (): void {
    [$landlord, , , $refA] = f6Locked();
    [$tenantB, $phoneB] = f6Member('Tenant B');
    $refB = f6Draft($landlord, $phoneB, 'Flat B', ['2027-06-01', '2028-05-31']);
    f6Lock($landlord, $refB)->assertOk();
    f6Checkout($tenantB, $refB)->assertOk();
    f6Transfer($refB, 48_000_000, 611)->assertOk();
    $tenantA = WkUser::query()->findOrFail(DB::table('lettings')->where('ref', $refA)->value('tenant_user_id'));
    f6Checkout($tenantA, $refA)->assertOk();
    f6Transfer($refA, 120_000_000, 612)->assertOk();
    f6Transfer($refB, 72_000_000, 613)->assertOk()->assertJsonPath('data.reason', 'double_letting');

    $res = f6Checkout($tenantB, $refB)->assertOk();
    expect($res->json('data.transfer.state'))->toBe('refund_due')
        ->and($res->json('data.transfer.refunds.0.amount_minor'))->toBe(120_000_000)
        ->and($res->json('data.transfer.refunds.0.reason'))->toBe('cannot_fund')
        ->and($res->json('data.status'))->toBe('expired');
    expect(VirtualAccount::query()->where('status', 'pending')->where('letting_id', DB::table('lettings')->where('ref', $refB)->value('id'))->count())->toBe(0);
});

test('no money received and the flat taken: the early 422 DOUBLE_LETTING stays', function (): void {
    [$landlord, $tenantA, , $refA] = f6Locked();
    [$tenantB, $phoneB] = f6Member('Tenant B');
    $refB = f6Draft($landlord, $phoneB, 'Flat B', ['2027-06-01', '2028-05-31']);
    f6Lock($landlord, $refB)->assertOk();
    f6Checkout($tenantA, $refA)->assertOk();
    f6Transfer($refA, 120_000_000, 621)->assertOk();

    f6Checkout($tenantB, $refB)->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING');
});

// 2 · two drafts for one flat and dates ----------------------------------------------------------------------------

test('two drafts for the same flat and dates: both may lock, the first to pay holds the flat, the other is refused at checkout and at a later lock', function (): void {
    [$landlord, $caretaker] = f6Landlord();
    [$tenantA, $phoneA] = f6Member('Tenant A');
    [$tenantB, $phoneB] = f6Member('Tenant B');
    $dates = ['2027-01-01', '2027-12-31'];
    $refA = f6Draft($landlord, $phoneA, 'Flat B', $dates);
    $refB = f6Draft($landlord, $phoneB, 'Flat B', $dates);

    f6Lock($landlord, $refA)->assertOk();
    f6Lock($landlord, $refB)->assertOk(); // nothing is held yet, so a second lock is allowed

    // A third draft that is never locked changes nothing.
    [, $phoneC] = f6Member('Tenant C');
    $refC = f6Draft($landlord, $phoneC, 'Flat B', $dates);

    f6Checkout($tenantA, $refA)->assertOk();
    f6Transfer($refA, 120_000_000, 631)->assertOk()->assertJsonPath('data.credited', true);

    // B now has no money in, so the checkout is the early 422; A is unaffected.
    f6Checkout($tenantB, $refB)->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING');
    Sanctum::actingAs($tenantA);
    $this->getJson("/api/v1/lettings/{$refA}")->assertOk()->assertJsonPath('data.deal_state', 'funded');

    // A lock after A is paid is refused with a clear 422 too.
    f6Lock($landlord, $refC)->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING');

    // A stale draft of a taken flat blocks nothing else: another unit on the same meter still locks.
    $refD = f6Draft($landlord, $phoneB, 'Flat C', $dates);
    f6Lock($landlord, $refD)->assertOk();
});

// 3 · F5: the pickup window in words ---------------------------------------------------------------------------------

test('the window carries a plain sentence for its end, in Lagos time', function (): void {
    [$landlord, $tenant, $caretaker, $ref] = f6Locked(['2027-01-01', '2027-12-31']);
    f6Checkout($tenant, $ref)->assertOk();
    f6Transfer($ref, 120_000_000, 641)->assertOk();

    Sanctum::actingAs($landlord);
    $label = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data.window');
    expect($label['kind'])->toBe('dispatch')->and($label['label_en'])->toBe('Landlord to mark the flat ready by Fri 8 Jan 2027, 12:00 am (Lagos time)');

    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    Sanctum::actingAs($caretaker);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk();
    Sanctum::actingAs($tenant);
    $window = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->json('data.window');
    // Keys ready now, tenancy starts 1 Jan 2027: the later of keys-ready+5d and start+5d (6 Jan 2027).
    expect($window['kind'])->toBe('pickup')
        ->and($window['ends_at'])->toBe('2027-01-06T00:00:00+01:00')
        ->and($window['label_en'])->toBe('Pick up by Wed 6 Jan 2027, 12:00 am (Lagos time)');
});

// 4 · list rows ----------------------------------------------------------------------------------------------------

test('list rows carry unit_label, tenancy_start_date and a next_action for the viewer, per role, never a code', function (): void {
    [$landlord, $caretaker] = f6Landlord();
    [$tenant, $phone] = f6Member('Tenant T');
    $ref = f6Draft($landlord, $phone, 'Flat B', ['2027-01-01', '2027-12-31']);
    $row = function (WkUser $who) use ($ref) {
        Sanctum::actingAs($who);
        $rows = collect($this->getJson('/api/v1/lettings')->assertOk()->json('data.lettings'));

        return $rows->firstWhere('ref', $ref);
    };

    // Draft, not locked.
    expect($row($tenant)['next_action'])->toBe('Waiting for landlord to lock')
        ->and($row($landlord)['next_action'])->toBe('Lock bank')
        ->and($row($caretaker)['next_action'])->toBe('Waiting for landlord to lock')
        ->and($row($tenant)['unit_label'])->toBe('Flat B')
        ->and($row($tenant)['tenancy_start_date'])->toBe('2027-01-01');

    f6Lock($landlord, $ref)->assertOk();
    expect($row($tenant)['next_action'])->toBe('Pay by transfer')
        ->and($row($landlord)['next_action'])->toBe('Waiting for tenant to pay');

    f6Checkout($tenant, $ref)->assertOk();
    f6Transfer($ref, 48_000_000, 651)->assertOk();
    expect($row($tenant)['next_action'])->toBe('Send the rest by transfer');
    f6Transfer($ref, 72_000_000, 652)->assertOk();

    expect($row($tenant)['next_action'])->toBe('Waiting for landlord to mark the flat ready')
        ->and($row($landlord)['next_action'])->toBe('Mark keys ready')
        ->and($row($caretaker)['next_action'])->toBe('Waiting for the landlord');

    Sanctum::actingAs($landlord);
    $this->postJson("/api/v1/lettings/{$ref}/flat-ready", [])->assertOk();
    expect($row($caretaker)['next_action'])->toBe('Hand over keys')
        ->and($row($tenant)['next_action'])->toBe('Waiting for the keys');

    Sanctum::actingAs($caretaker);
    $this->postJson("/api/v1/lettings/{$ref}/keys-ready", [])->assertOk();
    expect($row($tenant)['next_action'])->toBe('Test the keys')
        ->and($row($caretaker)['next_action'])->toBe('Enter the tenant\'s code');

    $json = json_encode($row($tenant), JSON_THROW_ON_ERROR);
    expect($json)->not->toContain('release_code')->not->toContain('reject_code');
});

// 5 · name check next step -------------------------------------------------------------------------------------------

test('a name mismatch carries a plain next step on resolve and on the 422', function (): void {
    [$member] = f6Member('Aisha Bello');

    $resolve = $this->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'uba', 'account_number' => '0987654321'])->assertOk();
    expect($resolve->json('data.name_match'))->toBe('mismatch')
        ->and($resolve->json('data.next_step'))->toContain('your own name');

    $this->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678901', 'account_name' => 'Someone Else'])
        ->assertStatus(422)->assertJsonPath('error.fields.reason', 'name_mismatch')
        ->assertJsonPath('error.fields.next_step', $resolve->json('data.next_step'));

    $ok = $this->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'gtbank', 'account_number' => '0123456789'])->assertOk();
    expect($ok->json('data.name_match'))->toBe('matched')->and($ok->json('data.next_step'))->toBeNull();
});
