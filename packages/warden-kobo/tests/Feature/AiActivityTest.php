<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Mcp\Facades\Mcp;
use Livewire\Livewire;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Livewire\AiActivity;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Http\Pipeline;
use WardenKobo\Tests\Support\Mcp\CanaryTool;
use WardenKobo\Tests\Support\Mcp\EchoServer;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 12A.6 (R20.20, R19.11): the "AI activity" feed reads mcp_calls of this workspace where origin = mcp, newest 50, every row with
// an icon and a text label for its outcome and a one-line redacted summary of the arguments.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(fn () => CurrentWorkspace::clear());

function wkActivityUser(string $name = 'Ada'): WkUser
{
    $ws = Workspace::create(['name' => $name]);

    return WkUser::create(['name' => $name, 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
}

function wkActivityCall(WkUser $u, array $args, string $label = 'My Kiro', DraftOrigin $origin = DraftOrigin::Mcp): void
{
    (new CanaryTool())->invoke(new ToolContext((int) $u->workspace_id, $u->id, 1, 'mcp:test', $origin, $label, null, 'test'), $args);
}

it('shows a real call within one poll, with its client, tool, argument summary and an outcome icon and label', function () {
    $u = wkActivityUser();
    CurrentWorkspace::set((int) $u->workspace_id);
    $c = Livewire::actingAs($u)->test(AiActivity::class)->assertSee('No AI calls yet');

    wkActivityCall($u, ['note' => 'hello there']);
    $c->call('refresh')->assertSee('My Kiro')->assertSee('canary')->assertSee('note: hello there')->assertSee('Done')
        ->assertSeeHtml('wk-activity__row--ok')->assertSeeHtml('<use');
    expect($c->html())->toContain('1 call in the last minute');
});

it('shows the reason of a refused call: an unknown field is named', function () {
    $u = wkActivityUser();
    CurrentWorkspace::set((int) $u->workspace_id);
    wkActivityCall($u, ['payout_account' => 'x']);

    Livewire::actingAs($u)->test(AiActivity::class)->assertSee('Refused')->assertSee('payout_account')->assertSeeHtml('wk-activity__row--refused');
});

it('shows a refused call of a token with the wrong ability, because the token is known', function () {
    Mcp::web('/mcp/test', EchoServer::class)->middleware(Pipeline::for('mcp:test-agent'));
    $u = wkActivityUser();
    $t = ConnectionTokens::issue($u, 'Wrong Door', 'mcp:other-app')['plain'];
    $test = test();
    (new \WardenKobo\Mcp\Demo\Hostile\McpHttpClient('/mcp/test', $t, function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $r = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $r->getStatusCode(), 'headers' => [], 'body' => (string) $r->getContent()];
    }))->listTools();

    CurrentWorkspace::set((int) $u->workspace_id);
    Livewire::actingAs($u)->test(AiActivity::class)->assertSee('Wrong Door')->assertSee('Refused')->assertSee('cannot use this server');
    expect(DB::table('mcp_calls')->where('error_code', 'ability')->count())->toBe(1);
});

it('never shows another workspace\'s calls or the in-app agent\'s calls', function () {
    $a = wkActivityUser('Ada');
    $b = wkActivityUser('Bola');
    wkActivityCall($b, ['note' => 'bola secret note'], 'Bola AI');
    wkActivityCall($a, ['note' => 'agent note'], 'Buying agent', DraftOrigin::AppAgent);
    CurrentWorkspace::set((int) $a->workspace_id);

    Livewire::actingAs($a)->test(AiActivity::class)->assertDontSee('bola secret note')->assertDontSee('Bola AI')->assertDontSee('agent note')->assertSee('No AI calls yet');
});

it('escapes markup in a client label and an argument, and redacts secret-named arguments', function () {
    $u = wkActivityUser();
    CurrentWorkspace::set((int) $u->workspace_id);
    wkActivityCall($u, ['note' => '<img src=x onerror=alert(1)>', 'release_code' => '4813'], '<script>alert(1)</script>');

    $html = Livewire::actingAs($u)->test(AiActivity::class)->html();
    expect($html)->not->toContain('<script>alert(1)</script>')->and($html)->not->toContain('<img src=x')
        ->and($html)->toContain('&lt;script&gt;')->and($html)->not->toContain('4813');
});

it('lists the newest 50 only', function () {
    $u = wkActivityUser();
    CurrentWorkspace::set((int) $u->workspace_id);
    for ($i = 1; $i <= 55; $i++) {
        wkActivityCall($u, ['note' => "call-{$i}-end"]);
    }

    $c = Livewire::actingAs($u)->test(AiActivity::class);
    $c->assertSee('call-55-end')->assertSee('call-6-end')->assertDontSee('call-5-end');
});
