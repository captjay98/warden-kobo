<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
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

    Livewire\Livewire::actingAs($judge)->test(WardenKobo\Livewire\Console::class)->call('chooseRole', 'buyer')->assertSee('Count the bags first');
});

it('the agent tab hosts the chat, with the agent off message when there is no key', function () {
    config()->set('inputrun.agent.api_key', '');
    $judge = Judge::make();

    // The agent tab is the first tab, so a plain page load shows the chat.
    $this->actingAs($judge)->get('/console')->assertOk()->assertSee('Buy feed')->assertSee('No AI key is configured on this server, so the agent is off.');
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
