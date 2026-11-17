<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use WardenKobo\Auth\WkUser;
use WardenKobo\Livewire\ConnectAi;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 12A.5 (R20.20, R20.13, R19.5, R20.24, R20.25): the "Connect your own AI" drawer: the token is shown once, never held in
// Livewire state, and the copy blocks never contain it.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    config()->set('warden-kobo.connect', ['path' => '/mcp/test', 'ability' => 'mcp:test-agent', 'server' => 'test-server', 'note' => 'Your AI cannot approve, even with the link.']);
});
afterEach(fn () => CurrentWorkspace::clear());

function wkConnectUser(): WkUser
{
    $ws = Workspace::create(['name' => 'Ada']);

    return WkUser::create(['name' => 'Ada', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
}

it('generate issues a token, hands the plain text to the browser once and keeps it out of Livewire state', function () {
    $user = wkConnectUser();

    $c = Livewire::actingAs($user)->test(ConnectAi::class)->set('name', 'My Kiro')->call('generate');

    $c->assertDispatched('wk-token-issued');
    $plain = (string) data_get($c->effects, 'dispatches.0.params.token');
    expect($plain)->toMatch('/^\d+\|[A-Za-z0-9]{20,}$/')
        ->and(DB::table('personal_access_tokens')->where('name', 'My Kiro')->count())->toBe(1)
        ->and(json_encode($c->snapshot))->not->toContain(explode('|', $plain, 2)[1])
        ->and($c->html())->not->toContain(explode('|', $plain, 2)[1]);
    $c->assertSee('Expires')->assertSee('2099');
});

it('regenerate revokes the old token at once and leaves exactly one live token', function () {
    $user = wkConnectUser();
    $c = Livewire::actingAs($user)->test(ConnectAi::class)->call('generate');
    $old = (string) data_get($c->effects, 'dispatches.0.params.token');

    $c->call('regenerate');
    $new = (string) data_get($c->effects, 'dispatches.0.params.token');

    expect($new)->not->toBe($old)->and(DB::table('personal_access_tokens')->count())->toBe(1)
        ->and(DB::table('personal_access_tokens')->value('id'))->toBe((int) explode('|', $new)[0]);
});

it('shows the endpoint, the three copy blocks with the WK_MCP_TOKEN variable, and the app\'s honesty note, and never a literal token', function () {
    $user = wkConnectUser();
    $c = Livewire::actingAs($user)->test(ConnectAi::class)->call('generate');
    $plain = (string) data_get($c->effects, 'dispatches.0.params.token');

    $c->assertSee('/mcp/test')->assertSee('Kiro')->assertSee('Claude Code')->assertSee('Any MCP client')->assertSee('WK_MCP_TOKEN')
        ->assertSee('Your AI cannot approve, even with the link.')->assertSee('Your AI can draft. Only you can approve. Only Warden can pay.');
    expect($c->html())->not->toContain($plain)->and($c->html())->not->toContain(explode('|', $plain, 2)[1]);
});

// Review finding (steering, 17 Nov 2026): pressing "Generate token" twice left two live tokens; the drawer keeps one live
// token per person, so a second Generate replaces the first exactly as Regenerate does.
it('keeps one live token when Generate is pressed twice', function () {
    $user = wkConnectUser();

    $c = Livewire::actingAs($user)->test(ConnectAi::class)->set('name', 'My Kiro')->call('generate');
    $first = (int) DB::table('personal_access_tokens')->value('id');
    $c->call('generate');

    expect(DB::table('personal_access_tokens')->where('tokenable_id', $user->id)->count())->toBe(1)
        ->and(DB::table('personal_access_tokens')->where('id', $first)->exists())->toBeFalse();
});
