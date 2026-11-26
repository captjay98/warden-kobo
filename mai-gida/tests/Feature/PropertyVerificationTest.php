<?php

declare(strict_types=1);

use App\Models\LandlordKycCheck;
use App\Models\PropertyVerification;
use App\Services\Ai\MetadataBillExtractor;
use App\Services\Lettings\DoubleLettingException;
use App\Services\Lettings\PropertyDoubleLettingGuard;
use App\Services\Verification\BankIdentityRefusedException;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\MeterVerificationRefusedException;
use App\Services\Verification\PropertyAddress;
use App\Services\Verification\PropertyVerificationService;
use App\Services\Verification\SandboxBankIdentity;
use App\Services\Verification\SandboxMeterVerifier;
use App\Services\Verification\VerificationRefusedException;
use App\Services\Verification\VtpassMeterVerifier;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Engine;

uses(RefreshDatabase::class);

const PV_NOW = '2026-11-26T09:00:00Z';

/** A lane-private workspace on the owner (non-live) clock. */
function pvWorkspace(): int
{
    return (int) DB::table('workspaces')->insertGetId([
        'name' => 'pv', 'kind' => 'owner', 'is_owner' => true,
        'clock_offset_seconds' => 0,
        'created_at' => '2026-01-01 00:00:00+00', 'updated_at' => '2026-01-01 00:00:00+00',
    ]);
}

function pvUser(int $workspace): int
{
    return (int) DB::table('users')->insertGetId([
        'name' => 'member-'.bin2hex(random_bytes(4)), 'email' => null, 'password' => 'x',
        'kind' => 'member', 'workspace_id' => $workspace,
        'created_at' => '2026-01-01 00:00:00+00', 'updated_at' => '2026-01-01 00:00:00+00',
    ]);
}

function pvClock(): FakeClock
{
    $clock = new FakeClock(CarbonImmutable::parse(PV_NOW));
    app()->instance(Engine::BASE_CLOCK, $clock);

    return $clock;
}

function pvService(): PropertyVerificationService
{
    return app(PropertyVerificationService::class);
}

/** A Kaduna Barnawa flat whose coordinates sit inside the locality bounding box. */
function pvAddress(): PropertyAddress
{
    return new PropertyAddress('KD', 'Barnawa', '12 Barnawa GRA', 'Flat 2');
}

const PV_LAT = 10.5169;
const PV_LNG = 7.4296;

/** Seed a first active hold (a funded deal + its letting) for a fingerprint. */
function pvSeedLetting(int $workspace, string $fingerprint, string $start, string $end, string $serial): int
{
    $landlord = pvUser($workspace);
    $tenant = pvUser($workspace);
    $draft = (int) DB::table('warden_drafts')->insertGetId([
        'workspace_id' => $workspace, 'token' => 't'.$serial, 'payload' => '{}', 'payload_hash' => str_repeat('a', 64),
        'proposer_ref' => 'p'.$serial, 'expires_at' => '2030-01-01 00:00:00+00', 'created_at' => '2026-01-01 00:00:00+00',
    ]);
    $deal = (int) DB::table('escrow_deals')->insertGetId([
        'workspace_id' => $workspace, 'draft_id' => $draft, 'state' => 'funded', 'version' => 0,
        'created_at' => '2026-01-01 00:00:00+00', 'updated_at' => '2026-01-01 00:00:00+00',
    ]);
    $listing = (int) DB::table('listings')->insertGetId([
        'workspace_id' => $workspace, 'owner_user_id' => $landlord, 'source' => 'direct',
        'verification_status' => 'verified', 'property_fingerprint' => $fingerprint,
        'state' => 'KD', 'city' => 'Kaduna', 'street_address' => '12 Barnawa GRA', 'title' => '2-bed',
        'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 0,
        'caution_minor' => 0, 'total_year_one_minor' => 132_000_000,
        'created_at' => '2026-01-01 00:00:00+00', 'updated_at' => '2026-01-01 00:00:00+00',
    ]);

    return (int) DB::table('lettings')->insertGetId([
        'ref' => 'MG-KD-'.$serial, 'workspace_id' => $workspace, 'deal_id' => $deal, 'listing_id' => $listing,
        'state' => 'KD', 'tenant_user_id' => $tenant, 'landlord_user_id' => $landlord,
        'property_fingerprint' => $fingerprint,
        'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 0,
        'caution_minor' => 0, 'platform_fee_minor' => 0, 'total_hold_minor' => 132_000_000,
        'tenancy_start_date' => $start, 'tenancy_end_date' => $end,
        'created_at' => '2026-01-01 00:00:00+00', 'updated_at' => '2026-01-01 00:00:00+00',
    ]);
}

/** @return array{0: Warden, 1: string} a Warden and a funded deal id, with no payout-account re-check needed. */
function pvFundedDeal(int $workspace, FakeClock $clock): array
{
    $warden = new Warden($workspace, $clock);
    $draft = $warden->draft([
        'total_minor' => 132_000_000,
        'item' => ['amount_minor' => 120_000_000],
        'carrier_fee_minor' => 12_000_000,
        'platform_fee_minor' => 0,
    ], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');

    return [$warden, $deal];
}

test('all 3 proof paths verify and emit deterministic property_fingerprint', function (): void {
    $workspace = pvWorkspace();
    $user = pvUser($workspace);
    pvClock();
    $service = pvService();

    // Option A — prepaid electricity meter, verified through MeterVerifierInterface.
    $meter = $service->verifyMeter($workspace, $user, 'kaduna-electric', '04 11 2233 4455');
    $meterAgain = $service->verifyMeter($workspace, $user, 'kaduna-electric', '041122334455');
    expect($meter)->toBeInstanceOf(PropertyVerification::class)
        ->and($meter->proof_type)->toBe('prepaid_meter')
        ->and($meter->status)->toBe('verified')
        ->and($meter->property_fingerprint)->toBe('041122334455')
        ->and($meterAgain->property_fingerprint)->toBe($meter->property_fingerprint)
        ->and($meter->verified_owner_name)->not->toBeEmpty();

    // Option B — a fresh estate service-charge bill, extracted via BillExtractorInterface.
    $bill = $service->verifyUtilityBill($workspace, $user, 'bills/estate-2026.png', pvAddress(), [
        'bill_date' => '2026-10-01', 'owner_name' => 'Aisha Bello', 'address' => '12 Barnawa GRA, Kaduna',
    ]);
    $billAgain = $service->verifyUtilityBill($workspace, $user, 'bills/estate-2026b.png', pvAddress(), [
        'bill_date' => '2026-10-05', 'owner_name' => 'Aisha Bello', 'address' => '12 Barnawa GRA, Kaduna',
    ]);
    expect($bill->proof_type)->toBe('utility_bill')
        ->and($bill->property_fingerprint)->toMatch('/^[0-9a-f]{64}$/')
        ->and($billAgain->property_fingerprint)->toBe($bill->property_fingerprint);

    // Option C — a live camera walkthrough; the same address hashes to the same fingerprint.
    $video = $service->verifyLiveVideo($workspace, $user, 'video/walkthrough.mp4', 'live_camera', PV_LAT, PV_LNG, pvAddress());
    $videoAgain = $service->verifyLiveVideo($workspace, $user, 'video/walkthrough2.mp4', 'live_camera', PV_LAT, PV_LNG, pvAddress());
    expect($video->proof_type)->toBe('live_video')
        ->and($video->capture_source)->toBe('live_camera')
        ->and($video->property_fingerprint)->toBe($bill->property_fingerprint)
        ->and($videoAgain->property_fingerprint)->toBe($video->property_fingerprint);

    // Options B and C fingerprint from the address; Option A keys on the meter — never the same value.
    expect($bill->property_fingerprint)->not->toBe($meter->property_fingerprint);
});

test('gallery upload refused for Option C', function (): void {
    $workspace = pvWorkspace();
    $user = pvUser($workspace);
    pvClock();
    $service = pvService();

    expect(fn () => $service->verifyLiveVideo($workspace, $user, 'gallery/picked.jpg', 'gallery_upload', PV_LAT, PV_LNG, pvAddress()))
        ->toThrow(function (VerificationRefusedException $e): void {
            expect($e->reason)->toBe('capture_not_live');
        });

    // A camera that claims to be live but points outside the stated locality is refused too.
    expect(fn () => $service->verifyLiveVideo($workspace, $user, 'video/elsewhere.mp4', 'live_camera', 9.0579, 7.4951, pvAddress()))
        ->toThrow(function (VerificationRefusedException $e): void {
            expect($e->reason)->toBe('gps_out_of_bounds');
        });

    expect(PropertyVerification::query()->where('workspace_id', $workspace)->count())->toBe(0);
});

test('stale >90d bill refused for Option B', function (): void {
    $workspace = pvWorkspace();
    $user = pvUser($workspace);
    pvClock();
    $service = pvService();

    // 2026-08-01 is 117 days before the workspace clock (2026-11-26): stale.
    expect(fn () => $service->verifyUtilityBill($workspace, $user, 'bills/old.png', pvAddress(), [
        'bill_date' => '2026-08-01', 'owner_name' => 'Aisha Bello', 'address' => '12 Barnawa GRA, Kaduna',
    ]))->toThrow(function (VerificationRefusedException $e): void {
        expect($e->reason)->toBe('bill_stale');
    });

    // Exactly 90 days back is still inside the window and verifies.
    $fresh = $service->verifyUtilityBill($workspace, $user, 'bills/fresh.png', pvAddress(), [
        'bill_date' => '2026-08-28', 'owner_name' => 'Aisha Bello', 'address' => '12 Barnawa GRA, Kaduna',
    ]);
    expect($fresh->status)->toBe('verified');

    expect(PropertyVerification::query()->where('proof_type', 'utility_bill')->count())->toBe(1);
});

test('second active hold on same fingerprint refused across all 3 paths', function (): void {
    $workspace = pvWorkspace();
    pvClock();
    $service = pvService();
    $guard = app(PropertyDoubleLettingGuard::class);

    $fingerprints = [
        'prepaid_meter' => $service->verifyMeter($workspace, pvUser($workspace), 'kaduna-electric', '041122334455')->property_fingerprint,
        'utility_bill' => $service->verifyUtilityBill($workspace, pvUser($workspace), 'bills/x.png', pvAddress(), [
            'bill_date' => '2026-10-01', 'owner_name' => 'Aisha Bello', 'address' => '12 Barnawa GRA, Kaduna',
        ])->property_fingerprint,
        'live_video' => $service->verifyLiveVideo($workspace, pvUser($workspace), 'video/x.mp4', 'live_camera', PV_LAT, PV_LNG, pvAddress())->property_fingerprint,
    ];

    $serial = 0;
    foreach ($fingerprints as $path => $fingerprint) {
        $serial++;
        pvSeedLetting($workspace, $fingerprint, '2027-01-01', '2027-12-31', "10{$serial}");

        // An overlapping second hold is refused for every proof path.
        expect(fn () => $guard->assertAvailable($workspace, $fingerprint, '2027-06-01', '2028-05-31'))
            ->toThrow(DoubleLettingException::class);

        // A non-overlapping tenancy on the same flat is allowed.
        $guard->assertAvailable($workspace, $fingerprint, '2028-01-01', '2028-12-31');
    }
});

test('PropertyDoubleLettingCondition blocks a second active deal at Warden execute with zero ledger rows', function (): void {
    $workspace = pvWorkspace();
    $clock = pvClock();

    // First active hold: a real funded deal plus its letting.
    [, $dealA] = pvFundedDeal($workspace, $clock);
    pvSeedLetting($workspace, 'fingerprint-shared', '2027-01-01', '2027-12-31', '2001');
    DB::table('lettings')->where('ref', 'MG-KD-2001')->update(['deal_id' => $dealA->id, 'property_fingerprint' => 'fingerprint-shared']);

    // Second deal on the same fingerprint with overlapping dates.
    [$wardenB, $dealB] = pvFundedDeal($workspace, $clock);
    pvSeedLetting($workspace, 'fingerprint-shared', '2027-06-01', '2028-05-31', '2002');
    DB::table('lettings')->where('ref', 'MG-KD-2002')->update(['deal_id' => $dealB->id]);

    $before = DB::table('kobo_entries')->count();
    $plan = new MoneyPlan(captures: [['role' => 'seller', 'ref' => 'party:landlord', 'amount_minor' => 132_000_000]]);

    try {
        $wardenB->execute($dealB, $plan, 'release:double');
        $this->fail('expected the double-letting condition to refuse');
    } catch (WardenTamperException $e) {
        expect($e->check)->toBe('property_double_letting');
    }

    expect(DB::table('kobo_entries')->count())->toBe($before);
});

test('bank identity matches a NUBAN account name to the NIN holder and refuses a mismatch', function (): void {
    $identity = app(SandboxBankIdentity::class);

    $match = $identity->verify('gtbank', '0123456789', '12345678901', 'Aisha Bello');
    expect($match->matched)->toBeTrue()
        ->and($match->accountName)->toBe('Aisha Bello')
        ->and($match->accountNumberMasked)->toBe('••••••6789')
        ->and($match->accountNumberHash)->toMatch('/^[0-9a-f]{64}$/');

    expect(fn () => $identity->verify('gtbank', '0123456789', '12345678901', 'Someone Else'))
        ->toThrow(BankIdentityRefusedException::class);

    expect(fn () => $identity->verify('unknown-bank', '0123456789', '12345678901', 'Aisha Bello'))
        ->toThrow(BankIdentityRefusedException::class);
});

test('bank identity records masked NUBAN + NIN evidence without writing the package payout table', function (): void {
    $workspace = pvWorkspace();
    $landlord = pvUser($workspace);
    pvClock();

    $check = app(BankIdentityService::class)->verifyAndRecord(
        $workspace, $landlord, 'gtbank', '0123456789', '12345678901', 'Aisha Bello',
    );

    expect($check)->toBeInstanceOf(LandlordKycCheck::class)
        ->and($check->bank)->toBe('gtbank')
        ->and($check->account_number_masked)->toBe('••••••6789')
        ->and($check->account_number_hash)->toBe(hash('sha256', '0123456789'))
        ->and($check->nin_verified_at)->not->toBeNull()
        ->and($check->status)->toBe('verified');

    expect(DB::table('wk_payout_accounts')->count())->toBe(0);
});

test('the sandbox meter verifier is deterministic and refuses an unknown DisCo', function (): void {
    $verifier = app(SandboxMeterVerifier::class);

    $first = $verifier->verify('kaduna-electric', '041122334455');
    $second = $verifier->verify('kaduna-electric', '04 11 2233 4455');
    expect($first->customerName)->toBe($second->customerName)
        ->and($first->meterNumber)->toBe('041122334455')
        ->and($first->disco)->toBe('KAEDCO');

    expect(fn () => $verifier->verify('nasa-electric', '041122334455'))
        ->toThrow(MeterVerificationRefusedException::class);
});

test('the live VTpass meter adapter never runs without credentials', function (): void {
    config(['mai-gida.vtpass.merchant_key' => null]);

    expect(fn () => (new VtpassMeterVerifier)->verify('kaduna-electric', '041122334455'))
        ->toThrow(MeterVerificationRefusedException::class);
});

test('the metadata bill extractor reads owner, address and date from upload metadata', function (): void {
    $bill = (new MetadataBillExtractor)->extract('bills/x.png', [
        'owner_name' => 'Aisha Bello', 'address' => '12 Barnawa GRA, Kaduna', 'bill_date' => '2026-10-01',
    ]);

    expect($bill->ownerName)->toBe('Aisha Bello')
        ->and($bill->address)->toBe('12 Barnawa GRA, Kaduna')
        ->and($bill->billDate->toDateString())->toBe('2026-10-01');
});
