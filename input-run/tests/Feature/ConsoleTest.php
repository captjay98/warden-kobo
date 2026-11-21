<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use Tests\Support\Orders;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Workspace\CurrentWorkspace;

// 12.1 (R16.2, R16.3, R3.2): InputRun's console: its own role labels, the agent panel, and the same screens as the role pages.

uses(DatabaseMigrations::class);

beforeEach(fn () => config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32))));
afterEach(fn () => CurrentWorkspace::clear());

it('the console needs a signed-in judge and shows InputRun\'s role labels and the agent panel', function () {
    $this->get('/console')->assertRedirect(route('warden-kobo.judge.login'));

    $judge = Judge::make();
    $this->actingAs($judge)->get('/console')->assertOk()
        ->assertSee('AI Buying Agent')->assertSee('Farmer')->assertSee('Feed Mill')->assertSee('Haulage Truck Driver')->assertSee('Platform Arbiter')
        ->assertSee('Warden inspector')->assertSee('Ledger tape')->assertSee('Deal state');
});

it('shows the role\'s own screen and the tape and inspector of a funded order', function () {
    $judge = Judge::make();
    $f = Orders::funded($judge);

    $this->actingAs($judge)->get('/console')->assertOk()->assertSee($f['draft']->payloadHash)->assertSee('18,700,000 kobo');
    Orders::walk($f['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);

    Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->assertSet('role', 'buyer')->assertSee('Count the bags first');   // a deal exists, so the console opens on the farmer's tab (in-app review 5)
});

it('the agent tab hosts the chat, with the agent off message when there is no key', function () {
    config()->set('inputrun.agent.api_key', '');
    $judge = Judge::make();

    // The agent tab is the first tab, so a plain page load shows the chat.
    $this->actingAs($judge)->get('/console')->assertOk()->assertSee('Buy feed')->assertSee('No AI model is available on this server, so the agent is off.');
});

it('has the same landmark regions as the other app, in the same order', function () {
    $judge = Judge::make();

    $html = $this->actingAs($judge)->get('/console')->getContent();
    $positions = array_map(fn (string $id) => strpos($html, 'id="'.$id.'"'), ['wk-role-view', 'wk-deal-state', 'wk-inspector', 'wk-ledger-tape', 'wk-drawer-bar']);

    expect($positions)->each->not->toBeFalse();
    $sorted = $positions;
    sort($sorted);
    expect($positions)->toBe($sorted);
});

// Judge first run: a "Start here" panel with three plain steps and a New order link to the chat screen (wording from lang).
it('shows a Start here panel with three steps and a New order link', function () {
    $judge = Judge::make();

    $html = $this->actingAs($judge)->get('/console')->assertOk()->assertSee('Start here')
        ->assertSee('Play each role')->assertSee('Move the order along')->assertSee('Time Machine and Break It')->getContent();

    expect($html)->toContain('href="'.route('chat').'"')->and($html)->toContain('New order');
    expect(substr_count($html, 'wk-console__start-step'))->toBe(3);
});

it('keeps a New order link on the empty console too', function () {
    config()->set('warden-kobo.judge.max_live_deals', 0);
    $judge = Judge::make('Zed');

    $this->actingAs($judge)->get('/console')->assertOk()->assertSee('No deal yet')->assertSee('href="'.route('chat').'"', false);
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
    Orders::funded($judge);

    $html = Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->html();

    expect($html)->toContain('Show the 3 steps')->and($html)->not->toContain('Show steps');
});

// Live-check defect: the newest order has no deal (draft cancelled or expired), and the whole console 404'd.
it('renders the console when the newest order was cancelled, and says so with a New order link', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $draft = Orders::draft();
    app(WardenKobo\Workspace\Engine::class)->warden()->cancelDraft($draft, (string) $draft->payload['parties']['approver'], 'cancel:'.$draft->id, null, 'approver');

    foreach (['buyer', 'seller'] as $role) {
        $html = Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->call('chooseRole', $role)->html();
        expect($html)->toContain('This order was cancelled')->and($html)->toContain('New order');
    }
    $this->actingAs($judge)->get('/console')->assertOk()->assertSee('New order');
});

it('renders the console when the newest order draft expired, and says so with a New order link', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    Orders::draft();
    WardenKobo\Workspace\Workspace::findOrFail($judge->workspace_id)->advance(48);

    foreach (['buyer', 'seller'] as $role) {
        $html = Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->call('chooseRole', $role)->html();
        expect($html)->toContain('This draft expired')->and($html)->toContain('New order');
    }
    $this->actingAs($judge)->get('/console')->assertOk()->assertSee('This draft expired');
});

it('opens on the newest order that has a deal when a later draft was cancelled', function () {
    $judge = Judge::make();
    $f = Orders::funded($judge);
    $draft = Orders::draft(5);
    app(WardenKobo\Workspace\Engine::class)->warden()->cancelDraft($draft, (string) $draft->payload['parties']['approver'], 'cancel:'.$draft->id, null, 'approver');

    $this->actingAs($judge)->get('/console')->assertOk()->assertSee($f['draft']->payloadHash);
});
