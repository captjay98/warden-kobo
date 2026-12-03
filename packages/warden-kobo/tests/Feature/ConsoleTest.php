<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Livewire\Console;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Tests\Support\Console\RolePane;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 12.1, 12.2 (R16.2 to R16.5, R16.7, R19.6b): the judge console: role switcher, tape, inspector, deal state, drawers.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    view()->addNamespace('wk-test', dirname(__DIR__).'/Support/views');
    Livewire::component('wk-test-role-pane', RolePane::class);
    config()->set('warden-kobo.console.roles', [
        ['key' => 'buyer', 'label' => 'Farmer', 'screens' => ['funded' => ['wk-test-role-pane', 'ref']], 'default' => ['wk-test-role-pane', 'ref']],
        ['key' => 'seller', 'label' => 'Feed Mill', 'screens' => ['funded' => ['wk-test-role-pane', 'ref']], 'default' => ['wk-test-role-pane', 'ref']],
    ]);
});
afterEach(fn () => CurrentWorkspace::clear());

/** @return array{user: WkUser, ws: Workspace, ref: string, deal: int} */
function wkConsoleWorld(bool $arrived = false): array
{
    $ws = Workspace::create(['name' => 'Ada']);
    CurrentWorkspace::set($ws->id);
    $user = WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
    $clock = $ws->clock(new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
    app()->instance('wk.clock', $clock);
    $warden = new Warden($ws->id, $clock);
    $draft = $warden->draft(['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    if ($arrived) {
        $escrow = new Escrow($ws->id, $clock, new ArrayPayoutAccountResolver());
        $escrow->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'd');
        $escrow->apply($deal->id, EscrowEvent::Arrive, 'carrier', 'a');
        DB::table('sms_messages')->insert(['workspace_id' => $ws->id, 'deal_id' => $deal->id, 'to_role' => 'buyer', 'body' => 'Your parcel arrived.', 'queued_at' => '2026-11-15T12:00:00Z']);
    }

    return ['user' => $user, 'ws' => $ws, 'ref' => (string) $draft->ref, 'deal' => $deal->id];
}

it('shows the role switcher with the app labels, the role screen for the chosen deal and role', function () {
    $w = wkConsoleWorld();

    $c = Livewire::actingAs($w['user'])->test(Console::class);

    $c->assertSee('Farmer')->assertSee('Feed Mill')->assertSee('role pane for '.$w['ref'])
        ->assertSeeHtml('wire:poll.2s');
    $c->call('chooseRole', 'seller')->assertSet('role', 'seller');
});

it('the ledger tape shows kobo, the inspector shows the full hash, the state shows its deadline', function () {
    $w = wkConsoleWorld();
    $hash = DB::table('warden_drafts')->value('payload_hash');

    $c = Livewire::actingAs($w['user'])->test(Console::class);

    $c->assertSee('kobo')->assertSee($hash)->assertSee('funded')->assertSee('Payload unchanged')->assertSee('Deadline (dispatch)');
});

it('a deal with no money moved shows an empty tape and "No deal yet" before anything is drafted', function () {
    $ws = Workspace::create(['name' => 'Empty']);
    CurrentWorkspace::set($ws->id);
    $user = WkUser::create(['name' => 'Empty', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);

    Livewire::actingAs($user)->test(Console::class)->assertSee('No deal yet');
});

it('links the judge from the console to the shared ops panel', function () {
    $ws = Workspace::create(['name' => 'Ops']);
    CurrentWorkspace::set($ws->id);
    $user = WkUser::create(['name' => 'Ops', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);

    Livewire::actingAs($user)->test(Console::class)->assertSee('href="'.route('warden-kobo.ops.overview').'"', false)->assertSee('Ops panel');
});

it('the Time Machine adds 24, 48 or 72 hours and refuses anything else', function () {
    $w = wkConsoleWorld();

    $c = Livewire::actingAs($w['user'])->test(Console::class)->call('advance', 24);
    expect((int) DB::table('workspaces')->where('id', $w['ws']->id)->value('clock_offset_seconds'))->toBe(86_400);
    $c->call('advance', 48);
    expect((int) DB::table('workspaces')->where('id', $w['ws']->id)->value('clock_offset_seconds'))->toBe(86_400 + 172_800);
    $c->call('advance', 5)->assertSee('24, 48 or 72');
    expect((int) DB::table('workspaces')->where('id', $w['ws']->id)->value('clock_offset_seconds'))->toBe(86_400 + 172_800);
});

it('opening the SMS inbox delivers the deal\'s messages; the inbox never shows a code', function () {
    $w = wkConsoleWorld(true);

    $c = Livewire::actingAs($w['user'])->test(Console::class)->call('openSms');

    $c->assertSee('Your parcel arrived.');
    expect(DB::table('sms_messages')->whereNull('delivered_at')->count())->toBe(0);
    expect($c->html())->not->toMatch('/(?<!\d)\d{4}(?!\d)\s*(?:is your|code)/i');
});

it('the currency toggle flips the display state and the label says it is a fixed display rate', function () {
    $w = wkConsoleWorld();

    $c = Livewire::actingAs($w['user'])->test(Console::class)->call('toggleUsd');

    $c->assertSee('Fixed display rate: ₦1,400 = $1');
    expect(session('wk.show_usd'))->toBeTrue();
});

it('shows the deal total in naira, and the fixed-rate dollar line on the console only after the toggle', function () {
    $w = wkConsoleWorld();

    $c = Livewire::actingAs($w['user'])->test(Console::class);
    $c->assertSee('Deal total')->assertSee('₦15,500')->assertDontSee('$11.07');

    $c->call('toggleUsd')->assertSee('$11.07')->assertSee('Fixed display rate: ₦1,400 = $1');
    $c->call('toggleUsd')->assertDontSee('$11.07');
});

it('puts the dollar line beside each ledger tape amount when the toggle is on', function () {
    $w = wkConsoleWorld(true);

    $c = Livewire::actingAs($w['user'])->test(Console::class);
    $off = $c->html();
    $c->call('toggleUsd');

    expect(substr_count($off, 'wk-money__usd'))->toBe(0)->and(substr_count($c->html(), 'wk-money__usd'))->toBeGreaterThan(1);
});

// Judge first run: the Start here panel is neutral; its wording and route come from the app (lang and config).
it('renders the Start here panel and New deal link only when the app supplies a route and wording', function () {
    $world = wkConsoleWorld();
    Route::get('/wk-test-new', fn () => 'new')->name('wk-test.new');

    $without = Livewire::actingAs($world['user'])->test(Console::class)->html();
    expect($without)->not->toContain('wk-console__start');

    config()->set('warden-kobo.console.new_deal_route', 'wk-test.new');
    app('translator')->addLines([
        'console.start.title' => 'Begin', 'console.start.new_deal' => 'Open one',
        'console.start.steps' => ['One', 'Two', 'Three'],
    ], 'en');
    $with = Livewire::actingAs($world['user'])->test(Console::class)->html();

    expect($with)->toContain('Begin')->and($with)->toContain('href="'.route('wk-test.new').'"')->and($with)->toContain('Open one')
        ->and(substr_count($with, 'wk-console__start-step'))->toBe(3);
});

// In-app review 10(e): the resolver tab on a deal that is not disputed said "not waiting for a decision" and led nowhere.
// It now says what puts a deal in front of the resolver, and names the Time Machine.
it('shows a way forward, not a dead end, on the resolver tab of a deal that is not disputed', function () {
    config()->set('warden-kobo.console.roles', [
        ['key' => 'buyer', 'label' => 'Farmer', 'screens' => ['funded' => ['wk-test-role-pane', 'ref']], 'default' => ['wk-test-role-pane', 'ref']],
        ['key' => 'resolver', 'label' => 'Arbiter', 'screens' => [], 'default' => ['wk-test-role-pane', 'ref']],
    ]);
    $w = wkConsoleWorld();

    Livewire::actingAs($w['user'])->test(Console::class)->call('chooseRole', 'resolver')
        ->assertSee('Nothing to decide yet')->assertSee('Time Machine')->assertDontSee('role pane for');
});

// In-app review 5: the console opened on the first tab (an empty form) while Deal state said the order was funded. An app can name the
// role that opens once a deal exists; with no deal the first tab still opens.
it('opens on the configured default role once a deal exists, and on the first tab before that', function () {
    config()->set('warden-kobo.console.default_role', 'seller');
    $ws = Workspace::create(['name' => 'Empty']);
    CurrentWorkspace::set($ws->id);
    $user = WkUser::create(['name' => 'Empty', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
    expect(Livewire::actingAs($user)->test(Console::class)->get('role'))->toBe('buyer');

    $w = wkConsoleWorld();
    expect(Livewire::actingAs($w['user'])->test(Console::class)->get('role'))->toBe('seller');
});

it('B3: the ledger tape stays open across re-renders until the user closes it', function () {
    $w = wkConsoleWorld();
    $c = Livewire::actingAs($w['user'])->test(Console::class);
    $c->assertDontSeeHtml('<details class="wk-console__disclosure" open')->assertSeeHtml('x-on:toggle');

    $c->set('tapeOpen', true)->assertSeeHtml('<details class="wk-console__disclosure" open');
    $c->call('$refresh')->assertSeeHtml('<details class="wk-console__disclosure" open'); // the 2s poll is a re-render
    $c->set('tapeOpen', false)->assertDontSeeHtml('<details class="wk-console__disclosure" open');
});
