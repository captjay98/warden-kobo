<?php

declare(strict_types=1);

use App\Models\Listing;
use App\Services\Lettings\LettingLookup;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Workspace\Workspace;

// Fix round 8 (server): the payout name check runs on the server against the signed-in member's profile, one payout account
// belongs to one member, a refused draft leaves no listing behind, an over-cap fee is refused when the listing is posted, the
// double-letting refusal names the blocking dates, and the letting says whether money is held and what the caller is.
// Uses the f5* and f6* helpers of Fix5ServerTest and Fix6ServerTest (run the Feature folder, as Fix7ServerTest does).

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
});

/** @return array<string, mixed> */
function f8Listing(array $over = []): array
{
    return $over + [
        'title' => '2-bed flat, Barnawa', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
        'street_address' => '12 Kachia Road', 'bedrooms' => 2, 'rent_minor' => 120_000_000,
        'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0,
    ];
}

/** Bank code 044 resolves to "Chinedu Eze" in the sandbox. */
function f8Bank(array $over = []): array
{
    return $over + ['bank' => '044', 'account_number' => '0123456789', 'nin' => '12345678901'];
}

// 1 · N7: the name is the member's profile name -------------------------------------------------------------------------

test('a member who sends another person\'s real account name for that person\'s account is refused; the matching member saves', function (): void {
    [$musa] = f5Member('Musa Bello');

    $this->postJson('/api/v1/verifications/bank', f8Bank(['account_name' => 'Chinedu Eze']))
        ->assertStatus(422)->assertJsonPath('error.fields.reason', 'name_mismatch')
        ->assertJsonPath('error.fields.next_step', 'This account is not in your own name. Use an account in your own name, or ask the account holder to sign up and use it themselves.');
    // Typing the member's own name does not help either: the name on the account is checked against the profile.
    $this->postJson('/api/v1/verifications/bank', f8Bank(['account_name' => 'Musa Bello']))->assertStatus(422)->assertJsonPath('error.fields.reason', 'name_mismatch');
    expect(DB::table('landlord_kyc_checks')->count())->toBe(0)->and(DB::table('wk_payout_accounts')->where('user_id', $musa->id)->exists())->toBeFalse();

    [$chinedu] = f5Member('Chinedu Eze');
    $this->postJson('/api/v1/verifications/bank', f8Bank(['account_name' => 'Someone Else Entirely']))->assertOk(); // a client name is ignored
    expect(DB::table('wk_payout_accounts')->where('user_id', $chinedu->id)->exists())->toBeTrue();
});

test('no code compares the account with a name the client sent, and the payout is saved from one place only', function (): void {
    $root = dirname(__DIR__, 2);
    $files = [
        $root.'/app/Http/Controllers/Api/VerificationController.php',
        $root.'/app/Http/Requests/Api/BankVerificationRequest.php',
        ...glob($root.'/app/Services/Verification/*.php'),
    ];
    foreach ($files as $file) {
        $code = (string) file_get_contents($file);
        expect(preg_match('/(request\(\s*[\'"]account_name|->(?:input|validated|post|query|get|only|safe)\(\s*[\'"]account_name)/', $code))
            ->toBe(0, basename($file).' reads account_name from the request');
    }
    expect((string) file_get_contents($root.'/app/Http/Requests/Api/BankVerificationRequest.php'))->not->toContain("'account_name' =>");

    // Every place in the app that saves a payout account (the demo seeder aside) runs the name check first.
    $savers = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/app', FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        if (str_ends_with((string) $file, '.php') && preg_match('/payouts->save\(|PayoutAccountStore::class\)->save\(/', (string) file_get_contents((string) $file)) === 1) {
            $savers[] = str_replace($root.'/', '', (string) $file);
        }
    }
    sort($savers);
    expect($savers)->toBe(['app/Deals/BreakItDemo.php', 'app/Http/Controllers/Api/VerificationController.php']);
});

// 2 · one account, one member -------------------------------------------------------------------------------------------

test('a payout account saved by one member cannot be saved by a second; the first can save it again', function (): void {
    [$first] = f5Member('Chinedu Eze');
    $this->postJson('/api/v1/verifications/bank', f8Bank())->assertOk();

    [$second] = f5Member('Chinedu Eze'); // same name on purpose: the name check passes, the account is still not theirs
    foreach ([f8Bank(), f8Bank(['bank' => 'access'])] as $body) { // the old key and the code are the same bank
        $this->postJson('/api/v1/verifications/bank', $body)
            ->assertStatus(422)->assertJsonPath('error.fields.reason', 'account_taken')
            ->assertJsonPath('error.fields.next_step', 'This account is already saved by another member. Use an account of your own, or ask the other member to remove it first.');
    }
    expect(DB::table('wk_payout_accounts')->where('user_id', $second->id)->exists())->toBeFalse();
    $this->postJson('/api/v1/verifications/bank', f8Bank(['account_number' => '0123456780']))->assertOk(); // another number is theirs to take

    Sanctum::actingAs($first->refresh());
    $this->postJson('/api/v1/verifications/bank', f8Bank())->assertOk();
    $this->postJson('/api/v1/verifications/bank', f8Bank(['bank' => '044']))->assertOk();
});

// 3 · a refused draft leaves no listing ---------------------------------------------------------------------------------

/** A landlord (name matches the bank) who linked a caretaker with NO bank account. Returns [landlord, caretaker]. */
function f8CaretakerWithoutBank(): array
{
    [$landlord] = f5Member('Aisha Bello');
    postBank(['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901'])->assertOk();
    [$caretaker, $phone] = f5Member('Care Taker '.random_int(1, 9999));
    Sanctum::actingAs($landlord);
    test()->postJson('/api/v1/agents/invite', ['phone' => $phone, 'kind' => 'caretaker'])->assertCreated();
    Sanctum::actingAs($caretaker);
    test()->postJson('/api/v1/agents/invites/'.test()->getJson('/api/v1/agents/invites')->assertOk()->json('data.0.id').'/accept', [])->assertOk();

    return [$landlord, $caretaker];
}

test('a draft the server refuses leaves no listing behind, and the missing-bank refusal says what to do', function (): void {
    [$landlord, $caretaker] = f8CaretakerWithoutBank();
    [, $tenantPhone] = f5Member('Tenant '.random_int(1, 9999));
    Sanctum::actingAs($caretaker);
    $before = Listing::query()->count();
    $dates = ['tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31'];

    $this->postJson('/api/v1/lettings', ['listing' => f8Listing(['landlord_phone' => $landlord->phone]), 'tenant_phone' => $tenantPhone] + $dates)
        ->assertStatus(403)->assertJsonPath('error.fields.reason', 'no_payout_account')
        ->assertJsonPath('error.message', 'A payout account must be saved first.')
        ->assertJsonPath('error.fields.next_step', 'Save a bank account in your own name first, or ask the landlord to name someone else.');
    // A fee for a caretaker is refused with the listing it came with.
    $this->postJson('/api/v1/lettings', ['listing' => f8Listing(['landlord_phone' => $landlord->phone, 'agency_fee_minor' => 12_000_000]), 'tenant_phone' => $tenantPhone] + $dates)
        ->assertStatus(422)->assertJsonPath('error.fields.violations.0.code', 'caretaker_fee');
    expect(Listing::query()->count())->toBe($before);

    // Once the caretaker has an account in their own name the same request is one listing plus one letting.
    $caretaker->forceFill(['name' => 'Folake Adeyemi'])->save();
    postBank(['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678902'])->assertOk();
    $this->postJson('/api/v1/lettings', ['listing' => f8Listing(['landlord_phone' => $landlord->phone]), 'tenant_phone' => $tenantPhone] + $dates)
        ->assertCreated()->assertJsonPath('data.agency_fee_minor', 0)->assertJsonPath('data.my_role', 'caretaker');
    expect(Listing::query()->count())->toBe($before + 1);

    // Neither a listing nor a listing id: a plain 422.
    $this->postJson('/api/v1/lettings', $dates + ['tenant_phone' => $tenantPhone])->assertStatus(422);
});

// 4 · over-cap fees are refused when the listing is posted ---------------------------------------------------------------

test('an over-cap fee is refused at POST /listings with the quote check\'s detail, in each rule pack, and nothing is published', function (): void {
    f5Member('Aisha Bello');
    $before = Listing::query()->count();

    $this->postJson('/api/v1/listings', f8Listing(['agency_fee_bps' => 1500]))
        ->assertStatus(422)->assertJsonPath('error.code', 'STATE_RULE_VIOLATION')->assertJsonPath('error.fields.reason', 'fees_over_cap')
        ->assertJsonPath('error.fields.violations.0.code', 'agency_over_cap')
        ->assertJsonStructure(['error' => ['fields' => ['violations' => [['code', 'message', 'detail']]]]]);
    $this->postJson('/api/v1/listings', f8Listing(['state' => 'LA', 'caution_minor' => 5_000_000]))
        ->assertStatus(422)->assertJsonPath('error.fields.violations.0.code', 'caution_deposit_refused');
    $this->postJson('/api/v1/listings', f8Listing(['state' => 'LA', 'legal_fee_minor' => 18_000_000]))
        ->assertStatus(422)->assertJsonPath('error.fields.violations.0.code', 'legal_over_cap');
    $this->postJson('/api/v1/listings', f8Listing(['state' => 'KN', 'agency_fee_minor' => 13_200_000])) // the default 10% pack, 11%
        ->assertStatus(422)->assertJsonPath('error.fields.violations.0.code', 'agency_over_cap');
    expect(Listing::query()->count())->toBe($before);

    // At the cap, each pack accepts.
    $this->postJson('/api/v1/listings', f8Listing(['agency_fee_bps' => 1000]))->assertCreated();
    $this->postJson('/api/v1/listings', f8Listing(['state' => 'LA', 'legal_fee_minor' => 12_000_000, 'agency_fee_minor' => 12_000_000]))->assertCreated();
    $this->postJson('/api/v1/listings', f8Listing(['state' => 'KN', 'agency_fee_minor' => 12_000_000]))->assertCreated();
    expect(Listing::query()->count())->toBe($before + 3);
});

// 5 · N6: the double-letting refusal names the dates --------------------------------------------------------------------

test('the double-letting refusal names the blocking dates and never the other party', function (): void {
    [$landlord] = f5Landlord();
    [$tenantA, $phoneA] = f5Member('Tenant Alpha');
    [, $phoneB] = f5Member('Tenant Bravo');
    $refA = f5Letting($landlord, $phoneA, 'Flat B', ['2027-01-01', '2027-12-31']);
    $refB = f5Letting($landlord, $phoneB, 'Flat B', ['2027-06-01', '2028-05-31'], false);
    f5PayAll($tenantA, $refA, 811)->assertOk()->assertJsonPath('data.credited', true);

    Sanctum::actingAs($landlord);
    $res = $this->postJson("/api/v1/lettings/{$refB}/landlord-lock", [])->assertStatus(422)->assertJsonPath('error.code', 'DOUBLE_LETTING');
    expect($res->json('error.message'))->toBe('This flat already has a paid letting from 1 Jan 2027 to 31 Dec 2027.')
        ->and(json_encode($res->json()))->not->toContain('Alpha')->not->toContain($refA);
});

// 6 · N5: holds_money ---------------------------------------------------------------------------------------------------

test('holds_money is true only while a Kobo hold exists', function (string $deal, string $transfer, bool $expected): void {
    expect(app(LettingLookup::class)->holdsMoney($deal === '' ? null : $deal, $transfer))->toBe($expected);
})->with([
    'no deal' => ['', 'none', false],
    'part paid, no deal' => ['', 'partial', false],
    'refund due' => ['', 'refund_due', true],
    'funded' => ['funded', 'complete', true],
    'dispatched' => ['dispatched', 'complete', true],
    'arrived' => ['arrived', 'complete', true],
    'disputed' => ['disputed_pending_resolution', 'complete', true],
    'released' => ['completed_released', 'complete', false],
    'auto released' => ['completed_auto_released', 'complete', false],
    'refunded' => ['refunded', 'complete', false],
    'cancelled' => ['cancelled', 'none', false],
]);

test('the letting payload says holds_money: false when drafted and locked, true once paid', function (): void {
    [$landlord, $tenant, , $ref] = f5Locked();
    Sanctum::actingAs($landlord);
    $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->assertJsonPath('data.holds_money', false);
    f5PayAll($tenant, $ref, 821)->assertOk();
    Sanctum::actingAs($landlord);
    $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->assertJsonPath('data.holds_money', true);
    $this->getJson('/api/v1/lettings')->assertOk()->assertJsonPath('data.lettings.0.holds_money', true);
});

// 7 · N3/N4/N9: my_role -------------------------------------------------------------------------------------------------

test('my_role tells tenant, landlord, agent and caretaker apart', function (): void {
    [$landlord, $tenant, $caretaker, $ref] = f5Locked();
    foreach ([[$tenant, 'tenant'], [$landlord, 'landlord'], [$caretaker, 'caretaker']] as [$who, $role]) {
        Sanctum::actingAs($who);
        $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->assertJsonPath('data.my_role', $role);
    }

    [$landlord2, $agent] = f6Landlord('agent');
    [, $phone] = f6Member('Tenant '.random_int(1, 9999));
    $ref2 = f6Draft($landlord2, $phone, 'Flat C', ['2027-01-01', '2027-12-31']);
    Sanctum::actingAs($agent);
    $this->getJson("/api/v1/lettings/{$ref2}")->assertOk()->assertJsonPath('data.my_role', 'agent');
    $this->getJson('/api/v1/lettings')->assertOk()->assertJsonPath('data.lettings.0.my_role', 'agent');
});
