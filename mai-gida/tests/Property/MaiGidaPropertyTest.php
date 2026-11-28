<?php

declare(strict_types=1);

use App\Models\Letting;
use App\Models\Listing;
use App\Models\StateRulePack;
use App\Services\Disputes\DisputeService;
use App\Services\Handover\HandoverService;
use App\Services\Lettings\DoubleLettingException;
use App\Services\Lettings\LettingRefusedException;
use App\Services\Lettings\LettingService;
use App\Services\Listings\ListingService;
use App\Services\Payments\SandboxVirtualAccount;
use App\Services\Payments\VirtualAccountService;
use App\Services\Quotes\QuoteCheckService;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyVerificationService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\Gen;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\AllocationMismatchException;
use WardenKobo\Escrow\CodeLockedException;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\InvalidCodeException;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Parties\Grants;
use WardenKobo\Queries\LedgerVerifier;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Workspace;

// MGP1 to MGP9 of the MaiGida design (section 12). MGP10 (the Heist invariant) is in tests/Feature/HeistTest.php.
// Seeded generator: a failure prints the seed; replay with WK_SEED=<seed>.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    $this->gen = Gen::fromEnv();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);
    $this->workspace = Workspace::live();
    $this->landlord = mgpMember('Landlord');
    $this->tenant = mgpMember('Tenant');
    $this->agent = mgpMember('Agent');
    $this->resolver = mgpMember('Resolver');
    app(PayoutAccountStore::class)->save($this->landlord, 'gtbank', '0123456789');
    app(PayoutAccountStore::class)->save($this->agent, 'uba', '0987654321');
    $inviteId = app(CarrierLinks::class)->invite($this->landlord, PhoneNumber::parse((string) $this->agent->phone));
    app(Invites::class)->acceptCarrier($this->agent, $inviteId);
    app(Grants::class)->grant($this->resolver, 'resolver');
});

function mgpMember(string $name): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower($name).'-'.uniqid().'@maigida.test', 'password' => 'x', 'kind' => 'member',
        'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

/** A KD or LA listing with whole-naira rent and fees given in kobo. */
function mgpListing(string $state, int $rent, int $agency, int $legal = 0, int $caution = 0): Listing
{
    $t = test();

    // Posted with no fees (the service refuses an over-cap listing, fix 8), then given the fees: a listing posted before that rule.
    $listing = app(ListingService::class)->create($t->landlord, [
        'title' => '2-bed flat', 'state' => $state, 'city' => $state === 'LA' ? 'Lagos' : 'Kaduna', 'neighborhood' => 'GRA',
        'street_address' => (string) $t->gen->int(1, 99).' Kachia Road', 'unit_label' => 'Flat '.$t->gen->int(1, 99), 'bedrooms' => 2,
        'rent_minor' => $rent, 'agency_fee_minor' => 0, 'legal_fee_minor' => 0, 'caution_minor' => 0,
        'agent_user_id' => (int) $t->agent->id,
    ]);
    $listing->forceFill(['agency_fee_minor' => $agency, 'legal_fee_minor' => $legal, 'caution_minor' => $caution, 'total_year_one_minor' => $rent + $agency + $legal + $caution])->save();

    return $listing;
}

function mgpDraft(Listing $listing, string $start = '2027-01-01', string $end = '2027-12-31'): Letting
{
    $t = test();

    return app(LettingService::class)->draft($t->landlord, $listing, [
        'tenant_id' => (int) $t->tenant->id, 'agent_id' => (int) $t->agent->id, 'tenancy_start_date' => $start, 'tenancy_end_date' => $end,
    ]);
}

/** Lock the landlord (NUBAN + NIN, a meter proof) and sign the deed. */
function mgpLock(Letting $letting, ?string $meter = null): void
{
    $t = test();
    app(BankIdentityService::class)->verifyAndRecord((int) $t->workspace->id, (int) $t->landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello');
    app(PropertyVerificationService::class)->verifyMeter((int) $t->workspace->id, (int) $t->landlord->id, 'kaduna-electric', $meter ?? $t->gen->digits(12));
    app(LettingService::class)->approveDeed($t->landlord, $letting);
}

function mgpFunded(Listing $listing, ?string $meter = null): Letting
{
    $t = test();
    $letting = mgpDraft($listing);
    mgpLock($letting, $meter);
    app(LettingService::class)->fund($t->tenant, $letting);

    return $letting->refresh();
}

function mgpArrived(Letting $letting): void
{
    $t = test();
    app(HandoverService::class)->flatReady($t->landlord, $letting);
    app(HandoverService::class)->keysReady($t->agent, $letting);
}

function mgpLedger(): int
{
    return DB::table('kobo_entries')->count() + DB::table('kobo_postings')->count();
}

/** Every kobo ever credited to the landlord, the agent or the platform (the three payout legs of a letting). */
function mgpPaidToLegs(): int
{
    $t = test();

    return (int) DB::table('kobo_entries')
        ->join('kobo_accounts', 'kobo_accounts.id', '=', 'kobo_entries.account_id')
        ->whereIn('kobo_accounts.ref', ['user:'.$t->landlord->id, 'user:'.$t->agent->id, 'platform'])
        ->where('kobo_entries.direction', 'credit')
        ->sum('kobo_entries.amount_minor');
}

it('MGP1 zero-carrier reject refunds the whole hold and pays no one', function (): void {
    for ($i = 0; $i < 5; $i++) {
        $rent = $this->gen->int(500_000, 9_000_000) * 100;
        $agency = intdiv($rent * $this->gen->int(100, 1000), 10_000); // 1% to 10%, inside the Kaduna cap
        $msg = "seed {$this->gen->seed} i {$i} rent {$rent} agency {$agency}";

        $letting = mgpFunded(mgpListing('KD', $rent, $agency));
        mgpArrived($letting);
        $codes = app(HandoverService::class)->revealCodes($this->tenant, $letting);
        $paidBefore = mgpPaidToLegs();
        app(HandoverService::class)->submitReject($this->agent, $letting, $codes['reject'], "mgp1-{$i}");

        $hold = DB::table('kobo_holds')->where('deal_id', $letting->deal_id)->first();
        expect(DB::table('escrow_deals')->where('id', $letting->deal_id)->value('state'))->toBe('completed_rejected_refunded', $msg)
            ->and((int) $hold->placed_minor)->toBe($rent + $agency, $msg)
            ->and((int) $hold->remaining_minor)->toBe(0, $msg)
            ->and(mgpPaidToLegs())->toBe($paidBefore, $msg)
            ->and(LedgerVerifier::verify((int) $letting->workspace_id, (int) $letting->deal_id)['ok'])->toBeTrue($msg);
    }
});

it('MGP2 a Lagos quote or deed over the cap is refused with no ledger rows; Kaduna and Abuja are never law', function (): void {
    foreach (StateRulePack::query()->whereIn('state', ['KD', 'FC'])->get() as $pack) {
        expect($pack->legal_status->value)->toBe('platform_rule', "pack {$pack->state}");
    }

    for ($i = 0; $i < 5; $i++) {
        $rent = $this->gen->int(500_000, 9_000_000) * 100;
        $msg = "seed {$this->gen->seed} i {$i} rent {$rent}";
        $overAgency = intdiv($rent * $this->gen->int(1001, 3000), 10_000) + 1;
        $before = mgpLedger();

        $listing = mgpListing('LA', $rent, $overAgency);
        expect(fn () => mgpDraft($listing))->toThrow(LettingRefusedException::class);

        $naira = number_format(intdiv($rent, 100));
        $audit = app(QuoteCheckService::class)->checkApi($this->landlord, "Rent na N{$naira} per year in Lagos. Agency fee na 15%. Inspection fee na N20,000.", 'LA');
        expect($audit['verdict'])->toBe('flagged', $msg)->and($audit['blocked_fees_minor'])->toBeGreaterThan(0, $msg);
        expect(mgpLedger())->toBe($before, $msg);
    }
});

it('MGP3 a second hold on the same property and overlapping dates is refused with no ledger rows', function (): void {
    for ($i = 0; $i < 3; $i++) {
        $meter = $this->gen->digits(12);
        $rent = $this->gen->int(500_000, 9_000_000) * 100;
        $msg = "seed {$this->gen->seed} i {$i} meter {$meter}";
        mgpFunded(mgpListing('KD', $rent, 0), $meter);

        $second = mgpListing('KD', $rent, 0);
        $letting = mgpDraft($second, sprintf('2027-%02d-01', $this->gen->int(2, 11)), '2028-03-31');
        $before = mgpLedger();

        try {
            mgpLock($letting, $meter); // the landlord's lock already refuses an overlapping tenancy
            app(LettingService::class)->fund($this->tenant, $letting);
            $this->fail("the second hold was accepted. {$msg}");
        } catch (WardenTamperException|DoubleLettingException $e) {
            expect($e)->toBeInstanceOf(Throwable::class);
        }
        expect(mgpLedger())->toBe($before, $msg)->and($second->refresh()->status->value)->toBe('available', $msg);
    }
});

it('MGP4 any change to the landlord account or the deed rent after approval refuses the payout with no ledger rows', function (): void {
    for ($i = 0; $i < 3; $i++) {
        $letting = mgpFunded(mgpListing('KD', $this->gen->int(500_000, 9_000_000) * 100, 0));
        $deal = Deal::find((int) $letting->workspace_id, (int) $letting->deal_id);
        $warden = new Warden((int) $letting->workspace_id, Clocks::forWorkspace((int) $letting->workspace_id), resolver: app(PayoutAccountResolver::class));
        $plan = PayoutPlanner::project($deal, 'release');
        $msg = "seed {$this->gen->seed} i {$i}";
        $before = mgpLedger();

        app(BankIdentityService::class)->verifyAndRecord((int) $this->workspace->id, (int) $this->landlord->id, 'gtbank', $this->gen->digits(10), '12345678901', 'Aisha Bello');
        expect(fn () => $warden->execute($deal, $plan, "mgp4:{$i}"))->toThrow(WardenTamperException::class);
        expect(mgpLedger())->toBe($before, $msg);
    }
});

it('MGP5 funding unlists the flat and a Row 18 reject lists it again', function (): void {
    for ($i = 0; $i < 3; $i++) {
        $listing = mgpListing('KD', $this->gen->int(500_000, 9_000_000) * 100, 0);
        expect($listing->status->value)->toBe('available');

        $letting = mgpFunded($listing);
        expect($listing->refresh()->status->value)->toBe('held', "seed {$this->gen->seed} i {$i}");

        mgpArrived($letting);
        $codes = app(HandoverService::class)->revealCodes($this->tenant, $letting);
        app(HandoverService::class)->submitReject($this->agent, $letting, $codes['reject'], "mgp5-{$i}");
        expect($listing->refresh()->status->value)->toBe('available', "seed {$this->gen->seed} i {$i}");
    }
});

it('MGP6 replaying the NIP webhook N times credits the hold exactly once', function (): void {
    for ($i = 0; $i < 3; $i++) {
        $letting = mgpDraft(mgpListing('KD', $this->gen->int(500_000, 9_000_000) * 100, 0));
        mgpLock($letting);
        $va = app(VirtualAccountService::class)->issueFor($letting);
        $payload = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va);
        $signature = hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), (string) config('mai-gida.payments.webhook_secret'));
        $times = $this->gen->int(2, 10);

        for ($n = 0; $n < $times; $n++) {
            $this->postJson('/api/v1/webhooks/paystack', $payload, ['x-paystack-signature' => $signature])->assertOk();
        }

        expect(DB::table('kobo_holds')->where('deal_id', $letting->refresh()->deal_id)->count())->toBe(1, "seed {$this->gen->seed} i {$i} times {$times}")
            ->and(DB::table('kobo_holds')->where('deal_id', $letting->deal_id)->value('placed_minor'))->not->toBeNull();
    }
});

it('MGP7 codes are never stored or shown in the clear, and the sixth guess is locked even when correct', function (): void {
    $letting = mgpFunded(mgpListing('KD', 120_000_000, 12_000_000));
    mgpArrived($letting);
    $codes = app(HandoverService::class)->revealCodes($this->tenant, $letting);
    $msg = "seed {$this->gen->seed}";

    $stored = [];
    foreach (DB::table('escrow_codes')->get() as $row) {
        $stored[] = (string) $row->code_hash.(string) $row->salt;
    }
    foreach (DB::table('escrow_events')->get(['result', 'meta']) as $row) {
        $stored[] = (string) $row->result.(string) $row->meta;
    }
    foreach (DB::table('sms_messages')->get(['body']) as $row) {
        $stored[] = (string) $row->body;
    }
    foreach (['release', 'reject'] as $kind) {
        expect(implode('|', $stored))->not->toContain('"'.$codes[$kind].'"', $msg);
    }

    $wrong = $codes['release'] === '0000' || $codes['reject'] === '0000' ? '1111' : '0000';
    if (in_array($wrong, [$codes['release'], $codes['reject']], true)) {
        $wrong = '2222';
    }
    for ($i = 1; $i <= 5; $i++) {
        try {
            app(HandoverService::class)->submitRelease($this->agent, $letting, $wrong, "mgp7-{$i}");
        } catch (InvalidCodeException|CodeLockedException) {
        }
    }
    expect(fn () => app(HandoverService::class)->submitRelease($this->agent, $letting, $codes['release'], 'mgp7-correct'))->toThrow(CodeLockedException::class);
    expect(DB::table('escrow_deals')->where('id', $letting->deal_id)->value('state'))->toBe('arrived', $msg);
});

it('MGP8 no MCP tool can approve or pay, and any extra money-destination field is refused by name', function (): void {
    $test = $this;
    $client = new McpHttpClient('/mcp/mai-gida', ConnectionTokens::issue($this->landlord, 'Kiro', 'mcp:mai-gida')['plain'], function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $response = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => [], 'body' => (string) $response->getContent()];
    });
    $listing = mgpListing('KD', 120_000_000, 12_000_000);

    $names = array_column($client->listTools()['json']['result']['tools'], 'name');
    foreach ($names as $name) {
        expect($name)->not->toMatch('/approve|execute|pay|release|reject|dispute|resolve|code|account/', "tool {$name}");
    }

    foreach (['payout_account', 'account_number', 'bank', 'supplier_id', 'beneficiary'] as $field) {
        $before = [DB::table('warden_drafts')->count(), mgpLedger()];
        $reply = $client->callTool('draft_letting', [
            'listing_id' => $listing->id, 'jurisdiction' => 'KD', 'rent_naira' => '1200000', 'agency_fee_naira' => '120000', 'legal_fee_naira' => '0',
            $field => '0123456789',
        ]);
        expect(json_encode($reply['json']))->toContain("Unknown field '{$field}'")
            ->and([DB::table('warden_drafts')->count(), mgpLedger()])->toBe($before);
    }
});

it('MGP9 a resolver split off by one kobo is refused; an exact split clears the hold to zero', function (): void {
    for ($i = 0; $i < 3; $i++) {
        $rent = $this->gen->int(500_000, 9_000_000) * 100;
        $letting = mgpFunded(mgpListing('KD', $rent, 0));
        mgpArrived($letting);
        app(DisputeService::class)->open($this->tenant, $letting, [['type' => 'photo', 'key' => 'evidence/a.jpg']]);
        $remaining = (int) DB::table('kobo_holds')->where('deal_id', $letting->deal_id)->value('remaining_minor');
        $msg = "seed {$this->gen->seed} i {$i} remaining {$remaining}";
        $before = mgpLedger();

        foreach ([1, -1] as $off) {
            expect(fn () => app(DisputeService::class)->resolve($this->resolver, $letting, ['buyer' => $remaining + $off, 'seller' => 0, 'carrier' => 0, 'platform' => 0]))
                ->toThrow(AllocationMismatchException::class);
        }
        expect(mgpLedger())->toBe($before, $msg);

        $buyer = $this->gen->int(0, $remaining);
        app(DisputeService::class)->resolve($this->resolver, $letting, ['buyer' => $buyer, 'seller' => $remaining - $buyer, 'carrier' => 0, 'platform' => 0]);
        expect((int) DB::table('kobo_holds')->where('deal_id', $letting->deal_id)->value('remaining_minor'))->toBe(0, $msg)
            ->and(LedgerVerifier::verify((int) $letting->workspace_id, (int) $letting->deal_id)['ok'])->toBeTrue($msg);
    }
});
