<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Models\DealRecord;
use WardenKobo\Models\DraftRecord;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 6.2 (advance affects only that workspace's clock), 8.1 (model, scope, owner), 8.2 (isolation). R9.4, R16.1.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

function wkMakeWorkspace(string $name = 'w'): Workspace
{
    return Workspace::create(['name' => $name]);
}

it('advances only its own clock by 24, 48 or 72 hours', function (int $hours) {
    $a = wkMakeWorkspace('a');
    $b = wkMakeWorkspace('b');
    $base = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));

    $a->advance($hours);

    expect($a->clock($base)->now()->equalTo($base->now()->addHours($hours)))->toBeTrue()
        ->and($b->fresh()->clock($base)->now()->equalTo($base->now()))->toBeTrue()
        ->and($a->fresh()->clock_offset_seconds)->toBe($hours * 3600);
})->with([24, 48, 72]);

it('accumulates advances and refuses any other amount', function () {
    $w = wkMakeWorkspace();
    $w->advance(24);
    $w->advance(48);

    expect($w->fresh()->clock_offset_seconds)->toBe(72 * 3600);
    expect(fn () => $w->advance(5))->toThrow(InvalidArgumentException::class);
    expect(fn () => $w->advance(0))->toThrow(InvalidArgumentException::class);
    expect($w->fresh()->clock_offset_seconds)->toBe(72 * 3600);
});

it('has one owner workspace, created once', function () {
    $first = Workspace::owner();
    $second = Workspace::owner();

    expect($second->id)->toBe($first->id)->and($first->is_owner)->toBeTrue()
        ->and(Workspace::where('is_owner', true)->count())->toBe(1);
});

it('scopes workspace-owned models to the current workspace and fails closed with none', function () {
    $a = wkMakeWorkspace('a');
    $b = wkMakeWorkspace('b');
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $da = (new Warden($a->id, $clock))->draft(['total_minor' => 100], 'p');
    $db = (new Warden($b->id, $clock))->draft(['total_minor' => 200], 'p');

    expect(DraftRecord::count())->toBe(0);

    CurrentWorkspace::set($a->id);
    expect(DraftRecord::count())->toBe(1)
        ->and(DraftRecord::where('token', $db->token)->first())->toBeNull()
        ->and(DraftRecord::where('token', $da->token)->first())->not->toBeNull();

    CurrentWorkspace::set($b->id);
    expect(DraftRecord::where('token', $da->token)->first())->toBeNull();
});

it('keeps two workspaces apart: deals, actions and clocks', function () {
    $a = wkMakeWorkspace('a');
    $b = wkMakeWorkspace('b');
    $clock = new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'));
    $wa = new Warden($a->id, $clock);
    $draft = $wa->draft(['total_minor' => 1_000_000], 'p');
    $deal = $wa->approve($draft, $draft->payloadHash, 'x');

    // b cannot act on a's deal
    expect(fn () => (new Escrow($b->id, $clock))->apply($deal->id, EscrowEvent::Dispatch, 'seller', 'k'))->toThrow(RuntimeException::class);
    expect(DealRecord::query()->count())->toBe(0);
    CurrentWorkspace::set($b->id);
    expect(DealRecord::find($deal->id))->toBeNull();
    CurrentWorkspace::set($a->id);
    expect(DealRecord::find($deal->id))->not->toBeNull();

    // advancing a never moves b
    $a->advance(72);
    expect($b->fresh()->clock_offset_seconds)->toBe(0);
});

it('WorkspaceContext falls back to the signed-in user\'s own workspace when no middleware set one (Livewire updates over real HTTP)', function () {
    $ws = Workspace::create(['name' => 'Ada']);
    $user = \WardenKobo\Auth\WkUser::create(['name' => 'Ada', 'password' => \Illuminate\Support\Facades\Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
    \WardenKobo\Workspace\CurrentWorkspace::clear();

    expect(fn () => \WardenKobo\Workspace\WorkspaceContext::id())->toThrow(RuntimeException::class);
    test()->actingAs($user);

    expect(\WardenKobo\Workspace\WorkspaceContext::id())->toBe((int) $ws->id);
});
