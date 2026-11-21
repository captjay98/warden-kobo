<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\CodeEntry;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\InvalidCodeException;
use WardenKobo\Livewire\CodeReveal;
use WardenKobo\Livewire\ConsoleState;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 9A.10 (R19.5, R7.4, design 18.6): reveal mechanics, ConsoleState event, wkCodes store.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    app('translator')->addNamespace('wkfixture', dirname(__DIR__).'/Fixtures/lang');
});

afterEach(fn () => CurrentWorkspace::clear());

/** @return array{ws:Workspace, id:int, escrow:Escrow, entry:CodeEntry} */
function wkRevealDeal(): array
{
    $ws = Workspace::create(['name' => 'w']);
    CurrentWorkspace::set($ws->id);
    $clock = $ws->clock(new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
    app()->instance('wk.clock', $clock);
    $warden = new Warden($ws->id, $clock);
    $draft = $warden->draft(['total_minor' => 1_550_000, 'item' => ['amount_minor' => 1_500_000], 'carrier_fee_minor' => 50_000], 'p');
    $deal = $warden->approve($draft, $draft->payloadHash, 'a');
    $escrow = new Escrow($ws->id, $clock, new ArrayPayoutAccountResolver());
    $escrow->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'd');
    $escrow->apply($deal->id, EscrowEvent::Arrive, 'carrier', 'a');

    return ['ws' => $ws, 'id' => $deal->id, 'escrow' => $escrow, 'entry' => new CodeEntry($ws->id, $clock, $escrow)];
}

it('reveal issues the pair and dispatches codes-revealed with the plaintext, which is in no Livewire state', function () {
    $t = wkRevealDeal();

    $c = Livewire::test(CodeReveal::class, ['dealId' => $t['id']])->call('reveal');

    $c->assertDispatched('codes-revealed');
    $payload = collect($c->effects['dispatches'] ?? [])->firstWhere('name', 'codes-revealed')['params'];
    expect($payload['release'])->toMatch('/^\d{4}$/')->and($payload['reject'])->toMatch('/^\d{4}$/')->and($payload['dealId'])->toBe($t['id']);

    $snapshot = json_encode($c->snapshot);
    expect($snapshot)->not->toContain('"'.$payload['release'].'"')->not->toContain('"'.$payload['reject'].'"');
    $html = $c->html();
    expect($html)->not->toContain($payload['release'])->not->toContain($payload['reject']);
    $c->call('$refresh');
    expect(json_encode($c->snapshot))->not->toContain('"'.$payload['release'].'"');
});

it('after a reload only "Get new codes" is offered, never the reveal', function () {
    $t = wkRevealDeal();
    Livewire::test(CodeReveal::class, ['dealId' => $t['id']])->call('reveal');

    $reloaded = Livewire::test(CodeReveal::class, ['dealId' => $t['id']]);

    $reloaded->assertSee('Get new codes')->assertDontSee('Show my codes');
    $fresh = wkRevealDeal();
    Livewire::test(CodeReveal::class, ['dealId' => $fresh['id']])->assertSee('Show my codes')->assertDontSee('Get new codes');
});

it('reveal refuses to issue a second pair on the same page (that is what Get new codes is for)', function () {
    $t = wkRevealDeal();
    $c = Livewire::test(CodeReveal::class, ['dealId' => $t['id']])->call('reveal');
    $before = DB::table('escrow_codes')->count();

    $c->call('reveal');

    expect(DB::table('escrow_codes')->count())->toBe($before);
});

it('Get new codes revokes the old pair, refuses it, and dispatches the new one', function () {
    $t = wkRevealDeal();
    $first = Livewire::test(CodeReveal::class, ['dealId' => $t['id']])->call('reveal');
    $old = collect($first->effects['dispatches'])->firstWhere('name', 'codes-revealed')['params'];

    $second = Livewire::test(CodeReveal::class, ['dealId' => $t['id']])->call('getNewCodes');
    $new = collect($second->effects['dispatches'])->firstWhere('name', 'codes-revealed')['params'];

    expect(DB::table('escrow_codes')->where('deal_id', $t['id'])->whereNotNull('revoked_at')->count())->toBe(2);
    if (! in_array($old['release'], [$new['release'], $new['reject']], true)) {
        expect(fn () => $t['entry']->enter($t['id'], $old['release'], 'old'))->toThrow(InvalidCodeException::class);
    }
    $t['entry']->enter($t['id'], $new['release'], 'new');
    expect(DB::table('escrow_deals')->where('id', $t['id'])->value('state'))->toBe('completed_released');
});

it('the code reveal view leaves the inspect line to the app screen, and "Get new codes" is a secondary button', function () {
    $t = wkRevealDeal();

    $c = Livewire::test(CodeReveal::class, ['dealId' => $t['id']])->assertDontSee('Inspect the goods')->assertSeeHtml('class="wk-button" wire:click="reveal"');
    $c->call('reveal')->assertSeeHtml('class="wk-button wk-button--secondary" wire:click="getNewCodes"')->assertSee('Get new codes (the old ones stop working)');
});

it('ConsoleState dispatches deal-state-changed only when the state differs from the last render', function () {
    $t = wkRevealDeal();
    $c = Livewire::test(ConsoleState::class, ['dealId' => $t['id']]);
    $c->assertDispatched('deal-state-changed', dealId: $t['id'], state: 'arrived');

    $c->call('refresh')->assertNotDispatched('deal-state-changed');

    $t['escrow']->apply($t['id'], EscrowEvent::Release, 'carrier', 'r');
    $c->call('refresh')->assertDispatched('deal-state-changed', dealId: $t['id'], state: 'completed_released');
    $c->call('refresh')->assertNotDispatched('deal-state-changed');
});

it('the wkCodes Alpine store keeps codes in memory only and clears off arrived', function () {
    $js = (string) file_get_contents(dirname(__DIR__, 2).'/resources/js/wk-codes.js');

    expect($js)->not->toContain('localStorage')->not->toContain('sessionStorage')->not->toContain('document.cookie')
        ->toContain('codes-revealed')->toContain('deal-state-changed')->toContain("Alpine.store('wkCodes'");
});

it('the wkCodes store behaves: set, replace on reissue, clear when the state leaves arrived', function () {
    if (shell_exec('command -v node') === null) {
        $this->markTestSkipped('node is not installed');
    }
    $script = dirname(__DIR__, 2).'/tests/Support/wk-codes-check.mjs';
    $out = shell_exec('node '.escapeshellarg($script).' 2>&1');

    expect(trim((string) $out))->toBe('ok');
});

it('B4: once the deal is disputed no code can act, so neither "Show my codes" nor "Get new codes" is offered', function () {
    $t = wkRevealDeal();
    $c = Livewire::test(CodeReveal::class, ['dealId' => $t['id']]);
    $c->assertSee('Show my codes');

    $t['escrow']->apply($t['id'], EscrowEvent::Dispute, 'buyer', 'dispute-1');

    $fresh = Livewire::test(CodeReveal::class, ['dealId' => $t['id']]);
    $fresh->assertDontSee('Show my codes')->assertDontSee('Get new codes');
    $c->call('$refresh')->assertDontSee('Show my codes');
});
