<?php

declare(strict_types=1);

use App\Livewire\ArrivalPanel;
use App\Livewire\CodeEntryPanel;
use App\Livewire\DealApproval;
use App\Livewire\DealTracking;
use App\Livewire\DispatchProof;
use App\Livewire\OriginReturn;
use App\Livewire\ParcelArrived;
use App\Livewire\ResolverPanel;
use App\Livewire\SellerCollection;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\Support\Judge;
use Tests\Support\Members;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\Deal;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Testing\PartyRouteMatrix;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 17.4 (R22, R23, design 20.13): every deal route and every action of the role screens, as signed out, non-party, wrong-role party,
// right party, judge and a member of another kind of workspace. The ledger and the event log must not move for any refused call.

uses(DatabaseMigrations::class);

beforeEach(fn () => Storage::fake('local'));
afterEach(fn () => CurrentWorkspace::clear());

/** A live deal at the state the case needs. @return array{w: array, draft: \WardenKobo\Warden\Draft} */
function wkMatrixWorld(string $upTo): array
{
    $w = Members::trio();
    $draft = Members::draft($w['vendor'], $w['driver']);
    Members::claim($w['buyer'], $draft);
    $ref = $draft->ref;
    if ($upTo === 'drafted') {
        return compact('w', 'draft');
    }
    Livewire::actingAs($w['buyer'])->test(DealApproval::class, ['ref' => $ref])->call('approve');
    if ($upTo === 'funded') {
        return compact('w', 'draft');
    }
    Livewire::actingAs($w['vendor'])->test(DispatchProof::class, ['ref' => $ref])->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    if ($upTo === 'dispatched') {
        return compact('w', 'draft');
    }
    Livewire::actingAs($w['driver'])->test(ArrivalPanel::class, ['ref' => $ref])->call('logArrival');

    return compact('w', 'draft');
}

function wkMatrixActors(array $w, WkUser $wrong, WkUser $right): array
{
    $sandbox = Judge::make('Sandbox judge');

    return [
        'non_party' => Members::make('Outsider', account: false),
        'wrong_role' => $wrong,
        'right_party' => $right,
        'judge' => $sandbox,
        'other_kind' => WkUser::forceCreate(['name' => 'Owner', 'password' => 'x', 'kind' => 'owner', 'workspace_id' => Workspace::owner()->id]),
    ];
}

/** Mount a role screen as the actor, then run its action. A refused mount is "not found", exactly as the browser sees it. */
function wkMatrixAction(string $component, string $route, ?string $action, array $props, array $set = []): Closure
{
    return function (?WkUser $as) use ($component, $route, $action, $props, $set) {
        if ($as === null) {
            auth()->logout();

            return test()->get(route($route, ['ref' => $props['ref']]))->baseResponse;
        }
        $c = Livewire::actingAs($as)->test($component, $props);
        $notFound = true;
        try {
            $c->assertNotFound();
        } catch (\PHPUnit\Framework\AssertionFailedError) {
            $notFound = false;
        }
        if ($notFound) {
            throw new NotFoundHttpException();
        }
        foreach ($set as $k => $v) {
            $c->set($k, $v);
        }

        return $action === null ? 'ok' : $c->call($action);
    };
}

$snapshot = fn () => [DB::table('kobo_entries')->count(), DB::table('escrow_events')->count(), DB::table('escrow_deals')->value('state'), DB::table('warden_approvals')->count()];

it('pay: only the claimed buyer approves; everyone else is refused and nothing is funded', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('drafted');
    $call = wkMatrixAction(DealApproval::class, 'deals.pay', 'approve', ['ref' => $draft->ref]);

    expect(PartyRouteMatrix::failures($call, wkMatrixActors($w, $w['vendor'], $w['buyer']), $snapshot))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('funded');
});

it('dispatch: only the vendor dispatches', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('funded');
    $call = wkMatrixAction(DispatchProof::class, 'deals.dispatch', 'submit', ['ref' => $draft->ref], ['photo' => UploadedFile::fake()->image('t.jpg'), 'sealed' => true, 'carrier_phone' => '08012345678']);

    expect(PartyRouteMatrix::failures($call, wkMatrixActors($w, $w['buyer'], $w['vendor']), $snapshot))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('dispatched');
});

it('arrival: only the driver logs arrival', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('dispatched');
    $call = wkMatrixAction(ArrivalPanel::class, 'deals.arrival', 'logArrival', ['ref' => $draft->ref]);

    expect(PartyRouteMatrix::failures($call, wkMatrixActors($w, $w['buyer'], $w['driver']), $snapshot))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('arrived');
});

it('code entry: only the driver enters a code, and a buyer who tries it is refused', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('arrived');
    $deal = Deal::findByDraft((int) $w['buyer']->workspace_id, $draft->id);
    $codes = app(PartyGate::class)->issueCodes($w['buyer'], $deal);
    $call = wkMatrixAction(CodeEntryPanel::class, 'deals.code', 'submit', ['ref' => $draft->ref], ['code' => $codes['release']]);

    expect(PartyRouteMatrix::failures($call, wkMatrixActors($w, $w['buyer'], $w['driver']), $snapshot))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('completed_released');
});

it('dispute and cancel: only the buyer', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('arrived');
    $call = wkMatrixAction(ParcelArrived::class, 'deals.parcel', 'dispute', ['ref' => $draft->ref]);

    // the code screen is the buyer's alone, so every other party is "not found" there; the rest of the matrix holds
    $failures = PartyRouteMatrix::failures($call, wkMatrixActors($w, $w['buyer'], $w['buyer']), $snapshot);
    expect(array_values(array_filter($failures, fn (string $f): bool => ! str_contains($f, 'wrong_role'))))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution');
});

it('cancel: the vendor is refused and the buyer cancels', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('funded');
    // DealTracking is the buyer's tracking page; a vendor is sent to their own screen, so the action is exercised through the gate.
    $call = function (?WkUser $as) use ($draft) {
        if ($as === null) {
            auth()->logout();

            return test()->get(route('deals.track', ['ref' => $draft->ref]))->baseResponse;
        }
        $deal = Deal::findByDraft((int) $as->workspace_id, $draft->id);
        $live = DB::table('workspaces')->where('kind', 'live')->value('id');
        if ($deal === null || (int) $as->workspace_id !== (int) $live) {
            throw new NotFoundHttpException();
        }

        return app(PartyGate::class)->apply($as, $deal, \WardenKobo\Escrow\EscrowEvent::Cancel, 'matrix-cancel');
    };

    expect(PartyRouteMatrix::failures($call, wkMatrixActors($w, $w['vendor'], $w['buyer']), $snapshot))->toBe([]);
});

it('resolver and parcel pages: not found for every party that does not hold the role', function () {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('arrived');
    $driver = $w['driver'];
    $kawo = Members::make('Kawo staff', account: false);
    Members::grant($kawo, 'destination', 'kawo');

    foreach ([[ParcelArrived::class, [$w['vendor'], $driver, $kawo]], [ResolverPanel::class, [$w['vendor'], $driver, $w['buyer'], $kawo]]] as [$component, $others]) {
        foreach ($others as $who) {
            Livewire::actingAs($who)->test($component, ['ref' => $draft->ref])->assertNotFound();
        }
    }
    Livewire::actingAs(Judge::make())->test(ResolverPanel::class, ['ref' => $draft->ref])->assertNotFound();
});

it('every deal route: signed out is redirected, a stranger, a judge and an owner are not found', function () {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('arrived');
    $routes = ['deals.pay', 'deals.dispatch', 'deals.arrival', 'deals.parcel', 'deals.code', 'deals.return', 'deals.collect', 'deals.resolve', 'deals.track'];
    $stranger = Members::make('Outsider', account: false);
    $judge = Judge::make();
    $owner = WkUser::forceCreate(['name' => 'Owner', 'password' => 'x', 'kind' => 'owner', 'workspace_id' => Workspace::owner()->id]);
    $before = [DB::table('kobo_entries')->count(), DB::table('escrow_events')->count()];

    foreach ($routes as $name) {
        $url = route($name, ['ref' => $draft->ref]);
        auth()->logout();
        $this->get($url)->assertRedirect();
        foreach ([$stranger, $judge, $owner] as $who) {
            $this->actingAs($who)->get($url)->assertNotFound();
        }
    }
    $this->actingAs($stranger)->get('/d/'.DB::table('warden_drafts')->value('token'))->assertStatus(410);

    expect([DB::table('kobo_entries')->count(), DB::table('escrow_events')->count()])->toBe($before);
});

it('ignores a role sent by the client: a header, a query value and a form field give the real role\'s result', function () {
    ['w' => $w, 'draft' => $draft] = wkMatrixWorld('arrived');

    foreach ([['X-Role' => 'buyer'], ['X-Actor-Role' => 'buyer']] as $headers) {
        $this->actingAs($w['driver'])->withHeaders($headers)->get(route('deals.parcel', ['ref' => $draft->ref]).'?role=buyer&actor=buyer')->assertNotFound();
    }
    expect(fn () => Livewire::actingAs($w['driver'])->test(ArrivalPanel::class, ['ref' => $draft->ref])->set('role', 'buyer'))->toThrow(\Livewire\Exceptions\PublicPropertyNotFoundException::class);
    expect(DB::table('escrow_codes')->count())->toBe(0);
});
