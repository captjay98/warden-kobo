<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Laravel\Mcp\Facades\Mcp;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Mcp\Http\Pipeline;
use WardenKobo\Tests\Support\Mcp\EchoServer;
use WardenKobo\Workspace\Workspace;

// 9B.6 (R20.13-R20.15, design 19.6): the transport pipeline and connection tokens, driven by the real MCP client.

uses(DatabaseMigrations::class);

const WK_ABILITY = 'mcp:test-agent';

beforeEach(function () {
    Mcp::web('/mcp/test', EchoServer::class)->middleware(Pipeline::for(WK_ABILITY));
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    \Illuminate\Support\Facades\RateLimiter::clear('token:1');
});

function wkJudge(string $name): WkUser
{
    $ws = Workspace::create(['name' => $name]);

    return WkUser::create(['name' => $name, 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $ws->id]);
}

/** The real client, sending through the in-process kernel. */
function wkClient(?string $token, array $server = []): McpHttpClient
{
    $test = test();

    return new McpHttpClient(isset($server['HTTPS']) ? 'https://localhost/mcp/test' : '/mcp/test', $token, function (string $url, array $headers, string $body) use ($test, $server): array {
        $serverVars = $server;
        foreach ($headers as $k => $v) {
            $serverVars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $serverVars['CONTENT_TYPE'] = 'application/json';
        $response = $test->call('POST', $url, [], [], [], $serverVars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
    });
}

function wkWhere(McpHttpClient $c): ?array
{
    $out = $c->callTool('where_am_i', []);
    $text = $out['json']['result']['content'][0]['text'] ?? null;

    return $text === null ? null : json_decode($text, true);
}

it('a token reaches the tool in its own workspace, and the client label is the token name', function () {
    $a = wkJudge('a');
    $token = ConnectionTokens::issue($a, 'My Claude', WK_ABILITY);

    $client = wkClient($token['plain']);
    expect($client->initialize()['status'])->toBe(200);
    $tools = $client->listTools();

    expect(array_column($tools['json']['result']['tools'], 'name'))->toBe(['where_am_i'])
        ->and(wkWhere($client))->toBe(['workspace_id' => $a->workspace_id, 'client' => 'My Claude']);
});

it('workspace A\'s token never runs in workspace B', function () {
    $a = wkJudge('a');
    $b = wkJudge('b');
    $ta = ConnectionTokens::issue($a, 'A', WK_ABILITY)['plain'];
    $tb = ConnectionTokens::issue($b, 'B', WK_ABILITY)['plain'];

    expect(wkWhere(wkClient($ta))['workspace_id'])->toBe($a->workspace_id)
        ->and(wkWhere(wkClient($tb))['workspace_id'])->toBe($b->workspace_id);
});

it('refuses missing, revoked, expired and wrong-ability tokens', function () {
    $a = wkJudge('a');
    expect(wkClient(null)->callTool('where_am_i', [])['status'])->toBe(401);

    $t = ConnectionTokens::issue($a, 'A', WK_ABILITY)['plain'];
    ConnectionTokens::revoke($a);
    expect(wkClient($t)->callTool('where_am_i', [])['status'])->toBe(401);

    $e = ConnectionTokens::issue($a, 'A', WK_ABILITY)['plain'];
    DB::table('personal_access_tokens')->update(['expires_at' => now()->subMinute()]);
    expect(wkClient($e)->callTool('where_am_i', [])['status'])->toBe(401);

    $w = ConnectionTokens::issue($a, 'A', 'mcp:other-app')['plain'];
    expect(wkClient($w)->callTool('where_am_i', [])['status'])->toBe(403);
});

it('judge tokens expire when judge access closes; owner tokens after 30 days', function () {
    config()->set('warden-kobo.judge.access_until', '2027-01-30T00:00:00Z');
    $judge = ConnectionTokens::issue(wkJudge('a'), 'A', WK_ABILITY);
    $owner = WkUser::create(['name' => 'o', 'password' => 'x', 'kind' => 'owner', 'workspace_id' => Workspace::owner()->id]);
    $ownerToken = ConnectionTokens::issue($owner, 'O', WK_ABILITY);

    expect($judge['expires_at']->toIso8601String())->toBe('2027-01-30T00:00:00+00:00')
        ->and((int) round(now()->diffInDays($ownerToken['expires_at'])))->toBe(30);
});

it('regenerating revokes the old token at once and leaves one live token', function () {
    $a = wkJudge('a');
    $old = ConnectionTokens::issue($a, 'A', WK_ABILITY)['plain'];
    $new = ConnectionTokens::regenerate($a, 'A2', WK_ABILITY)['plain'];

    expect(wkClient($old)->callTool('where_am_i', [])['status'])->toBe(401)
        ->and(wkWhere(wkClient($new)))->not->toBeNull()
        ->and(DB::table('personal_access_tokens')->count())->toBe(1);
});

it('stores only a hash of the token', function () {
    $plain = ConnectionTokens::issue(wkJudge('a'), 'A', WK_ABILITY)['plain'];
    $secret = explode('|', $plain, 2)[1];

    expect(json_encode(DB::table('personal_access_tokens')->get()))->not->toContain($secret);
});

it('refuses a token in the URL and a cookie-only request', function () {
    $a = wkJudge('a');
    $t = ConnectionTokens::issue($a, 'A', WK_ABILITY)['plain'];

    $inUrl = $this->postJson('/mcp/test?token='.urlencode($t), ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);
    $cookie = $this->withCookie('laravel_session', 'x')->actingAs($a)->postJson('/mcp/test', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list']);

    expect($inUrl->status())->toBe(401)->and($cookie->status())->toBe(401);
});

it('refuses plain HTTP in production', function () {
    $t = ConnectionTokens::issue(wkJudge('a'), 'A', WK_ABILITY)['plain'];
    app()->detectEnvironment(fn () => 'production');

    expect(wkClient($t)->callTool('where_am_i', [])['status'])->toBe(403);
    $secure = wkClient($t, ['HTTPS' => 'on'])->callTool('where_am_i', []);
    app()->detectEnvironment(fn () => 'testing'); // before teardown, which refuses to roll back in production
    expect($secure['status'])->toBe(200, $secure['body']);
});

it('an OPTIONS request and a normal response carry no Access-Control-Allow header', function () {
    $t = ConnectionTokens::issue(wkJudge('a'), 'A', WK_ABILITY)['plain'];

    $options = $this->call('OPTIONS', '/mcp/test', [], [], [], ['HTTP_ORIGIN' => 'https://evil.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST']);
    $normal = wkClient($t)->listTools();

    expect(collect($options->headers->all())->keys()->filter(fn ($k) => str_starts_with($k, 'access-control-allow'))->all())->toBe([])
        ->and(collect($normal['headers'])->keys()->filter(fn ($k) => str_starts_with(strtolower($k), 'access-control-allow'))->all())->toBe([]);
});

it('refuses the 61st call in a minute', function () {
    $t = ConnectionTokens::issue(wkJudge('a'), 'A', WK_ABILITY)['plain'];
    $c = wkClient($t);
    for ($i = 0; $i < 60; $i++) {
        expect($c->listTools()['status'])->toBe(200);
    }

    expect($c->listTools()['status'])->toBe(429);
});

it('refuses an oversized body before parsing it, and logs the refusal without the body', function () {
    $t = ConnectionTokens::issue(wkJudge('a'), 'A', WK_ABILITY)['plain'];
    Log::spy();

    $out = wkClient($t)->request('tools/call', [], [], json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call', 'params' => ['name' => 'where_am_i', 'arguments' => ['note' => str_repeat('x', 20000)]]]));

    expect($out['status'])->toBe(413);
    Log::shouldHaveReceived('warning')->withArgs(fn ($m, $ctx) => $ctx['stage'] === 'body_size' && ! str_contains(json_encode($ctx), 'xxxx'));
});

it('a refusal after authentication logs the client label and the stage, never the token', function () {
    $t = ConnectionTokens::issue(wkJudge('a'), 'Labelled AI', 'mcp:other-app')['plain'];
    $logged = [];
    Log::listen(function ($e) use (&$logged) {
        $logged[] = $e->context;
    });

    wkClient($t)->listTools();

    expect($logged[0]['stage'] ?? null)->toBe('ability')->and($logged[0]['client_label'] ?? null)->toBe('Labelled AI')
        ->and(json_encode($logged))->not->toContain(explode('|', $t)[1]);
});

// Unknown bearer with no Accept header: auth:sanctum used to redirect to route('login'), which does not exist, so it 500ed.
it('answers 401, not a 500 redirect, for an unknown bearer token sent without an Accept header', function () {
    $response = $this->call('POST', 'https://localhost/mcp/test', [], [], [], [
        'HTTPS' => 'on',
        'HTTP_AUTHORIZATION' => 'Bearer nope',
        'CONTENT_TYPE' => 'application/json',
    ], '{"jsonrpc":"2.0","id":1,"method":"tools/list"}');

    expect($response->getStatusCode())->toBe(401)
        ->and((string) $response->headers->get('Location'))->toBe('')
        ->and((string) $response->getContent())->not->toContain('nope');
});
