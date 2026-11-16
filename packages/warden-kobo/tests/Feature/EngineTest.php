<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Route;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Http\Middleware\WorkspaceFromSession;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;

// The app-facing entry (10.1): Warden and Escrow for the current workspace on its own clock, with the app's resolver.

uses(DatabaseMigrations::class);

afterEach(fn () => CurrentWorkspace::clear());

it('builds Warden and Escrow for the current workspace on that workspace\'s clock', function () {
    $w = Workspace::create(['name' => 'w']);
    $w->advance(24);
    app()->instance(Engine::BASE_CLOCK, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
    app()->instance(PayoutAccountResolver::class, new ArrayPayoutAccountResolver());
    CurrentWorkspace::set($w->id);

    $engine = app(Engine::class);

    expect($engine->workspaceId())->toBe($w->id)
        ->and($engine->clock()->now()->toIso8601String())->toBe('2026-11-16T12:00:00+00:00');
    $draft = $engine->warden()->draft(['total_minor' => 100], 'p');
    expect($draft->workspaceId)->toBe($w->id);
    expect($engine->escrow())->toBeInstanceOf(\WardenKobo\Escrow\Escrow::class);
});

it('refuses to build without a current workspace', function () {
    app(Engine::class)->warden();
})->throws(RuntimeException::class);

it('WorkspaceFromSession sets the signed-in user\'s workspace for the request and clears it after', function () {
    $w = Workspace::create(['name' => 'w']);
    $user = WkUser::create(['name' => 'j', 'password' => 'x', 'kind' => 'judge', 'workspace_id' => $w->id]);
    Route::middleware(['web', WorkspaceFromSession::class])->get('/_ws', fn () => (string) CurrentWorkspace::id());

    $this->actingAs($user)->get('/_ws')->assertOk()->assertSee((string) $w->id);
    expect(CurrentWorkspace::id())->toBeNull();
});

it('WorkspaceFromSession sends a guest to the judge sign-in', function () {
    Route::middleware(['web', WorkspaceFromSession::class])->get('/_ws2', fn () => 'x');

    $this->get('/_ws2')->assertRedirect(route('warden-kobo.judge.login'));
});
