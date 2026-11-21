<?php

declare(strict_types=1);

use App\Livewire\HaulageJob;
use App\Livewire\HaulageCode;
use App\Livewire\OrderApproval;
use App\Livewire\OrderTracking;
use App\Livewire\MillDispatch;
use App\Livewire\DepotReturn;
use App\Livewire\FarmGate;
use App\Livewire\ArbiterPanel;
use App\Livewire\MillCollection;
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

// 11.6 (R15.3, R6.1, R6.5): every path of the state machine through the screens, with the reference amounts.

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

function irE2eCreate(): string
{
    $judge = test()->judge;
    $draft = \Tests\Support\Orders::draft();
    test()->actingAs($judge)->get('/o/'.$draft->token)->assertOk()->assertSee('Approve this exact order');

    return $draft->token;
}

function irE2eFund(): string
{
    $token = irE2eCreate();
    Livewire::actingAs(test()->judge)->test(OrderApproval::class, ['token' => $token])->call('approve')->assertSee('is held');

    return (string) DB::table('warden_drafts')->where('token', $token)->value('ref');
}

function irE2eDispatch(string $ref): void
{
    Livewire::actingAs(test()->judge)->test(MillDispatch::class, ['ref' => $ref])
        ->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
}

function irE2eArrive(string $ref): void
{
    irE2eDispatch($ref);
    Livewire::actingAs(test()->judge)->test(HaulageJob::class, ['ref' => $ref])->call('logArrival');
}

function irE2eCode(string $ref, string $kind): void
{
    $deal = (int) DB::table('escrow_deals')->value('id');
    $codes = app(Engine::class)->codes()->issue($deal);
    Livewire::actingAs(test()->judge)->test(HaulageCode::class, ['ref' => $ref])->set('code', $codes[$kind])->call('submit');
}

function irE2eSweep(int $hours): void
{
    test()->base->advanceHours($hours);
    (new DeadlineSweeper(test()->base, app(PayoutAccountResolver::class)))->sweep();
}

function irE2eState(): string
{
    return (string) DB::table('escrow_deals')->value('state');
}

/** Credits to each party, read from the ledger. */
function irE2ePaid(): array
{
    $ws = test()->judge->workspace_id;
    $draft = (int) DB::table('warden_drafts')->value('id');
    $sum = fn (string $ref) => (int) DB::table('kobo_entries as e')->join('kobo_accounts as a', 'a.id', '=', 'e.account_id')
        ->where('a.ref', $ref)->where('e.direction', 'credit')->sum('e.amount_minor');

    return ['seller' => $sum((string) DB::table('suppliers')->where('name', 'Kano Feed Mill')->value('party_ref')), 'carrier' => $sum("carrier:ws{$ws}"), 'platform' => $sum('platform'), 'buyer' => $sum("ws{$ws}:draft{$draft}")];
}

function irE2eDone(string $state, array $paid): void
{
    expect(irE2eState())->toBe($state)->and(irE2ePaid())->toBe($paid)
        ->and((int) DB::table('kobo_holds')->value('remaining_minor'))->toBe(0)
        ->and(LedgerVerifier::verify(test()->judge->workspace_id, (int) DB::table('escrow_deals')->value('id'))['ok'])->toBeTrue();
}

it('drafted -> cancelled by the feed mill never touches money', function () {
    $token = irE2eCreate();
    $draft = app(Engine::class)->warden()->draftByToken($token);
    app(Engine::class)->warden()->cancelDraft($draft, 'seller', 'c');

    $this->actingAs($this->judge)->get('/o/'.$token)->assertOk();
    expect(DB::table('kobo_entries')->count())->toBe(0)->and(DB::table('escrow_events')->value('event'))->toBe('reject_draft');
});

it('drafted -> expired after 24h', function () {
    irE2eCreate();
    irE2eSweep(24);

    expect(DB::table('warden_drafts')->value('cancelled_at'))->not->toBeNull()->and(DB::table('escrow_events')->value('event'))->toBe('draft_expired');
});

it('funded -> cancelled by the buyer: ₦187,000 back', function () {
    $ref = irE2eFund();
    Livewire::actingAs($this->judge)->test(OrderTracking::class, ['ref' => $ref])->call('cancel')->assertSee('Cancelled and refunded');

    irE2eDone('cancelled_refunded', ['seller' => 0, 'carrier' => 0, 'platform' => 0, 'buyer' => 18_700_000]);
});

it('funded -> expired when not sent in 24h: ₦187,000 back', function () {
    irE2eFund();
    irE2eSweep(24);

    irE2eDone('expired_refunded', ['seller' => 0, 'carrier' => 0, 'platform' => 0, 'buyer' => 18_700_000]);
});

it('release: feed mill ₦182,000, driver ₦5,000, no fee', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    irE2eCode($ref, 'release');

    irE2eDone('completed_released', ['seller' => 18_200_000, 'carrier' => 500_000, 'platform' => 0, 'buyer' => 0]);
    Livewire::actingAs($this->judge)->test(OrderTracking::class, ['ref' => $ref])->assertSee('Released')->assertSeeText('₦182,000');
});

it('auto-release 48h after the SMS is delivered, and the outcome says the load stays at the buyer\'s risk', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    irE2eSweep(1);   // the sweeper delivers the SMS and starts the pickup clock
    irE2eSweep(48);

    irE2eDone('completed_auto_released', ['seller' => 18_200_000, 'carrier' => 500_000, 'platform' => 0, 'buyer' => 0]);
    Livewire::actingAs($this->judge)->test(OrderTracking::class, ['ref' => $ref])->assertSeeText('The load stays at the farm gate at your risk');
});

it('transit expired after 72h goes to a person, who resolves it', function () {
    $ref = irE2eFund();
    irE2eDispatch($ref);
    irE2eSweep(72);
    expect(irE2eState())->toBe('disputed_pending_resolution');

    Livewire::actingAs($this->judge)->test(ArbiterPanel::class, ['ref' => $ref])->set('buyer', '187000')->call('resolve')->assertSee('Resolved');
    irE2eDone('resolved', ['seller' => 0, 'carrier' => 0, 'platform' => 0, 'buyer' => 18_700_000]);
});

it('reject, back at origin, feed mill confirms: driver ₦5,000 + ₦5,000, buyer ₦177,000', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    irE2eCode($ref, 'reject');
    Livewire::actingAs($this->judge)->test(DepotReturn::class, ['ref' => $ref])->call('logReturn');
    Livewire::actingAs($this->judge)->test(MillCollection::class, ['ref' => $ref])->call('confirm');

    irE2eDone('completed_returned_refunded', ['seller' => 0, 'carrier' => 1_000_000, 'platform' => 0, 'buyer' => 17_700_000]);
    Livewire::actingAs($this->judge)->test(OrderTracking::class, ['ref' => $ref])->assertSee('Refunded')->assertSeeText('₦177,000');
});

it('reject, back at origin, feed mill does nothing for 48h: same refund', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    irE2eCode($ref, 'reject');
    Livewire::actingAs($this->judge)->test(DepotReturn::class, ['ref' => $ref])->call('logReturn');
    irE2eSweep(48);

    irE2eDone('completed_returned_refunded', ['seller' => 0, 'carrier' => 1_000_000, 'platform' => 0, 'buyer' => 17_700_000]);
});

it('reject, never returned in 72h: feed mill ₦182,000, driver ₦5,000, no fee', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    irE2eCode($ref, 'reject');
    irE2eSweep(72);

    irE2eDone('completed_not_returned', ['seller' => 18_200_000, 'carrier' => 500_000, 'platform' => 0, 'buyer' => 0]);
});

it('reject, back at origin, feed mill contests, a person splits the item', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    irE2eCode($ref, 'reject');
    Livewire::actingAs($this->judge)->test(DepotReturn::class, ['ref' => $ref])->call('logReturn');
    Livewire::actingAs($this->judge)->test(MillCollection::class, ['ref' => $ref])->call('contest');
    Livewire::actingAs($this->judge)->test(ArbiterPanel::class, ['ref' => $ref])->set('buyer', '91000')->set('seller', '91000')->call('resolve');

    irE2eDone('resolved', ['seller' => 9_100_000, 'carrier' => 500_000, 'platform' => 0, 'buyer' => 9_100_000]);
});

it('the farmer disputes at the farm gate, a person resolves', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    Livewire::actingAs($this->judge)->test(FarmGate::class, ['ref' => $ref])->call('dispute');
    Livewire::actingAs($this->judge)->test(ArbiterPanel::class, ['ref' => $ref])->set('seller', '182000')->set('platform', '0')->call('resolve');

    irE2eDone('resolved', ['seller' => 18_200_000, 'carrier' => 500_000, 'platform' => 0, 'buyer' => 0]);
});

it('a payout account swapped after approval blocks the release: dispute, zero rows paid', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    \App\Escrow\PayoutAccounts::store($this->judge->workspace_id, (string) DB::table('suppliers')->where('name', 'Kano Feed Mill')->value('party_ref'), 'Test Bank', '9999999999');
    irE2eCode($ref, 'release');

    expect(irE2eState())->toBe('disputed_pending_resolution')->and(irE2ePaid())->toBe(['seller' => 0, 'carrier' => 0, 'platform' => 0, 'buyer' => 0]);
    Livewire::actingAs($this->judge)->test(OrderTracking::class, ['ref' => $ref])->assertSee('We stopped this payment');
});

it('every deal page of another workspace is a 404', function () {
    $ref = irE2eFund();
    CurrentWorkspace::clear();
    $other = Judge::make('Other');

    foreach (["/orders/{$ref}", "/orders/{$ref}/dispatch", "/orders/{$ref}/job", "/orders/{$ref}/gate", "/orders/{$ref}/code", "/orders/{$ref}/return", "/orders/{$ref}/collect", "/orders/{$ref}/resolve"] as $url) {
        $this->actingAs($other)->get($url)->assertNotFound();
        $this->actingAs($this->judge)->get($url)->assertOk();
    }
});

it('the farm gate screen has no small print about lost codes', function () {
    expect(file_get_contents(resource_path('views/livewire/farm-gate.blade.php')))->not->toContain('Codes are shown once');
});

it('the approval card gives the return fee as one computed line; the explanation lives in the README', function () {
    $token = irE2eCreate();
    $html = (string) preg_replace('/\s+/', ' ', strip_tags((string) test()->actingAs(test()->judge)->get('/o/'.$token)->getContent()));
    $payload = json_decode((string) DB::table('warden_drafts')->where('token', $token)->value('payload'), true);
    $refund = (int) $payload['item']['amount_minor'] - (int) $payload['carrier_fee_minor'];
    $line = \WardenKobo\Money\NairaFormatter::forRole($refund).' back if rejected';

    expect($html)->toContain($line)->not->toContain('To keep ordering frictionless')
        ->and(substr_count($html, 'back if rejected'))->toBe(1);

    $root = dirname(base_path());
    exec(PHP_BINARY.' '.escapeshellarg($root.'/bin/readme-return-fee').' --check', $out, $code);
    $rule = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents(resource_path('views/partials/return-fee-rule.blade.php'))))));
    expect($code)->toBe(0, implode("\n", $out))->and((string) file_get_contents($root.'/README.md'))->toContain('INPUTRUN-RETURN-FEE:START')->toContain(html_entity_decode($rule));
});

function irWent(string $html): string
{
    preg_match('/aria-label="Where the money went".*?<\/section>/s', $html, $m);

    return trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/<[^>]*>/', ' ', $m[0] ?? '')));
}

// Gate 11A.7 defect: "Where the money went" named the payee by a hard-coded account prefix, so the mill's ₦182,000 (ref from
// the payload, not "seller…") was shown as "Platform fee". Each row is named by the deal's own parties; InputRun has no fee.
it('names each payout row by its payee: the mill and the driver, never a platform fee', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    irE2eCode($ref, 'release');

    $went = irWent(Livewire::actingAs($this->judge)->test(OrderTracking::class, ['ref' => $ref])->html());
    expect($went)->toContain('Feed Mill ₦182,000')->toContain('Haulage Truck Driver ₦5,000')->not->toContain('Platform fee');
});

it('names the two driver legs of a returned order apart, and the farmer\'s refund', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);
    irE2eCode($ref, 'reject');
    Livewire::actingAs($this->judge)->test(DepotReturn::class, ['ref' => $ref])->call('logReturn');
    Livewire::actingAs($this->judge)->test(MillCollection::class, ['ref' => $ref])->call('confirm');

    $went = irWent(Livewire::actingAs($this->judge)->test(OrderTracking::class, ['ref' => $ref])->html());
    expect($went)->toContain('You (refund) ₦177,000')->toContain('Haulage Truck Driver, outbound')->toContain('Haulage Truck Driver, return trip')
        ->not->toContain('Platform fee');
});

// Gate 11A.7 defect (F3): a just-funded order has no escrow events yet, and the tracking page drew an empty "Timeline" card.
it('draws no empty timeline card before the first event', function () {
    $ref = irE2eFund();

    expect(Livewire::actingAs($this->judge)->test(OrderTracking::class, ['ref' => $ref])->html())->not->toContain('aria-label="Timeline"');
});

// Gate 11A.7 defects (F4, H1): the reject card read "back to Kano Feed Mill depot Depot", and a dispute or a code tried outside
// "arrived" said the load "waits at the depot", where in "arrived" it waits at the farm gate.
it('names the depot once on the reject card', function () {
    $ref = irE2eFund();
    irE2eArrive($ref);

    $html = Livewire::actingAs($this->judge)->test(FarmGate::class, ['ref' => $ref])->html();
    expect($html)->toContain('back to Kano Feed Mill depot.')->not->toMatch('/depot\s+Depot/i');
});

it('says the load waits at the farm gate when a dispute or a code comes at the wrong time', function () {
    $ref = irE2eFund();

    Livewire::actingAs($this->judge)->test(FarmGate::class, ['ref' => $ref])->call('dispute')
        ->assertSee('while the load waits at the farm gate')->assertDontSee('waits at the depot');
    Livewire::actingAs($this->judge)->test(HaulageCode::class, ['ref' => $ref])->set('code', '1234')->call('submit')
        ->assertSee('while the load is waiting at the farm gate')->assertDontSee('waiting at the depot');
});

// Review finding (steering, 17 Nov 2026), boundary.md: no buyer link appears in a Livewire snapshot. OrderApproval kept the
// approval-link token as a public property; it identifies the order by ref only, as WaybillSafe's DealApproval does.
it('keeps the approval link token out of the order card snapshot', function () {
    $token = irE2eCreate();

    $c = Livewire::actingAs($this->judge)->test(OrderApproval::class, ['token' => $token]);
    expect(json_encode($c->snapshot))->not->toContain($token);
});

it('B4: after the farmer opens a dispute the gate screen offers no codes and says who decides', function () {
    $f = \Tests\Support\Orders::arrived($this->judge);
    $ref = (string) $f['draft']->ref;
    $c = Livewire::actingAs($this->judge)->test(FarmGate::class, ['ref' => $ref]);
    $c->assertSee('Show my codes')->call('dispute');
    $c->assertDontSee('Show my codes')->assertDontSee('open a dispute')->assertSee('platform arbiter decides');
    Livewire::actingAs($this->judge)->test(FarmGate::class, ['ref' => $ref])
        ->assertDontSee('Show my codes')->assertDontSee('Get new codes')->assertSee('Dispute open')->assertSee('platform arbiter decides');
});
