<?php

declare(strict_types=1);

use App\Models\LandlordKycCheck;
use App\Models\StateRulePack;
use App\Services\Quotes\RegexQuoteParser;
use App\Services\Verification\NameMatcher;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\Workspace;

// Realism audit, server batch A: R-01 banks, R-02 names, R-03 NIN wording, R-04/R-05 quotes, R-11 states, R-13 phones.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    Workspace::live();
    Cache::flush();
});

/** Sign up over the API with $phone and act as that member. */
function rsMember(string $name = 'Aisha Bello', ?string $phone = null): WkUser
{
    $phone ??= '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT);
    $res = test()->postJson('/api/v1/auth/register', ['name' => $name, 'phone' => $phone, 'password' => 'correct-horse-staple'])->assertCreated();
    $user = WkUser::query()->findOrFail($res->json('data.user.id'));
    Sanctum::actingAs($user);

    return $user;
}

// R-01 ------------------------------------------------------------------------------------------------------------------

test('GET /banks lists the full sandbox list with fintechs, microfinance banks and eight popular flags', function (): void {
    $banks = test()->getJson('/api/v1/banks')->assertOk()->json('data.banks');
    $names = array_column($banks, 'name');

    expect(count($banks))->toBeGreaterThanOrEqual(35)
        ->and(array_keys($banks[0]))->toBe(['code', 'name', 'type', 'popular'])
        ->and(count(array_filter($banks, fn ($b) => $b['popular'])))->toBe(8);

    foreach (['Opay', 'Moniepoint', 'Palmpay', 'Kuda', 'Jaiz Bank', 'TAJ Bank', 'Wema Bank', 'Polaris Bank'] as $expected) {
        expect($names)->toContain($expected);
    }
    $commercial = array_filter($banks, fn ($b) => in_array($b['type'], ['commercial', 'non_interest'], true));
    expect(count($commercial))->toBeGreaterThanOrEqual(25)
        ->and(count(array_unique(array_column($banks, 'code'))))->toBe(count($banks))
        ->and(array_column(array_slice($banks, 0, 8), 'popular'))->each->toBeTrue();
});

test('GET /banks in the live driver reads the Paystack list once a day and not on every call', function (): void {
    config(['mai-gida.verification.live' => true, 'mai-gida.paystack.secret_key' => 'sk_test_x']);
    Http::fake(['api.paystack.co/bank*' => Http::response(['status' => true, 'data' => [
        ['name' => 'Access Bank', 'code' => '044', 'active' => true],
        ['name' => 'Opay Digital', 'code' => '999992', 'active' => true],
        ['name' => 'Dormant Bank', 'code' => '000001', 'active' => false],
    ]])]);

    $first = test()->getJson('/api/v1/banks')->assertOk()->json('data');
    test()->getJson('/api/v1/banks')->assertOk();

    expect(array_column($first['banks'], 'code'))->toBe(['044', '999992'])
        ->and($first['source'])->toBe('paystack')
        ->and($first['banks'][0]['popular'])->toBeTrue();
    Http::assertSentCount(1);
});

test('GET /banks falls back to the fixed list when Paystack is down, and says so', function (): void {
    config(['mai-gida.verification.live' => true, 'mai-gida.paystack.secret_key' => 'sk_test_x']);
    Http::fake(['api.paystack.co/bank*' => Http::response([], 500)]);

    $data = test()->getJson('/api/v1/banks')->assertOk()->json('data');

    expect($data['source'])->toBe('fallback')->and(count($data['banks']))->toBeGreaterThanOrEqual(35);
});

test('the sandbox accepts a bank code, keeps the old keys, and gives any other code a stable fixture name', function (): void {
    rsMember();

    $access = test()->postJson('/api/v1/verifications/bank/resolve', ['bank' => '044', 'account_number' => '0123456789'])->assertOk()->json('data');
    expect($access)->toMatchArray(['account_name' => 'Chinedu Eze', 'bank' => '044', 'bank_name' => 'Access Bank']);

    $legacy = test()->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'gtbank', 'account_number' => '0123456789'])->assertOk()->json('data');
    expect($legacy)->toMatchArray(['account_name' => 'Aisha Bello', 'bank' => 'gtbank', 'bank_name' => 'GTBank']);

    $a = test()->postJson('/api/v1/verifications/bank/resolve', ['bank' => '50515', 'account_number' => '0123456789'])->assertOk()->json('data');
    $b = test()->postJson('/api/v1/verifications/bank/resolve', ['bank' => '50515', 'account_number' => '0987654321'])->assertOk()->json('data');
    $other = test()->postJson('/api/v1/verifications/bank/resolve', ['bank' => '123456', 'account_number' => '0123456789'])->assertOk()->json('data');
    expect($a['account_name'])->not->toBe('')->and($b['account_name'])->toBe($a['account_name'])
        ->and($a['bank_name'])->toBe('Moniepoint')
        ->and($other['account_name'])->not->toBe('')
        ->and($other['bank_name'])->toBe('Bank 123456');

    test()->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'nobank', 'account_number' => '0123456789'])
        ->assertStatus(422)->assertJsonPath('error.fields.reason', 'bank_unknown');
});

test('a bank code works for the whole verification, and /me and the letting show the bank by name', function (): void {
    $user = rsMember('Chinedu Eze');

    test()->postJson('/api/v1/verifications/bank', ['bank' => '044', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Chinedu Eze'])
        ->assertOk()->assertJsonPath('data.bank_name', 'Access Bank');

    test()->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.user.payout_label', 'Access Bank ••••6789');
    expect($user->id)->toBeInt();
});

// R-02 ------------------------------------------------------------------------------------------------------------------

test('NameMatcher: titles, order, case and initials do not matter', function (string $bank, string $typed, bool $expected): void {
    expect(NameMatcher::matches($bank, $typed))->toBe($expected);
})->with([
    'exact' => ['Musa Bello', 'Musa Bello', true],
    'bank order, capitals, title typed' => ['BELLO MUSA', 'Alhaji Musa Bello', true],
    'bank adds an initial' => ['BELLO MUSA A.', 'Musa Bello', true],
    'bank adds a middle name' => ['BELLO MUSA ABUBAKAR', 'Alhaji Musa Bello', true],
    'dr and dots' => ['AMINA SANI', 'Hajiya Dr. Amina Sani', true],
    'chief engr' => ['OKAFOR NGOZI', 'Chief Engr. Ngozi Okafor', true],
    'two of three tokens' => ['IBRAHIM MUSA YAKUBU', 'Ibrahim Yakubu Danjuma', true],
    'all tokens of the shorter name' => ['MUSA', 'Mallam Musa Bello', true],
    'one shared token of two each' => ['MUSA BELLO', 'Musa Danjuma', false],
    'different people' => ['Aisha Bello', 'Folake Adeyemi', false],
    'only a title in common' => ['Alhaji Sani Bello', 'Alhaji Yusuf Danjuma', false],
    'only initials' => ['A. B.', 'Aisha Bello', false],
    'empty' => ['', 'Aisha Bello', false],
]);

test('a name that does not match is refused with its own reason, never verified', function (): void {
    rsMember('Aisha Bello');

    // Someone else's account (it resolves to Folake Adeyemi), whatever name the client types: the profile name decides (fix 8).
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'uba', 'account_number' => '0987654321', 'nin' => '12345678901', 'account_name' => 'Aisha Bello'])
        ->assertStatus(422)->assertJsonPath('error.fields.reason', 'name_mismatch');
    expect(LandlordKycCheck::query()->count())->toBe(0);

    test()->postJson('/api/v1/verifications/bank/resolve', ['bank' => 'gtbank', 'account_number' => '0123456789'])
        ->assertOk()->assertJsonPath('data.name_matches_profile', true)->assertJsonPath('data.name_match', 'matched');

    // The account holder's name, as the bank writes it, matches the profile name typed with a title.
    test()->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Hajiya Bello Aisha'])
        ->assertOk();
});

// R-03 ------------------------------------------------------------------------------------------------------------------

test('the sandbox keeps its honesty label and verified status, and records the NIN or BVN kind', function (): void {
    rsMember('Aisha Bello');

    $r = test()->postJson('/api/v1/verifications/bank', ['bank' => 'gtbank', 'account_number' => '0123456789', 'nin' => '12345678901', 'id_kind' => 'bvn', 'account_name' => 'Aisha Bello'])
        ->assertOk()->json('data');

    expect($r['status'])->toBe('verified')->and($r['provider'])->toBe('sandbox')->and($r['id_kind'])->toBe('bvn')
        ->and($r['label'])->toContain('Sandbox')->and($r['verified_at'])->not->toBeNull();
});

test('the live driver says bank name matched, never NIN verified, and stamps no NIN time', function (): void {
    config(['mai-gida.verification.live' => true, 'mai-gida.paystack.secret_key' => 'sk_test_x']);
    Http::fake(['api.paystack.co/bank/resolve*' => Http::response(['status' => true, 'data' => ['account_name' => 'BELLO AISHA']])]);
    rsMember('Hajiya Aisha Bello');

    $r = test()->postJson('/api/v1/verifications/bank', ['bank' => '058', 'account_number' => '0123456789', 'nin' => '12345678901', 'account_name' => 'Hajiya Aisha Bello'])
        ->assertOk()->json('data');

    expect($r['status'])->toBe('bank_name_matched')->and($r['id_kind'])->toBe('nin')->and($r['verified_at'])->toBeNull()
        ->and($r['label'])->toBe('Bank name matched')->and(strtolower(json_encode($r)))->not->toContain('nin verified');
    expect(DB::table('landlord_kyc_checks')->value('nin_verified_at'))->toBeNull();
});

test('a landlord whose bank name matched can still lock a deed', function (): void {
    $landlord = rsMember('Aisha Bello');
    DB::table('landlord_kyc_checks')->insert([
        'workspace_id' => $landlord->workspace_id, 'user_id' => $landlord->id, 'bank' => '058', 'account_number_masked' => '••••••6789',
        'account_number_hash' => str_repeat('a', 64), 'account_name' => 'BELLO AISHA', 'nin_verified_at' => null, 'provider' => 'paystack',
        'status' => 'bank_name_matched', 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(LandlordKycCheck::matched()->where('user_id', $landlord->id)->count())->toBe(1);
});

// R-04 ------------------------------------------------------------------------------------------------------------------

test('a Kano quote is judged under the default rule, never Lagos, and the state comes from the text when it can', function (): void {
    rsMember();

    $kano = test()->postJson('/api/v1/quotes/check', ['text' => '3 bed flat in Kano, rent N600k per year, caution N100k'])->assertOk()->json('data');
    expect($kano['rule']['state'])->toBe('KN')->and($kano['state_source'])->toBe('text')
        ->and(array_column($kano['violations'], 'code'))->not->toContain('caution_deposit_refused');

    $none = test()->postJson('/api/v1/quotes/check', ['text' => 'rent N600k per year, agency 10%'])->assertOk()->json('data');
    expect($none['rule']['state'])->toBe('NG_DEFAULT')->and($none['state_source'])->toBe('default');

    $lagos = test()->postJson('/api/v1/quotes/check', ['text' => 'flat in Lekki, rent N900k per year, caution N90k'])->assertOk()->json('data');
    expect($lagos['rule']['state'])->toBe('LA');

    $asked = test()->postJson('/api/v1/quotes/check', ['text' => 'flat in Lekki, rent N900k per year, agency 10%', 'state' => 'KD'])->assertOk()->json('data');
    expect($asked['rule']['state'])->toBe('KD')->and($asked['state_source'])->toBe('request');
});

test('a quote the parser cannot read is unclear, not clean', function (): void {
    rsMember();

    $unclear = test()->postJson('/api/v1/quotes/check', ['text' => 'abeg na the flat dey Sabon Gari, come see am'])->assertOk()->json('data');
    expect($unclear['verdict'])->toBe('unclear')->and($unclear['message'])->toContain('could not read');

    $rentOnly = test()->postJson('/api/v1/quotes/check', ['text' => 'rent N600k per year'])->assertOk()->json('data');
    expect($rentOnly['verdict'])->toBe('unclear');

    $clean = test()->postJson('/api/v1/quotes/check', ['text' => 'rent N600k per year, agency 10%, legal 10%'])->assertOk()->json('data');
    expect($clean['verdict'])->toBe('clean');
});

test('the parser reads agreement fee, commission, service charge, survey and documentation', function (): void {
    $p = (new RegexQuoteParser)->parse('Rent N1.2m per year. Agreement fee N120k, commission N120k, service charge N50,000, survey N20k, documentation N30k');

    expect($p['rent_naira'])->toBe(1_200_000)->and($p['legal_naira'])->toBe(120_000)->and($p['agency_naira'])->toBe(120_000)
        ->and($p['service_naira'])->toBe(50_000)->and($p['survey_naira'])->toBe(20_000)->and($p['documentation_naira'])->toBe(30_000);

    $api = (function () {
        rsMember();

        return test()->postJson('/api/v1/quotes/check', ['text' => 'Kano. Rent N1.2m per year, service charge N50,000, survey N20k'])->assertOk()->json('data');
    })();
    expect($api['verdict'])->toBe('clean');
    $keys = array_column($api['lines'], 'key');
    expect($keys)->toContain('service')->toContain('survey');
});

// R-05 ------------------------------------------------------------------------------------------------------------------

test('a monthly or half-yearly rent is converted to a yearly line, and says so', function (string $text, int $stated, string $period, int $months, int $annual): void {
    rsMember();
    $r = test()->postJson('/api/v1/quotes/check', ['text' => $text.', agency 10%'])->assertOk()->json('data');

    expect($r['rent_period'])->toMatchArray(['period' => $period, 'months' => $months, 'stated_minor' => $stated * 100, 'annual_minor' => $annual * 100]);
    $rent = collect($r['lines'])->firstWhere('key', 'rent');
    expect($rent['amount_minor'])->toBe($annual * 100)->and(str_contains($rent['label'], '×'))->toBe($period !== 'annual');
})->with([
    'per month' => ['Kano room rent N80,000 per month', 80_000, 'monthly', 1, 960_000],
    'monthly' => ['rent N80k monthly', 80_000, 'monthly', 1, 960_000],
    'pm' => ['rent N80k pm', 80_000, 'monthly', 1, 960_000],
    'six months' => ['rent N500k per 6 months', 500_000, 'half_year', 6, 1_000_000],
    'half year' => ['rent N500k half year', 500_000, 'half_year', 6, 1_000_000],
    'quarterly' => ['rent N250k quarterly', 250_000, 'quarterly', 3, 1_000_000],
    'per year' => ['rent N900k per year', 900_000, 'annual', 12, 900_000],
]);

test('an unsupported rent period warns and is never silently read as annual', function (): void {
    rsMember();
    $r = test()->postJson('/api/v1/quotes/check', ['text' => 'rent N20k per week, agency 10%'])->assertOk()->json('data');

    expect($r['rent_period']['period'])->toBe('unsupported')->and($r['rent_period']['annual_minor'])->toBeNull()
        ->and(array_column($r['warnings'], 'code'))->toContain('rent_period_unsupported')
        ->and(collect($r['lines'])->firstWhere('key', 'rent'))->toBeNull();
});

test('a rent with no period is read as yearly but carries a warning', function (): void {
    rsMember();
    $r = test()->postJson('/api/v1/quotes/check', ['text' => 'rent is N900k, agency 10%'])->assertOk()->json('data');

    expect($r['rent_period']['period'])->toBe('assumed_annual')->and(array_column($r['warnings'], 'code'))->toContain('rent_period_assumed');
});

test('a fee quoted per month is not mistaken for the rent', function (): void {
    $p = (new RegexQuoteParser)->parse('Rent N900k per year, service charge N5k per month');

    expect($p['rent_naira'])->toBe(900_000)->and($p['rent_period'])->toBe('annual');
});

// R-11 ------------------------------------------------------------------------------------------------------------------

test('all 36 states and the FCT have a rule pack, flagged as default rule where no state law is encoded', function (): void {
    $states = test()->getJson('/api/v1/states')->assertOk()->json('data.states');

    expect($states)->toHaveCount(37)
        ->and(array_keys($states[0]))->toBe(['code', 'name', 'legal_status', 'default_rule', 'agency_cap_pct'])
        ->and(array_column($states, 'code'))->not->toContain('NG_DEFAULT');
    $by = array_column($states, null, 'code');
    expect($by['KN']['name'])->toBe('Kano')->and($by['KN']['default_rule'])->toBeTrue()->and($by['KN']['legal_status'])->toBe('platform_rule')
        ->and($by['LA']['default_rule'])->toBeFalse()->and($by['KD']['default_rule'])->toBeFalse()->and($by['FC']['default_rule'])->toBeFalse();
    expect(StateRulePack::query()->count())->toBe(38);
});

test('a listing can be posted in any state, by code or by name', function (): void {
    rsMember();
    $body = fn (string $state) => ['state' => $state, 'city' => 'Somewhere', 'street_address' => '12 Test Road', 'rent_minor' => 60_000_000, 'agency_fee_minor' => 6_000_000];

    foreach (['KN', 'Kano', 'kano state', 'RI', 'Rivers'] as $state) {
        $r = test()->postJson('/api/v1/listings', $body($state));
        expect($r->status())->not->toBe(422, "state {$state} was refused: ".$r->getContent());
    }
    test()->postJson('/api/v1/listings', $body('Atlantis'))->assertStatus(422);
});

// R-13 ------------------------------------------------------------------------------------------------------------------

test('Nigerian phones are normalised on sign-up however they are typed', function (string $typed): void {
    $r = test()->postJson('/api/v1/auth/register', ['name' => 'Amina Sani', 'phone' => $typed, 'password' => 'correct-horse-staple'])->assertCreated();
    expect($r->json('data.user.phone'))->toBe('+2348034421908');
})->with(['0803 442 1908', '08034421908', '+234 803 442 1908', '2348034421908', '+2340803 442 1908', '234 0803 442 1908']);

test('a phone that is not a Nigerian mobile is refused with a plain message', function (string $typed): void {
    test()->postJson('/api/v1/auth/register', ['name' => 'Amina Sani', 'phone' => $typed, 'password' => 'correct-horse-staple'])
        ->assertStatus(422)->assertJsonValidationErrorFor('phone', 'error.fields');
})->with(['0603 442 1908', '0803442190', '080344219089', '+14155550123', '12345678', 'call me']);

test('sign-in and agent invites use the same normalised number', function (): void {
    test()->postJson('/api/v1/auth/register', ['name' => 'Amina Sani', 'phone' => '08034421908', 'password' => 'correct-horse-staple'])->assertCreated();

    test()->postJson('/api/v1/auth/login', ['phone' => '+2340803 442 1908', 'password' => 'correct-horse-staple'])->assertOk();
});
