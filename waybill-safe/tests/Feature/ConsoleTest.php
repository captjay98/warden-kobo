<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Deals;
use Tests\Support\Judge;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Workspace\CurrentWorkspace;

// 12.1 (R16.2, R16.3, R3.2): WaybillSafe's console: its own role labels and the same screens the role pages use.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

it('the console needs a signed-in judge and shows the app\'s role labels', function () {
    $this->get('/console')->assertRedirect(route('warden-kobo.judge.login'));

    $judge = Judge::make();
    $this->actingAs($judge)->get('/console')->assertOk()
        ->assertSee(\App\Support\RoleLabel::for('seller'))->assertSee('Buyer')->assertSee('Motor Park Driver')->assertSee('Origin Motor Park')->assertSee('Platform Dispute Resolver')
        ->assertSee('Warden inspector')->assertSee('Ledger tape')->assertSee('Deal state');
});

it('shows the role\'s own screen for the deal\'s state, and the tape and inspector of a funded deal', function () {
    $judge = Judge::make();
    $d = Deals::funded($judge);

    $this->actingAs($judge)->get('/console')->assertOk()
        ->assertSee('Hand it to the driver')           // the vendor's dispatch screen while the deal is funded
        ->assertSee($d['draft']->payloadHash)          // the inspector prints the full hash
        ->assertSee('15,500,000 kobo');                // the tape is in kobo
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);

    Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->call('chooseRole', 'buyer')->assertSee('Open the carton first');
});

it('no role view prints a ledger figure in kobo (R19.6)', function () {
    $judge = Judge::make();
    Deals::funded($judge);

    $html = Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->html();
    $roleView = explode('id="wk-deal-state"', explode('id="wk-role-view"', $html)[1])[0];

    expect($roleView)->not->toContain('kobo');
});

it('the console has the same landmark regions as the other app, in the same order', function () {
    $judge = Judge::make();

    $html = $this->actingAs($judge)->get('/console')->getContent();
    $order = ['wk-role-view', 'wk-deal-state', 'wk-inspector', 'wk-ledger-tape', 'wk-drawer-bar'];
    $positions = array_map(fn (string $id) => strpos($html, 'id="'.$id.'"'), $order);

    expect($positions)->each->not->toBeFalse();
    $sorted = $positions;
    sort($sorted);
    expect($positions)->toBe($sorted);
});

// Judge first run: a "Start here" panel with three plain steps and a New deal link to the create screen (wording from lang).
it('shows a Start here panel with three steps and a New deal link', function () {
    $judge = Judge::make();

    $html = $this->actingAs($judge)->get('/console')->assertOk()->assertSee('Start here')
        ->assertSee('Play each role')->assertSee('Move the deal along')->assertSee('Time Machine and Break It')->getContent();

    expect($html)->toContain('href="'.route('deals.create').'"')->and($html)->toContain('New deal');
    expect(substr_count($html, 'wk-console__start-step'))->toBe(3);
});

it('keeps a New deal link on the empty console too', function () {
    config()->set('warden-kobo.judge.max_live_deals', 0);
    $judge = Judge::make('Zed');

    $this->actingAs($judge)->get('/console')->assertOk()->assertSee('No deal yet')->assertSee('href="'.route('deals.create').'"', false);
});

// Gate 12A.4 / walkthrough 14.3 defect: the "Start here" steps told the judge the driver dispatches, but dispatch is the
// seller's event (TransitionTable: dispatch => seller; V4 sits on the vendor tab). The step must name the role that acts.
it('names the seller as the one who dispatches in the console steps', function () {
    $step = (string) trans('console.start.steps')[1];

    expect($step)->not->toMatch('/'.preg_quote(\App\Support\RoleLabel::for('carrier'), '/').' dispatches|Driver dispatches/i')
        ->and($step)->toContain('Vendor');
});

// Gate 12A.4 / walkthrough 14.3 defect: "Start here" step 1 lists the tabs to play; it named a tab that does not exist or
// left one out. Every console tab label appears in it, and no other role label does.
it('names exactly the console tabs in the first Start here step', function () {
    $step = (string) trans('console.start.steps')[0];
    $tabs = array_column((array) config('warden-kobo.console.roles'), 'label');

    foreach ($tabs as $label) {
        expect($step)->toContain($label);
    }
    foreach (array_column((array) config('roles'), 'label') as $label) {
        if (! in_array($label, $tabs, true)) {
            expect($step)->not->toContain((string) $label);
        }
    }
    expect($step)->not->toContain('two parks');
});

// Review defect 5: once a deal existed, the three first steps were folded away behind "Show steps". The button now says what it reveals.
it('names the three steps on the button that opens them', function () {
    $judge = Judge::make();
    Tests\Support\Deals::funded($judge);

    $html = Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->html();

    expect($html)->toContain('Show the 3 steps')->and($html)->not->toContain('Show steps');
});

// Same pattern as InputRun: a newest draft with no deal (cancelled or expired) must not 404 the console.
function wsOpenDraft(): WardenKobo\Warden\Draft
{
    return app(App\Deals\DealDrafting::class)->draft(['item' => 'HP EliteBook 840 G8', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], WardenKobo\Mcp\Context\DraftOrigin::App);
}

it('renders the console when the newest deal was cancelled, and says so with a New deal link', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $draft = wsOpenDraft();
    app(WardenKobo\Workspace\Engine::class)->warden()->cancelDraft($draft, (string) $draft->payload['parties']['approver'], 'cancel:'.$draft->id, null, 'approver');

    foreach (['buyer', 'seller'] as $role) {
        $html = Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->call('chooseRole', $role)->html();
        expect($html)->toContain('This deal was cancelled')->and($html)->toContain('New deal');
    }
    $this->actingAs($judge)->get('/console')->assertOk()->assertSee('New deal');
});

it('renders the console when the newest draft expired, and says so with a New deal link', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    wsOpenDraft();
    WardenKobo\Workspace\Workspace::findOrFail($judge->workspace_id)->advance(48);

    foreach (['buyer', 'seller'] as $role) {
        $html = Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->call('chooseRole', $role)->html();
        expect($html)->toContain('This draft expired')->and($html)->toContain('New deal');
    }
    $this->actingAs($judge)->get('/console')->assertOk()->assertSee('This draft expired');
});
