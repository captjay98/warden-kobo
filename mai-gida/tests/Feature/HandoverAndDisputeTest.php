<?php

declare(strict_types=1);

use App\Models\Listing;
use App\Models\RenewalReminder;
use App\Models\StateRulePack;
use App\Services\Ai\DeedExplainerInterface;
use App\Services\Ai\DisputeSummarizerInterface;
use App\Services\Disputes\DisputeService;
use App\Services\Handover\HandoverService;
use App\Services\Handover\ReceiptService;
use App\Services\Lettings\LettingService;
use App\Services\Listings\ListingService;
use App\Services\Renewal\RenewalService;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyVerificationService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\AllocationMismatchException;
use WardenKobo\Escrow\CodeIssuer;
use WardenKobo\Escrow\CodesNotOpenException;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Parties\Grants;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Workspace;

// M1.5: key handover with single-use codes, the Row 18 reject, the human dispute resolver,
// the stamped PDF receipt and the Year-2 direct renewal (MG-R7), with the invisible AI helpers
// behind deterministic drivers (MG-R9).

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
    $this->workspace = Workspace::live();

    $this->landlord = hdMember('Landlord');
    $this->tenant = hdMember('Tenant');
    $this->agent = hdMember('Agent');
    $this->resolver = hdMember('Resolver');

    app(PayoutAccountStore::class)->save($this->landlord, 'gtbank', '0123456789');
    app(PayoutAccountStore::class)->save($this->agent, 'uba', '0987654321');
    hdLinkCarrier($this->landlord, $this->agent);
    app(Grants::class)->grant($this->resolver, 'resolver');

    $this->listing = hdListing($this->landlord, $this->agent, 'KD', 120_000_000, 12_000_000, 12_000_000, 5_000_000);
});

/** A verified member of the live workspace with a phone. */
function hdMember(string $name): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower($name).'-'.uniqid().'@maigida.test', 'password' => 'x',
        'kind' => 'member', 'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

/** The landlord's standing carrier relationship with the agent (R23.9), through the package invites flow. */
function hdLinkCarrier(WkUser $landlord, WkUser $agent): void
{
    if (app(CarrierLinks::class)->isLinked((int) $landlord->id, (int) $agent->id)) {
        return;
    }
    $inviteId = app(CarrierLinks::class)->invite($landlord, PhoneNumber::parse((string) $agent->phone));
    app(Invites::class)->acceptCarrier($agent, $inviteId);
}

function hdListing(WkUser $owner, WkUser $agent, string $state, int $rentMinor, int $agencyMinor, int $legalMinor, int $cautionMinor): Listing
{
    return app(ListingService::class)->create($owner, [
        'title' => '2-bed flat, Barnawa GRA', 'state' => $state, 'city' => $state === 'LA' ? 'Lagos' : 'Kaduna',
        'neighborhood' => 'Barnawa GRA', 'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B',
        'bedrooms' => 2, 'rent_minor' => $rentMinor, 'agency_fee_minor' => $agencyMinor,
        'legal_fee_minor' => $legalMinor, 'caution_minor' => $cautionMinor,
        'agent_user_id' => (int) $agent->id,
    ]);
}

/** Landlord locks NUBAN+NIN (KYC evidence) and a Property Proof, and signs the canonical deed. */
function hdLockLandlord(): void
{
    $t = test();
    app(BankIdentityService::class)->verifyAndRecord(
        (int) $t->workspace->id, (int) $t->landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello',
    );
    app(PropertyVerificationService::class)->verifyMeter(
        (int) $t->workspace->id, (int) $t->landlord->id, 'kaduna-electric', '041122334455',
    );
    app(LettingService::class)->approveDeed($t->landlord, $t->letting);
}

/** A drafted letting from the beforeEach listing. */
function hdDraft(): void
{
    $t = test();
    $t->letting = app(LettingService::class)->draft($t->landlord, $t->listing, [
        'tenant_id' => (int) $t->tenant->id,
        'agent_id' => (int) $t->agent->id,
        'tenancy_start_date' => '2027-01-01',
        'tenancy_end_date' => '2027-12-31',
    ]);
}

/** The funded letting: drafted, landlord-locked, funded through PartyGate. */
function hdFunded(): void
{
    hdDraft();
    hdLockLandlord();
    app(LettingService::class)->fund(test()->tenant, test()->letting);
}

/** The letting walked to `arrived`: flat ready (`dispatch`) then keys confirmed on site (`arrive`). */
function hdArrived(): void
{
    $t = test();
    hdFunded();

    $handover = app(HandoverService::class);
    $handover->flatReady($t->landlord, $t->letting);
    $handover->keysReady($t->agent, $t->letting);
}

function hdHandover(): HandoverService
{
    return app(HandoverService::class);
}

function hdSnapshot(): array
{
    $t = test();

    return (new Kobo((int) $t->letting->workspace_id, Clocks::forWorkspace((int) $t->letting->workspace_id)))
        ->snapshot((int) $t->letting->deal_id);
}

/** Every kobo credited to one ledger account (kind + ref), 0 when the account never existed. */
function hdCredit(string $kind, string $ref): int
{
    $accountId = DB::table('kobo_accounts')->where('kind', $kind)->where('ref', $ref)->value('id');
    if ($accountId === null) {
        return 0;
    }

    return (int) DB::table('kobo_entries')->where('account_id', $accountId)->where('direction', 'credit')->sum('amount_minor');
}

function hdLedgerCount(): int
{
    return DB::table('kobo_entries')->count() + DB::table('kobo_postings')->count();
}

/** Every kobo credited to a party or platform account that is NOT the tenant's payer reference (MGP1). */
function hdPaidToPayoutLegs(): int
{
    $t = test();

    return (int) DB::table('kobo_entries')
        ->join('kobo_accounts', 'kobo_accounts.id', '=', 'kobo_entries.account_id')
        ->where(fn ($query) => $query->where('kobo_accounts.kind', 'party')->orWhere('kobo_accounts.kind', 'platform_fee'))
        ->where('kobo_entries.direction', 'credit')
        ->where('kobo_accounts.ref', '!=', Warden::payerReference((int) $t->letting->workspace_id, (int) $t->letting->draft_id))
        ->sum('kobo_entries.amount_minor');
}

/** Everything the app stores in the clear about a deal's codes (R7.4, MGP7). */
function hdStoredCodeText(): string
{
    $parts = [];
    foreach (DB::table('escrow_codes')->get() as $row) {
        $parts[] = (string) $row->code_hash;
        $parts[] = (string) $row->salt;
    }
    foreach (DB::table('escrow_events')->get(['result', 'meta']) as $row) {
        $parts[] = (string) $row->result;
        $parts[] = (string) $row->meta;
    }
    foreach (DB::table('sms_messages')->get(['body']) as $row) {
        $parts[] = (string) $row->body;
    }

    return implode('|', $parts);
}

/**
 * Does the stored text hold this code as a whole token? A 4-digit code can sit inside a 64-character hex hash or salt by
 * chance (now and then), which is not a leak, so a code only counts when no hex character touches it on either side.
 */
function hdHoldsCode(string $text, string $code): bool
{
    return preg_match('/(?<![0-9a-f])'.preg_quote($code, '/').'(?![0-9a-f])/i', $text) === 1;
}

function hdDealState(): string
{
    $t = test();

    return (string) DB::table('escrow_deals')->where('id', $t->letting->deal_id)->value('state');
}

test('release code splits rent to landlord and capped fee to agent', function (): void {
    hdArrived();

    $codes = hdHandover()->revealCodes($this->tenant, $this->letting);
    expect($codes['release'])->toMatch('/^\d{4}$/')
        ->and($codes['reject'])->toMatch('/^\d{4}$/')
        ->and($codes['release'])->not->toBe($codes['reject']);

    // Codes are stored hashed, never in the clear (R7.1, R7.4).
    $stored = DB::table('escrow_codes')->where('deal_id', $this->letting->deal_id)->where('kind', 'release')->first();
    expect((string) $stored->code_hash)->not->toBe($codes['release'])
        ->and(CodeIssuer::hash((string) $stored->salt, $codes['release']))->toBe((string) $stored->code_hash)
        ->and(hdHoldsCode(hdStoredCodeText(), $codes['release']))->toBeFalse();

    // The agent (carrier) enters the tenant's Release Code.
    $result = hdHandover()->submitRelease($this->agent, $this->letting, $codes['release'], 'hd-release-1');

    expect($result['event'])->toBe('release')
        ->and($result['to'])->toBe('completed_released')
        ->and(hdDealState())->toBe('completed_released');

    // The landlord takes the whole landlord-bound item (rent + legal + caution); the agent takes
    // exactly the capped agency fee (MG-R7.2) and nothing else.
    expect(hdCredit('party', 'user:'.$this->landlord->id))->toBe(137_000_000)
        ->and(hdCredit('party', 'user:'.$this->agent->id))->toBe(12_000_000)
        ->and(hdCredit('party', 'user:'.$this->agent->id))->toBe((int) $this->letting->agency_fee_minor)
        ->and(hdSnapshot()['remaining'])->toBe(0)
        ->and(hdSnapshot()['frozen'])->toBe(0);

    // The agency fee is the KD 10% cap: 12% would be refused (MG-R2), so ₦120,000 of ₦1,200,000.
    $pack = StateRulePack::query()->findOrFail('KD');
    expect((int) $pack->agency_cap_bps)->toBe(1_000)
        ->and(Money::kobo((int) $this->letting->agency_fee_minor)->mul(10_000)->minor())
        ->toBe(Money::kobo((int) $this->letting->rent_minor)->mul((int) $pack->agency_cap_bps)->minor());

    // Single-use: the code is consumed, and it cannot be entered a second time.
    expect(DB::table('escrow_codes')->where('id', $stored->id)->value('consumed_at'))->not->toBeNull();
    expect(fn () => hdHandover()->submitRelease($this->agent, $this->letting, $codes['release'], 'hd-release-2'))
        ->toThrow(CodesNotOpenException::class);
});

test('reject code triggers Row 18 refunding 100% to tenant and 0 to agent', function (): void {
    hdArrived();

    $codes = hdHandover()->revealCodes($this->tenant, $this->letting);
    $total = (int) $this->letting->total_hold_minor;

    $result = hdHandover()->submitReject($this->agent, $this->letting, $codes['reject'], 'hd-reject-1');

    expect($result['event'])->toBe('reject_no_return')
        ->and($result['to'])->toBe('completed_rejected_refunded')
        ->and(hdDealState())->toBe('completed_rejected_refunded');

    // 100% of rent + agency fee goes back to the tenant — the payer of the charge (MG-R7.3, Row 18).
    $payer = Warden::payerReference((int) $this->letting->workspace_id, (int) $this->letting->draft_id);
    expect(hdCredit('party', $payer))->toBe($total)
        ->and(hdSnapshot()['remaining'])->toBe(0)
        ->and(hdSnapshot()['frozen'])->toBe(0);

    // ₦0 to the agent, ₦0 to the landlord and ₦0 to every other payout leg (MGP1).
    expect(hdCredit('party', 'user:'.$this->agent->id))->toBe(0)
        ->and(hdCredit('party', 'user:'.$this->landlord->id))->toBe(0)
        ->and(hdPaidToPayoutLegs())->toBe(0);

    // The flat goes back on the Explore feed (MGP5) and no receipt exists for a rejected handover.
    expect($this->listing->refresh()->status->value)->toBe('available')
        ->and($this->letting->refresh()->receipt_pdf_key)->toBeNull()
        ->and(RenewalReminder::query()->count())->toBe(0);

    // Codes never appear in any stored row (R7.4).
    expect(hdHoldsCode(hdStoredCodeText(), $codes['reject']))->toBeFalse()
        ->and(hdHoldsCode(hdStoredCodeText(), $codes['release']))->toBeFalse();
});

test('dispute freezes hold and resolver exact-sum split clears hold to 0', function (): void {
    hdArrived();

    $disputes = app(DisputeService::class);
    $result = $disputes->open($this->tenant, $this->letting, [
        ['type' => 'photo', 'key' => 'evidence/flat-1.jpg'],
        ['type' => 'video', 'key' => 'evidence/flat-2.mp4'],
    ]);

    expect($result['event'])->toBe('dispute')
        ->and($result['to'])->toBe('disputed_pending_resolution')
        ->and(hdDealState())->toBe('disputed_pending_resolution');

    // The clocks stop and the item is frozen: no kobo can leave while a person decides (MG-R7.4).
    $frozen = hdSnapshot();
    expect($frozen['frozen'])->toBe(137_000_000)
        ->and($frozen['available'])->toBe(0)
        ->and($frozen['remaining'])->toBe(137_000_000)
        ->and(DB::table('escrow_deals')->where('id', $this->letting->deal_id)->value('deadline_at'))->toBeNull();

    // The resolver gets a neutral 3-bullet timeline, with no fault finding and no codes.
    $summary = app(DisputeSummarizerInterface::class)->summarize($this->letting);
    expect($summary)->toHaveCount(3)
        ->and(implode(' ', $summary))->not->toContain('kobo')
        ->and(implode(' ', $summary))->toContain('dispute');

    // A split that is off by one kobo writes nothing (MGP9).
    $before = hdLedgerCount();
    expect(fn () => $disputes->resolve($this->resolver, $this->letting, [
        'buyer' => 137_000_001, 'seller' => 0, 'carrier' => 0, 'platform' => 0,
    ]))->toThrow(AllocationMismatchException::class);

    expect(hdLedgerCount())->toBe($before)
        ->and(hdDealState())->toBe('disputed_pending_resolution')
        ->and(hdSnapshot()['remaining'])->toBe(137_000_000);

    // The exact split clears the hold to 0 and lands where the resolver said: the tenant's 120,000,000
    // goes back through the payer reference of the charge, the landlord takes the rest.
    $resolved = $disputes->resolve($this->resolver, $this->letting, [
        'buyer' => 120_000_000, 'seller' => 17_000_000, 'carrier' => 0, 'platform' => 0,
    ]);
    $payer = Warden::payerReference((int) $this->letting->workspace_id, (int) $this->letting->draft_id);

    expect($resolved['event'])->toBe('resolve')
        ->and($resolved['to'])->toBe('resolved')
        ->and(hdSnapshot()['remaining'])->toBe(0)
        ->and(hdSnapshot()['frozen'])->toBe(0)
        ->and(hdCredit('party', $payer))->toBe(120_000_000)
        ->and(hdCredit('party', 'user:'.$this->landlord->id))->toBe(17_000_000)
        ->and(hdCredit('party', 'user:'.$this->agent->id))->toBe(12_000_000);
});

test('stamped PDF receipt downloads and schedules Year-2 reminder with 0 agent fee', function (): void {
    hdArrived();

    $codes = hdHandover()->revealCodes($this->tenant, $this->letting);
    hdHandover()->submitRelease($this->agent, $this->letting, $codes['release'], 'hd-receipt-1');

    $letting = $this->letting->refresh();
    expect($letting->receipt_pdf_key)->not->toBeNull();

    // The tenant downloads the stamped receipt over the API (design §8).
    Sanctum::actingAs($this->tenant);
    $response = $this->get('/api/v1/lettings/'.$letting->ref.'/receipt.pdf');

    $response->assertOk()->assertHeader('content-type', 'application/pdf');
    $pdf = (string) $response->getContent();
    $deed = (string) DB::table('warden_drafts')->where('id', $letting->draft_id)->value('payload_hash');

    expect($pdf)->toStartWith('%PDF')
        ->and($pdf)->toContain('MAIGIDA TENANCY RECEIPT')
        ->and($pdf)->toContain('Barnawa GRA')
        ->and($pdf)->toContain('12 Kachia Road')
        ->and($pdf)->toContain($deed)
        ->and($pdf)->toContain((string) $letting->ref)
        ->and($pdf)->toContain('NGN 1,200,000')       // rent in Naira, never kobo
        ->and($pdf)->toContain('NGN 1,490,000')       // the honest all-in total
        ->and($pdf)->toContain("\x95\x95\x95\x956789") // the masked NUBAN, 6 bullets then the last four
        ->and($pdf)->not->toContain('0123456789')      // never the full account number
        ->and($pdf)->not->toContain($codes['release']);

    // A stranger cannot download someone else's receipt, and is told "not found", not "forbidden" (no 403 that confirms the ref exists).
    Sanctum::actingAs(hdMember('Stranger'));
    $this->get('/api/v1/lettings/'.$letting->ref.'/receipt.pdf')->assertNotFound();

    // The Year-2 reminder is direct: 30 days before expiry, rent only, ₦0 agent fee (MG-R7.5).
    $reminder = RenewalReminder::query()->where('letting_id', $letting->id)->firstOrFail();
    $terms = app(RenewalService::class)->terms($letting);

    expect($reminder->status)->toBe('scheduled')
        ->and($reminder->renewal_rent_minor)->toBe(120_000_000)
        ->and($reminder->remind_on_date->toDateString())->toBe('2027-12-01')
        ->and((int) $reminder->tenant_user_id)->toBe((int) $this->tenant->id)
        ->and($terms['agency_fee_minor'])->toBe(0)
        ->and($terms['renewal_rent_minor'])->toBe(120_000_000)
        ->and($terms['agency_fee_display'])->toBe(NairaFormatter::format(Money::zero()));

    // Issuing twice never duplicates the receipt or the reminder.
    app(ReceiptService::class)->issueFor($letting);
    expect(RenewalReminder::query()->where('letting_id', $letting->id)->count())->toBe(1)
        ->and($letting->refresh()->receipt_pdf_key)->not->toBeNull();
});

test('deed explainer returns three highlights in English, Hausa and Pidgin', function (): void {
    hdDraft();
    $explainer = app(DeedExplainerInterface::class);

    $en = $explainer->highlights($this->letting, 'en');
    $ha = $explainer->highlights($this->letting, 'ha');
    $pcm = $explainer->highlights($this->letting, 'pcm');

    foreach ([$en, $ha, $pcm] as $bullets) {
        expect($bullets)->toHaveCount(3)
            ->and(implode(' ', $bullets))->not->toContain('kobo');
    }

    expect($en)->not->toBe($ha)
        ->and($ha)->not->toBe($pcm)
        ->and($explainer->highlights($this->letting, 'de'))->toBe($en);
});

/** Open a dispute over the API as the tenant, with reasons and one evidence key. */
function hdDisputeOverApi(array $reasons = ['keys_do_not_open']): void
{
    $t = test();
    hdArrived();
    Sanctum::actingAs($t->tenant);
    $t->postJson("/api/v1/lettings/{$t->letting->ref}/disputes", [
        'reasons' => $reasons, 'evidence' => [['type' => 'photo', 'key' => mediaKeyFor($t->tenant)]],
    ])->assertOk();
}

test('a member granted resolver reads the disputed letting and resolves it over the API', function (): void {
    hdDisputeOverApi(['another_tenant_inside', 'keys_do_not_open']);
    $ref = $this->letting->ref;

    Sanctum::actingAs($this->resolver);
    $show = $this->getJson("/api/v1/lettings/{$ref}")->assertOk()
        ->assertJsonPath('data.deal_state', 'disputed_pending_resolution')
        ->assertJsonPath('data.dispute.reasons', ['another_tenant_inside', 'keys_do_not_open'])
        ->assertJsonPath('data.dispute.evidence.0.type', 'photo');
    // What the resolver must allocate is what the hold has left, which is not the letting's total (the agent's fee is not in it).
    expect($show->json('data.dispute.remaining_minor'))->toBe(hdSnapshot()['remaining'])->not->toBe((int) $this->letting->total_hold_minor);
    expect($show->json('data.dispute.summary'))->toHaveCount(3);
    expect(collect($this->getJson('/api/v1/lettings')->json('data.lettings'))->pluck('ref'))->toContain($ref);

    $this->postJson("/api/v1/lettings/{$ref}/resolve", ['buyer' => 120_000_000, 'seller' => 17_000_000, 'carrier' => 0, 'platform' => 0])->assertOk();

    expect(hdDealState())->toBe('resolved');
});

test('a party cannot resolve and gets no resolver summary', function (): void {
    hdDisputeOverApi();
    $ref = $this->letting->ref;
    $before = hdLedgerCount();

    foreach ([$this->tenant, $this->landlord, $this->agent] as $party) {
        Sanctum::actingAs($party);
        $this->getJson("/api/v1/lettings/{$ref}")->assertOk()->assertJsonMissingPath('data.dispute.summary');
        $this->postJson("/api/v1/lettings/{$ref}/resolve", ['buyer' => 137_000_000, 'seller' => 0, 'carrier' => 0, 'platform' => 0])->assertForbidden();
    }

    expect(hdDealState())->toBe('disputed_pending_resolution')->and(hdLedgerCount())->toBe($before);
});

test('a member with no grant gets 404 on a disputed letting, and a granted resolver gets 404 on one that is not disputed', function (): void {
    hdDisputeOverApi();
    $ref = $this->letting->ref;

    Sanctum::actingAs(hdMember('Stranger'));
    $this->getJson("/api/v1/lettings/{$ref}")->assertNotFound();
    $this->postJson("/api/v1/lettings/{$ref}/resolve", ['buyer' => 137_000_000, 'seller' => 0, 'carrier' => 0, 'platform' => 0])->assertNotFound();

    DB::table('escrow_deals')->where('id', $this->letting->deal_id)->update(['state' => 'arrived']);
    Sanctum::actingAs($this->resolver);
    $this->getJson("/api/v1/lettings/{$ref}")->assertNotFound();
});

test('a dispute reason must be one of the three the screen offers', function (): void {
    hdArrived();
    Sanctum::actingAs($this->tenant);
    $this->postJson("/api/v1/lettings/{$this->letting->ref}/disputes", ['reasons' => ['i_just_dislike_it']])->assertStatus(422);
    expect(hdDealState())->toBe('arrived');
});

/** The tenant's reminder for a released letting, with the workspace clock frozen at `$at`. */
function hdReleasedWithClock(string $at): RenewalReminder
{
    $t = test();
    hdArrived();
    $codes = hdHandover()->revealCodes($t->tenant, $t->letting);
    hdHandover()->submitRelease($t->agent, $t->letting, $codes['release'], 'hd-renew-1');
    app()->instance(\WardenKobo\Workspace\Engine::BASE_CLOCK, new \WardenKobo\Clock\FakeClock(\Carbon\CarbonImmutable::parse($at)));

    return RenewalReminder::query()->where('letting_id', $t->letting->id)->firstOrFail();
}

/** @return list<object> the tenant's renewal notices, whatever their delivery state */
function hdRenewalNotices(): array
{
    return DB::table('sms_messages')->where('to_user_id', test()->tenant->id)->where('kind', 'renewal')->get()->all();
}

test('Year-2 renewal reminder: nothing before the remind date, one notice on it, never twice', function (): void {
    $reminder = hdReleasedWithClock('2027-11-30T10:00:00+01:00'); // remind_on_date is 2027-12-01
    $sender = app(\App\Services\Renewal\RenewalReminderSender::class);

    expect($sender->sendDue())->toBe(0)->and(hdRenewalNotices())->toBeEmpty();

    app()->instance(\WardenKobo\Workspace\Engine::BASE_CLOCK, new \WardenKobo\Clock\FakeClock(\Carbon\CarbonImmutable::parse('2027-12-01T09:00:00+01:00')));
    expect($sender->sendDue())->toBe(1)
        ->and($sender->sendDue())->toBe(0);

    $notices = hdRenewalNotices();
    expect($notices)->toHaveCount(1)
        ->and($reminder->refresh()->status)->toBe('sent')
        ->and($notices[0]->body)->toContain('₦1,200,000')->toContain('2027-12-31')->toContain('Barnawa GRA')
        ->and($notices[0]->body)->not->toMatch('/code|token|https?:/i');

    // Reaches the tenant's own inbox over the API, and reading it again adds nothing.
    Sanctum::actingAs($this->tenant);
    $kinds = collect($this->getJson('/api/v1/inbox')->assertOk()->json('data.messages'))->pluck('kind');
    expect($kinds)->toContain('renewal');
    $this->getJson('/api/v1/inbox');
    expect(hdRenewalNotices())->toHaveCount(1);
});

test('Year-2 renewal reminder respects the member toggle, and the command and inbox read both send it', function (): void {
    $reminder = hdReleasedWithClock('2027-12-02T09:00:00+01:00');

    Sanctum::actingAs($this->tenant);
    $this->patchJson('/api/v1/settings', ['renewal_reminder' => false])->assertOk();
    $this->artisan('maigida:renewal-reminders')->assertSuccessful();
    expect(hdRenewalNotices())->toBeEmpty()->and($reminder->refresh()->status)->toBe('scheduled');

    $this->patchJson('/api/v1/settings', ['renewal_reminder' => true])->assertOk();
    // The tenant's own inbox read sends what is due to them (sweep-on-read).
    $kinds = collect($this->getJson('/api/v1/inbox')->json('data.messages'))->pluck('kind');
    expect($kinds)->toContain('renewal')->and(hdRenewalNotices())->toHaveCount(1);

    $this->artisan('maigida:renewal-reminders')->assertSuccessful();
    expect(hdRenewalNotices())->toHaveCount(1);
});

test('receipt PDF is a well-formed stamped PDF with an attachment disposition', function (): void {
    hdArrived();
    $codes = hdHandover()->revealCodes($this->tenant, $this->letting);
    hdHandover()->submitRelease($this->agent, $this->letting, $codes['release'], 'hd-pdf-1');
    Sanctum::actingAs($this->tenant);

    $response = $this->get('/api/v1/lettings/'.$this->letting->ref.'/receipt.pdf')->assertOk();
    $pdf = (string) $response->getContent();

    expect($response->headers->get('content-disposition'))->toBe('attachment; filename="'.$this->letting->ref.'-receipt.pdf"')
        ->and($pdf)->toStartWith('%PDF-1.4')->toEndWith('%%EOF')
        ->and($pdf)->toContain('PAID IN FULL')->toContain('MAIGIDA');

    // The xref table points at real objects: every offset lands on "N 0 obj".
    preg_match('/startxref\n(\d+)\n%%EOF$/', $pdf, $m);
    expect(substr($pdf, (int) $m[1], 4))->toBe('xref');
    preg_match_all('/^(\d{10}) 00000 n $/m', $pdf, $offsets);
    foreach ($offsets[1] as $i => $offset) {
        expect(substr($pdf, (int) $offset, strlen(($i + 1).' 0 obj')))->toBe(($i + 1).' 0 obj');
    }
});

test('the receipt is written to and read from the configured receipt disk, not the default', function (): void {
    config(['mai-gida.receipts.disk' => 's3']);
    Storage::fake('s3');
    Storage::fake('local');
    hdArrived();

    $codes = hdHandover()->revealCodes($this->tenant, $this->letting);
    hdHandover()->submitRelease($this->agent, $this->letting, $codes['release'], 'hd-receipt-disk');

    $key = (string) $this->letting->refresh()->receipt_pdf_key;
    expect($key)->not->toBe('');
    Storage::disk('s3')->assertExists($key);
    Storage::disk('local')->assertMissing($key);

    Sanctum::actingAs($this->tenant);
    $this->get('/api/v1/lettings/'.$this->letting->ref.'/receipt.pdf')->assertOk();
});
