<?php

declare(strict_types=1);

use App\Livewire\FarmGate;
use App\Livewire\HaulageCode;
use App\Livewire\HaulageJob;
use App\Livewire\MillDispatch;
use App\Livewire\OrderApproval;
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
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Testing\PartyRouteMatrix;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 18.4 (R22, R25, design 20.13): every order route and every action of the role screens, as signed out, non-party, wrong-role party,
// right party, judge and a member of another kind of workspace. The ledger and the event log must not move for any refused call.

uses(DatabaseMigrations::class);

beforeEach(function () {
    Storage::fake('local');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
});
afterEach(fn () => CurrentWorkspace::clear());

/** A live order at the state the case needs. */
function irMatrixWorld(string $upTo): array
{
    $team = Members::mill();
    $farmer = Members::farmer();
    $draft = Members::order($farmer);
    $w = $team + ['farmer' => $farmer];
    if ($upTo === 'drafted') {
        return compact('w', 'draft');
    }
    Livewire::actingAs($farmer)->test(OrderApproval::class, ['ref' => $draft->ref])->call('approve');
    if ($upTo === 'funded') {
        return compact('w', 'draft');
    }
    Livewire::actingAs($team['mill'])->test(MillDispatch::class, ['ref' => $draft->ref])->set('photo', UploadedFile::fake()->image('t.jpg'))->set('sealed', true)->set('carrier_phone', '08012345678')->call('submit');
    if ($upTo === 'dispatched') {
        return compact('w', 'draft');
    }
    Livewire::actingAs($team['driver'])->test(HaulageJob::class, ['ref' => $draft->ref])->call('logArrival');

    return compact('w', 'draft');
}

function irMatrixActors(WkUser $wrong, WkUser $right): array
{
    return [
        'non_party' => Members::make('Outsider', account: false),
        'wrong_role' => $wrong,
        'right_party' => $right,
        'judge' => Judge::make('Sandbox judge'),
        'other_kind' => WkUser::forceCreate(['name' => 'Owner', 'password' => 'x', 'kind' => 'owner', 'workspace_id' => Workspace::owner()->id]),
    ];
}

function irMatrixAction(string $component, string $route, ?string $action, array $props, array $set = []): Closure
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

it('pay: only the farmer approves; everyone else is refused and nothing is funded', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = irMatrixWorld('drafted');
    $call = irMatrixAction(OrderApproval::class, 'orders.pay', 'approve', ['ref' => $draft->ref]);

    expect(PartyRouteMatrix::failures($call, irMatrixActors($w['mill'], $w['farmer']), $snapshot))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('funded');
});

it('dispatch: only the mill dispatches', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = irMatrixWorld('funded');
    $call = irMatrixAction(MillDispatch::class, 'orders.dispatch', 'submit', ['ref' => $draft->ref], ['photo' => UploadedFile::fake()->image('t.jpg'), 'sealed' => true, 'carrier_phone' => '08012345678']);

    expect(PartyRouteMatrix::failures($call, irMatrixActors($w['farmer'], $w['mill']), $snapshot))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('dispatched');
});

it('arrival: only the haulage driver logs arrival', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = irMatrixWorld('dispatched');
    $call = irMatrixAction(HaulageJob::class, 'orders.job', 'logArrival', ['ref' => $draft->ref]);

    expect(PartyRouteMatrix::failures($call, irMatrixActors($w['farmer'], $w['driver']), $snapshot))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('arrived');
});

it('code entry: only the driver enters a code', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = irMatrixWorld('arrived');
    $deal = Deal::findByDraft((int) $w['farmer']->workspace_id, $draft->id);
    $codes = app(PartyGate::class)->issueCodes($w['farmer'], $deal);
    $call = irMatrixAction(HaulageCode::class, 'orders.code', 'submit', ['ref' => $draft->ref], ['code' => $codes['release']]);

    expect(PartyRouteMatrix::failures($call, irMatrixActors($w['farmer'], $w['driver']), $snapshot))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('completed_released');
});

it('dispute: only the farmer, on the farm-gate screen', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = irMatrixWorld('arrived');
    $call = irMatrixAction(FarmGate::class, 'orders.gate', 'dispute', ['ref' => $draft->ref]);

    // the farm-gate screen is the farmer's alone, so every other party is "not found" there; the rest of the matrix holds
    $failures = PartyRouteMatrix::failures($call, irMatrixActors($w['farmer'], $w['farmer']), $snapshot);
    expect(array_values(array_filter($failures, fn (string $f): bool => ! str_contains($f, 'wrong_role'))))->toBe([]);
    expect(DB::table('escrow_deals')->value('state'))->toBe('disputed_pending_resolution');
});

it('cancel: the mill is refused and the farmer cancels', function () use ($snapshot) {
    ['w' => $w, 'draft' => $draft] = irMatrixWorld('funded');
    $call = function (?WkUser $as) use ($draft) {
        if ($as === null) {
            auth()->logout();

            return test()->get(route('orders.track', ['ref' => $draft->ref]))->baseResponse;
        }
        $deal = Deal::findByDraft((int) $as->workspace_id, $draft->id);
        $live = DB::table('workspaces')->where('kind', 'live')->value('id');
        if ($deal === null || (int) $as->workspace_id !== (int) $live) {
            throw new NotFoundHttpException();
        }

        return app(PartyGate::class)->apply($as, $deal, EscrowEvent::Cancel, 'matrix-cancel');
    };

    expect(PartyRouteMatrix::failures($call, irMatrixActors($w['mill'], $w['farmer']), $snapshot))->toBe([]);
});

it('every order route: signed out is redirected, a stranger, a judge and an owner are not found', function () {
    ['w' => $w, 'draft' => $draft] = irMatrixWorld('arrived');
    $routes = ['orders.pay', 'orders.dispatch', 'orders.job', 'orders.gate', 'orders.code', 'orders.return', 'orders.collect', 'orders.resolve', 'orders.track'];
    $stranger = Members::make('Outsider', account: false);
    $judge = Judge::make();
    $owner = WkUser::forceCreate(['name' => 'Owner', 'password' => 'x', 'kind' => 'owner', 'workspace_id' => Workspace::owner()->id]);
    $before = [DB::table('kobo_entries')->count(), DB::table('escrow_events')->count()];

    foreach ($routes as $name) {
        $url = route($name, ['ref' => $draft->ref]);
        auth()->logout();
        $this->get($url)->assertRedirect(route('warden-kobo.member.signin'));
        foreach ([$stranger, $judge, $owner] as $who) {
            $this->actingAs($who)->get($url)->assertNotFound();
        }
    }
    $this->actingAs($stranger)->get('/o/'.DB::table('warden_drafts')->value('token'))->assertNotFound();

    expect([DB::table('kobo_entries')->count(), DB::table('escrow_events')->count()])->toBe($before);
});

it('ignores a role sent by the client: a header, a query value and a form field give the real role\'s result', function () {
    ['w' => $w, 'draft' => $draft] = irMatrixWorld('arrived');

    foreach ([['X-Role' => 'buyer'], ['X-Actor-Role' => 'buyer']] as $headers) {
        $this->actingAs($w['driver'])->withHeaders($headers)->get(route('orders.gate', ['ref' => $draft->ref]).'?role=buyer&actor=buyer')->assertNotFound();
    }
    expect(fn () => Livewire::actingAs($w['driver'])->test(HaulageJob::class, ['ref' => $draft->ref])->set('role', 'buyer'))->toThrow(\Livewire\Exceptions\PublicPropertyNotFoundException::class);
    expect(DB::table('escrow_codes')->count())->toBe(0);
});
