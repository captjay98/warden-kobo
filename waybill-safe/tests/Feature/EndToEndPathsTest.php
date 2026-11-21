<?php

declare(strict_types=1);

use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\CreateDeal;
use App\Livewire\DealApproval;
use App\Livewire\DealTracking;
use App\Livewire\DispatchProof;
use App\Livewire\OriginReturn;
use App\Livewire\ParcelArrived;
use App\Livewire\ResolverPanel;
use App\Livewire\SellerCollection;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\Judge;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Queries\LedgerVerifier;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// 10.9 (R6.1, R6.5): every path of the state machine through the screens, with the reference amounts.

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('local');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    $this->base = new FakeClock(CarbonImmutable::parse('2026-11-20T09:00:00Z'));
    app()->instance(Engine::BASE_CLOCK, $this->base);
    $this->judge = Judge::make();
    Judge::enter($this->judge);
});
afterEach(fn () => CurrentWorkspace::clear());

function wkE2eCreate(): string
{
    $judge = test()->judge;
    $c = Livewire::actingAs($judge)->test(CreateDeal::class)
        ->set('item', 'HP EliteBook 840 G8')->set('price_naira', '150000')->set('carrier_fee_naira', '5000')
        ->set('origin', 'jibowu')->set('destination', 'kawo')->call('create');
    $token = (string) DB::table('warden_drafts')->orderByDesc('id')->value('token');
    test()->actingAs($judge)->get('/d/'.$token)->assertOk()->assertSee('Pay ₦155,000 into hold');

    return $token;
}

function wkE2eFund(): string
{
    $token = wkE2eCreate();
    Livewire::actingAs(test()->judge)->test(DealApproval::class, ['token' => $token])->call('approve')->assertSee('is held');

    return (string) DB::table('warden_drafts')->where('token', $token)->value('ref');
}

function wkE2eDispatch(string $ref): void
{
    Livewire::actingAs(test()->judge)->test(DispatchProof::class, ['ref' => $ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
}

function wkE2eArrive(string $ref): void
{
    wkE2eDispatch($ref);
    Livewire::actingAs(test()->judge)->test(ArrivalPanel::class, ['ref' => $ref])->call('logArrival');
}

function wkE2eCode(string $ref, string $kind): void
{
    $deal = (int) DB::table('escrow_deals')->value('id');
    $codes = app(Engine::class)->codes()->issue($deal);
    Livewire::actingAs(test()->judge)->test(CodeEntryPanel::class, ['ref' => $ref])->set('code', $codes[$kind])->call('submit');
}

function wkE2eSweep(int $hours): void
{
    test()->base->advanceHours($hours);
    (new DeadlineSweeper(test()->base, app(PayoutAccountResolver::class)))->sweep();
}

function wkE2eState(): string
{
    return (string) DB::table('escrow_deals')->value('state');
}

/** Credits to each party, read from the ledger. */
function wkE2ePaid(): array
{
    $ws = test()->judge->workspace_id;
    $draft = (int) DB::table('warden_drafts')->value('id');
    $sum = fn (string $ref) => (int) DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')
        ->where('a.ref', $ref)->where('e.direction', 'credit')->sum('e.amount_minor');

    return ['seller' => $sum("seller:ws{$ws}"), 'carrier' => $sum("carrier:ws{$ws}"), 'platform' => $sum('platform'), 'buyer' => $sum("ws{$ws}:draft{$draft}")];
}

function wkE2eDone(string $state, array $paid): void
{
    expect(wkE2eState())->toBe($state)->and(wkE2ePaid())->toBe($paid)
        ->and((int) DB::table('kobo_holds')->value('remaining_minor'))->toBe(0)
        ->and(LedgerVerifier::verify(test()->judge->workspace_id, (int) DB::table('escrow_deals')->value('id'))['ok'])->toBeTrue();
}

it('drafted -> cancelled by the vendor never touches money', function () {
    $token = wkE2eCreate();
    $draft = app(Engine::class)->warden()->draftByToken($token);
    app(Engine::class)->warden()->cancelDraft($draft, 'seller', 'c');

    $this->actingAs($this->judge)->get('/d/'.$token)->assertOk();
    expect(DB::table('kobo_entries')->count())->toBe(0)->and(DB::table('escrow_events')->value('event'))->toBe('reject_draft');
});

it('drafted -> expired after 24h', function () {
    wkE2eCreate();
    wkE2eSweep(24);

    expect(DB::table('warden_drafts')->value('cancelled_at'))->not->toBeNull()->and(DB::table('escrow_events')->value('event'))->toBe('draft_expired');
});

it('funded -> cancelled by the buyer: ₦155,000 back', function () {
    $ref = wkE2eFund();
    Livewire::actingAs($this->judge)->test(DealTracking::class, ['ref' => $ref])->call('cancel')->assertSee('Cancelled and refunded');

    wkE2eDone('cancelled_refunded', ['seller' => 0, 'carrier' => 0, 'platform' => 0, 'buyer' => 15_500_000]);
});

it('funded -> expired when not sent in 24h: ₦155,000 back', function () {
    wkE2eFund();
    wkE2eSweep(24);

    wkE2eDone('expired_refunded', ['seller' => 0, 'carrier' => 0, 'platform' => 0, 'buyer' => 15_500_000]);
});

it('release: vendor ₦147,750, driver ₦5,000, fee ₦2,250', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    wkE2eCode($ref, 'release');

    wkE2eDone('completed_released', ['seller' => 14_775_000, 'carrier' => 500_000, 'platform' => 225_000, 'buyer' => 0]);
    Livewire::actingAs($this->judge)->test(DealTracking::class, ['ref' => $ref])->assertSee('Released')->assertSeeText('₦147,750');
});

it('auto-release 48h after the SMS is delivered, and the outcome says the parcel stays at the buyer\'s risk', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    wkE2eSweep(1);   // the sweeper delivers the SMS and starts the pickup clock
    wkE2eSweep(48);

    wkE2eDone('completed_auto_released', ['seller' => 14_775_000, 'carrier' => 500_000, 'platform' => 225_000, 'buyer' => 0]);
    Livewire::actingAs($this->judge)->test(DealTracking::class, ['ref' => $ref])->assertSeeText('The parcel stays at the destination park at your risk');
});

it('transit expired after the route window (96h, Jibowu to Kawo) goes to a person, who resolves it', function () {
    $ref = wkE2eFund();
    wkE2eDispatch($ref);
    wkE2eSweep(72);
    expect(wkE2eState())->toBe('dispatched');
    wkE2eSweep(24);
    expect(wkE2eState())->toBe('disputed_pending_resolution');

    Livewire::actingAs($this->judge)->test(ResolverPanel::class, ['ref' => $ref])->set('buyer', '155000')->call('resolve')->assertSee('Resolved');
    wkE2eDone('resolved', ['seller' => 0, 'carrier' => 0, 'platform' => 0, 'buyer' => 15_500_000]);
});

it('reject, back at origin, vendor confirms: driver ₦5,000 + ₦5,000, buyer ₦145,000', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    wkE2eCode($ref, 'reject');
    Livewire::actingAs($this->judge)->test(OriginReturn::class, ['ref' => $ref])->call('logReturn');
    Livewire::actingAs($this->judge)->test(SellerCollection::class, ['ref' => $ref])->call('confirm');

    wkE2eDone('completed_returned_refunded', ['seller' => 0, 'carrier' => 1_000_000, 'platform' => 0, 'buyer' => 14_500_000]);
    Livewire::actingAs($this->judge)->test(DealTracking::class, ['ref' => $ref])->assertSee('Refunded')->assertSeeText('₦145,000');
});

it('reject, back at origin, vendor does nothing for 48h: same refund', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    wkE2eCode($ref, 'reject');
    Livewire::actingAs($this->judge)->test(OriginReturn::class, ['ref' => $ref])->call('logReturn');
    wkE2eSweep(48);

    wkE2eDone('completed_returned_refunded', ['seller' => 0, 'carrier' => 1_000_000, 'platform' => 0, 'buyer' => 14_500_000]);
});

it('reject, never returned in 72h: vendor ₦147,750, driver ₦5,000, fee ₦2,250', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    wkE2eCode($ref, 'reject');
    wkE2eSweep(72);

    wkE2eDone('completed_not_returned', ['seller' => 14_775_000, 'carrier' => 500_000, 'platform' => 225_000, 'buyer' => 0]);
});

it('reject, back at origin, vendor contests, a person splits the item', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    wkE2eCode($ref, 'reject');
    Livewire::actingAs($this->judge)->test(OriginReturn::class, ['ref' => $ref])->call('logReturn');
    Livewire::actingAs($this->judge)->test(SellerCollection::class, ['ref' => $ref])->call('contest');
    Livewire::actingAs($this->judge)->test(ResolverPanel::class, ['ref' => $ref])->set('buyer', '75000')->set('seller', '75000')->call('resolve');

    wkE2eDone('resolved', ['seller' => 7_500_000, 'carrier' => 500_000, 'platform' => 0, 'buyer' => 7_500_000]);
});

it('the buyer disputes at the park, a person resolves', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    Livewire::actingAs($this->judge)->test(ParcelArrived::class, ['ref' => $ref])->call('dispute');
    Livewire::actingAs($this->judge)->test(ResolverPanel::class, ['ref' => $ref])->set('seller', '147750')->set('platform', '2250')->call('resolve');

    wkE2eDone('resolved', ['seller' => 14_775_000, 'carrier' => 500_000, 'platform' => 225_000, 'buyer' => 0]);
});

it('a payout account swapped after approval blocks the release: dispute, zero rows paid', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    \App\Escrow\PayoutAccounts::store($this->judge->workspace_id, "seller:ws{$this->judge->workspace_id}", 'Test Bank', '9999999999');
    wkE2eCode($ref, 'release');

    expect(wkE2eState())->toBe('disputed_pending_resolution')->and(wkE2ePaid())->toBe(['seller' => 0, 'carrier' => 0, 'platform' => 0, 'buyer' => 0]);
    Livewire::actingAs($this->judge)->test(DealTracking::class, ['ref' => $ref])->assertSee('Payment stopped');
});

it('every deal page of another workspace is a 404', function () {
    $ref = wkE2eFund();
    CurrentWorkspace::clear();
    $other = Judge::make('Other');

    foreach (["/deals/{$ref}", "/deals/{$ref}/dispatch", "/deals/{$ref}/arrival", "/deals/{$ref}/parcel", "/deals/{$ref}/code", "/deals/{$ref}/return", "/deals/{$ref}/collect", "/deals/{$ref}/resolve"] as $url) {
        $this->actingAs($other)->get($url)->assertNotFound();
        $this->actingAs($this->judge)->get($url)->assertOk();
    }
});

it('B3 says "open the carton" once, has no cut sentence and no small print, and "Get new codes" is secondary', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    $html = Livewire::actingAs($this->judge)->test(ParcelArrived::class, ['ref' => $ref])->html();
    $text = preg_replace('/\s+/', ' ', strip_tags($html));

    expect(substr_count(strtolower($text), 'open the carton'))->toBe(1)
        ->and($text)->not->toMatch('/before\s*$|before \./')->not->toContain('give a code before ')
        ->and($text)->not->toContain('Codes are shown once')->not->toContain('Inspect the goods');
    $after = Livewire::actingAs($this->judge)->test(\WardenKobo\Livewire\CodeReveal::class, ['dealId' => (int) DB::table('escrow_deals')->value('id')])->call('reveal');
    $after->assertSeeHtml('wk-button--secondary');
});

// Gate 10A.7 defect: "Where the money went" named each row by a hard-coded account prefix instead of the deal's own parties,
// and the two driver legs of a returned parcel read the same. Each row is named by its payee.
function wkWent(string $html): string
{
    preg_match('/aria-label="Where the money went".*?<\/section>/s', $html, $m);

    return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/<[^>]*>/', ' ', $m[0] ?? '')));
}

it('names each payout row of a release by its payee', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    wkE2eCode($ref, 'release');

    $went = wkWent(Livewire::actingAs($this->judge)->test(DealTracking::class, ['ref' => $ref])->html());
    expect($went)->toContain(\App\Support\RoleLabel::for('seller').' ₦147,750')->toContain('Motor Park Driver ₦5,000')->toContain('Platform fee ₦2,250');
});

it('names the two driver legs of a returned parcel apart', function () {
    $ref = wkE2eFund();
    wkE2eArrive($ref);
    wkE2eCode($ref, 'reject');
    Livewire::actingAs($this->judge)->test(OriginReturn::class, ['ref' => $ref])->call('logReturn');
    Livewire::actingAs($this->judge)->test(SellerCollection::class, ['ref' => $ref])->call('confirm');

    $went = wkWent(Livewire::actingAs($this->judge)->test(DealTracking::class, ['ref' => $ref])->html());
    expect($went)->toContain('You (refund) ₦145,000')->toContain('Motor Park Driver, outbound ₦5,000')->toContain('Motor Park Driver, return trip ₦5,000');
});

// Gate 10A.7 defect (B2): a just-funded deal has no escrow events yet, and the tracking page drew an empty "Timeline" card.
it('draws no empty timeline card before the first event', function () {
    $ref = wkE2eFund();

    expect(Livewire::actingAs($this->judge)->test(DealTracking::class, ['ref' => $ref])->html())->not->toContain('aria-label="Timeline"');
});
