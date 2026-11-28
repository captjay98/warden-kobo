<?php

declare(strict_types=1);

use App\Models\Listing;
use App\Services\Lettings\LettingRefusedException;
use App\Services\Lettings\LettingService;
use App\Services\Listings\ListingService;
use App\Services\Payments\PaystackVirtualAccount;
use App\Services\Payments\SandboxVirtualAccount;
use App\Services\Payments\VirtualAccountService;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyVerificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Workspace;

// M1.4: the letting flow through PartyGate/DraftGateway with the commit-time guards
// (MG-R5) and the dedicated NIP virtual-account checkout (MG-R6).

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    $this->workspace = Workspace::live();
    config(['mai-gida.payments.webhook_secret' => 'whsec_test_maigida']);

    $this->landlord = lhMember('Landlord');
    $this->tenant = lhMember('Tenant');
    $this->agent = lhMember('Agent');

    // The landlord and the agent keep payout accounts (package Accounts service) —
    // locking the NUBAN (the KYC identity check) is what the letting flow adds.
    app(PayoutAccountStore::class)->save($this->landlord, 'gtbank', '0123456789');
    app(PayoutAccountStore::class)->save($this->agent, 'uba', '0987654321');
    lhLinkCarrier($this->landlord, $this->agent);

    $this->listing = lhListing($this->landlord, $this->agent, 'KD', 120_000_000, 12_000_000, 12_000_000, 5_000_000);

    $this->lettings = app(LettingService::class);
});

/** A verified member of the live workspace with a phone. */
function lhMember(string $name): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower($name).'-'.uniqid().'@maigida.test', 'password' => 'x',
        'kind' => 'member', 'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

/** The landlord's standing carrier relationship with the agent (R23.9), via the package invites flow. */
function lhLinkCarrier(WkUser $landlord, WkUser $agent): void
{
    if (app(CarrierLinks::class)->isLinked((int) $landlord->id, (int) $agent->id)) {
        return;
    }
    $inviteId = app(CarrierLinks::class)->invite($landlord, PhoneNumber::parse((string) $agent->phone));
    app(Invites::class)->acceptCarrier($agent, $inviteId);
}

/** @throws void */
function lhListing(WkUser $owner, WkUser $agent, string $state, int $rentMinor, int $agencyMinor, int $legalMinor, int $cautionMinor): Listing
{
    // Posted with no fees (the service refuses an over-cap listing, fix 8), then given the fees: this stands for a listing that
    // was posted before that rule, which the draft must still refuse.
    $listing = app(ListingService::class)->create($owner, [
        'title' => '2-bed flat, Barnawa GRA', 'state' => $state, 'city' => $state === 'LA' ? 'Lagos' : 'Kaduna',
        'neighborhood' => 'Barnawa GRA', 'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B',
        'bedrooms' => 2, 'rent_minor' => $rentMinor, 'agency_fee_minor' => 0,
        'legal_fee_minor' => 0, 'caution_minor' => 0,
        'agent_user_id' => (int) $agent->id,
    ]);
    $listing->forceFill([
        'agency_fee_minor' => $agencyMinor, 'legal_fee_minor' => $legalMinor, 'caution_minor' => $cautionMinor,
        'total_year_one_minor' => $rentMinor + $agencyMinor + $legalMinor + $cautionMinor,
    ])->save();

    return $listing;
}

/** The landlord has locked NUBAN+NIN (KYC) and a Property Proof, and signed the deed. */
function lhLockLandlord(): void
{
    $t = test();
    app(BankIdentityService::class)->verifyAndRecord(
        (int) $t->workspace->id, (int) $t->landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello',
    );
    app(PropertyVerificationService::class)->verifyMeter(
        (int) $t->workspace->id, (int) $t->landlord->id, 'kaduna-electric', '041122334455',
    );
    $t->lettings->approveDeed($t->landlord, $t->letting);
}

/** A letting drafted from the beforeEach listing, with the tenant and tenancy window. */
function lhDraft(): void
{
    $t = test();
    $t->letting = $t->lettings->draft($t->landlord, $t->listing, [
        'tenant_id' => (int) $t->tenant->id,
        'agent_id' => (int) $t->agent->id,
        'tenancy_start_date' => '2027-01-01',
        'tenancy_end_date' => '2027-12-31',
    ]);
}

function lhLedgerCount(): int
{
    return DB::table('kobo_entries')->count() + DB::table('kobo_postings')->count();
}

test('landlord must lock NUBAN+NIN and Property Proof before funding', function (): void {
    lhDraft();

    // No KYC, no proof, no signed deed: funding is refused and nothing is created.
    expect(fn () => $this->lettings->fund($this->tenant, $this->letting))
        ->toThrow(LettingRefusedException::class);
    expect($this->letting->refresh()->deal_id)->toBeNull()
        ->and($this->listing->refresh()->status->value)->toBe('available')
        ->and(DB::table('escrow_deals')->count())->toBe(0)
        ->and(DB::table('kobo_holds')->count())->toBe(0);

    // NUBAN+NIN locked (KYC evidence) alone is not enough.
    app(BankIdentityService::class)->verifyAndRecord(
        (int) $this->workspace->id, (int) $this->landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello',
    );
    expect(fn () => $this->lettings->fund($this->tenant, $this->letting))
        ->toThrow(LettingRefusedException::class);

    // A locked payout account without a Property Proof is still refused.
    app(PropertyVerificationService::class)->verifyMeter(
        (int) $this->workspace->id, (int) $this->landlord->id, 'kaduna-electric', '041122334455',
    );
    expect(fn () => $this->lettings->fund($this->tenant, $this->letting))
        ->toThrow(LettingRefusedException::class);

    // The landlord signs the canonical deed hash — then the tenant may fund.
    $this->lettings->approveDeed($this->landlord, $this->letting);
    $deal = $this->lettings->fund($this->tenant, $this->letting);

    expect($deal->state)->toBe(DealState::Funded)
        ->and($this->letting->refresh()->deal_id)->toBe($deal->id)
        ->and($this->listing->refresh()->status->value)->toBe('held')
        ->and(DB::table('landlord_approvals')->where('letting_id', $this->letting->id)->count())->toBe(1);
});

test('post-approval NUBAN or rent tamper throws WardenTamperException with 0 ledger rows', function (): void {
    lhDraft();
    lhLockLandlord();
    $deal = $this->lettings->fund($this->tenant, $this->letting);
    $warden = new Warden($this->workspace->id, Clocks::forWorkspace($this->workspace->id), resolver: app(PayoutAccountResolver::class));

    // NUBAN tamper: after signing, the landlord locks a DIFFERENT payout account (new KYC row).
    app(BankIdentityService::class)->verifyAndRecord(
        (int) $this->workspace->id, (int) $this->landlord->id, 'gtbank', '0222222222', '12345678901', 'Aisha Bello',
    );
    $before = lhLedgerCount();
    $plan = PayoutPlanner::project($deal, 'release');

    try {
        $warden->execute($deal, $plan, 'release:tamper-nuban');
        $this->fail('expected the landlord-approval condition to refuse a NUBAN tamper');
    } catch (WardenTamperException $e) {
        expect($e->check)->toBe('landlord_approval');
    }
    expect(lhLedgerCount())->toBe($before);

    // Rent tamper: the approved payload's rent is edited after the fact.
    $draftRow = DB::table('warden_drafts')->where('id', $deal->draftId)->first();
    $payload = json_decode((string) $draftRow->payload, true, 512, JSON_THROW_ON_ERROR);
    $payload['item']['amount_minor'] = 1; // ₦0.01 — a forged rent
    DB::table('warden_drafts')->where('id', $deal->draftId)->update([
        'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
    ]);

    try {
        $warden->execute($deal, $plan, 'release:tamper-rent');
        $this->fail('expected the payload re-hash to refuse a rent tamper');
    } catch (WardenTamperException $e) {
        expect($e->check)->toBe('payload');
    }

    expect(lhLedgerCount())->toBe($before)
        ->and(DB::table('kobo_holds')->where('deal_id', $deal->id)->count())->toBe(1);
});

test('duplicate NIP webhook credits hold once', function (): void {
    lhDraft();
    lhLockLandlord();

    // The tenant receives the dedicated NIP virtual account for this letting.
    $va = app(VirtualAccountService::class)->issueFor($this->letting);
    expect($va->bank_name)->toBe('Wema Bank')
        ->and(strlen($va->account_number))->toBe(10)
        ->and((int) $va->expected_minor)->toBe(149_000_000)
        ->and($va->status)->toBe('pending');

    // The sandbox simulator fires the charge.success webhook, signed like Paystack signs it.
    $payload = app(SandboxVirtualAccount::class)->simulateChargeSuccess($va);
    $signature = hash_hmac('sha512', (string) json_encode($payload, JSON_THROW_ON_ERROR), (string) config('mai-gida.payments.webhook_secret'));

    $this->postJson('/api/v1/webhooks/paystack', $payload, ['x-paystack-signature' => $signature])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('data.credited', true);

    expect($va->refresh()->status)->toBe('funded')
        ->and($va->provider_event_id)->not->toBeNull()
        ->and($this->letting->refresh()->deal_id)->not->toBeNull()
        ->and($this->listing->refresh()->status->value)->toBe('held');

    $holds = DB::table('kobo_holds')->where('deal_id', $this->letting->deal_id)->count();
    $entries = lhLedgerCount();

    // The same delivery again is idempotent: the hold is credited at most once (MG-R6.2).
    $this->postJson('/api/v1/webhooks/paystack', $payload, ['x-paystack-signature' => $signature])
        ->assertOk()
        ->assertJsonPath('data.credited', false);

    expect(DB::table('kobo_holds')->where('deal_id', $this->letting->deal_id)->count())->toBe($holds)
        ->and(lhLedgerCount())->toBe($entries)
        ->and($holds)->toBe(1);

    // An unsigned webhook never moves money.
    $this->postJson('/api/v1/webhooks/paystack', ['event' => 'charge.success', 'data' => ['id' => 99, 'reference' => 'nope', 'amount' => 149_000_000]])
        ->assertStatus(403);
});

test('over-cap Lagos draft refused', function (): void {
    // Lagos law caps agency at 10% and legal at 10%, and refuses inspection fees (MG-R2).
    $listing = lhListing($this->landlord, $this->agent, 'LA', 900_000_000, 135_000_000, 90_000_000, 0);

    expect(fn () => $this->lettings->draft($this->landlord, $listing, [
        'tenant_id' => (int) $this->tenant->id,
        'agent_id' => (int) $this->agent->id,
        'tenancy_start_date' => '2027-01-01',
        'tenancy_end_date' => '2027-12-31',
    ]))->toThrow(function (LettingRefusedException $e): void {
        expect($e->reason)->toBe('fees_over_cap')
            ->and($e->violations)->not->toBeEmpty();
    });

    expect(DB::table('lettings')->count())->toBe(0)
        ->and(DB::table('warden_drafts')->count())->toBe(0);

    // The same Lagos flat at the caps drafts cleanly.
    $legal = lhListing($this->landlord, $this->agent, 'LA', 900_000_000, 90_000_000, 90_000_000, 0);
    $ok = $this->lettings->draft($this->landlord, $legal, [
        'tenant_id' => (int) $this->tenant->id,
        'agent_id' => (int) $this->agent->id,
        'tenancy_start_date' => '2027-01-01',
        'tenancy_end_date' => '2027-12-31',
    ]);
    expect($ok->state)->toBe('LA')
        ->and((int) $ok->rule_pack_version)->toBe(1)
        ->and(DB::table('lettings')->count())->toBe(1);
});

test('the sandbox DVA is deterministic and the live Paystack adapter refuses without credentials', function (): void {
    lhDraft();
    lhLockLandlord();

    $first = app(SandboxVirtualAccount::class)->issue((int) $this->workspace->id, (int) $this->letting->id, 149_000_000);
    $second = app(SandboxVirtualAccount::class)->issue((int) $this->workspace->id, (int) $this->letting->id, 149_000_000);
    expect($first->accountNumber)->toBe($second->accountNumber)
        ->and($first->providerRef)->toContain('dva-');

    expect(fn () => (new PaystackVirtualAccount)->issue((int) $this->workspace->id, (int) $this->letting->id, 149_000_000))
        ->toThrow(RuntimeException::class);
});

test('the letting draft runs through DraftGateway and the deal only through PartyGate', function (): void {
    lhDraft();

    // The draft exists as a canonical warden draft, created through the gateway.
    $row = DB::table('warden_drafts')->where('id', $this->letting->draft_id)->first();
    $payload = json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR);
    expect($payload['version'])->toBe(2)
        ->and($payload['total_minor'])->toBe(149_000_000)
        ->and($payload['item']['amount_minor'])->toBe(137_000_000)
        ->and($payload['carrier_fee_minor'])->toBe(12_000_000)
        ->and(Canonical::hash($payload))->toBe((string) $row->payload_hash);

    // The tenant's roles come from the party rows, and approval goes through the gate.
    $gate = app(PartyGate::class);
    $draft = $this->lettings->openDraft($this->letting);
    expect($gate->roles($this->tenant, $draft))->toEqualCanonicalizing(['approver', 'buyer'])
        ->and($gate->roles($this->agent, $draft))->toBe(['carrier']);

    lhLockLandlord();
    $deal = $this->lettings->fund($this->tenant, $this->letting);
    expect($gate->roles($this->tenant, $deal))->toEqualCanonicalizing(['approver', 'buyer']);
});
