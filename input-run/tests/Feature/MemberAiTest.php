<?php

declare(strict_types=1);

use App\Mcp\InputRunServer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\Support\Judge;
use Tests\Support\Members;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Livewire\AiActivity;
use WardenKobo\Livewire\ConnectAi;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Workspace;

// 19.2 (R29.1-R29.5, R20.8): a farmer's own AI over the real HTTP MCP client. Draft-only like a judge's, on the farmer's own orders only.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(fn () => CurrentWorkspace::clear());

function maIr(string $token): McpHttpClient
{
    $test = test();

    return new McpHttpClient('/mcp/input-run', $token, function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        auth()->forgetGuards();
        $response = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
    });
}

function maIrText(array $response): array
{
    return json_decode((string) ($response['json']['result']['content'][0]['text'] ?? '{}'), true) ?? [];
}

function maIrOrder(int $qty = 10): array
{
    return ['lines' => [['catalog_item_id' => Members::itemId(), 'qty' => $qty]], 'delivery_option' => 'standard'];
}

/** @return array{farmer: WkUser, token: string} */
function maFarmer(string $name = 'Farmer A'): array
{
    $farmer = Members::farmer($name);

    return ['farmer' => $farmer, 'token' => ConnectionTokens::issue($farmer, $name.' AI', InputRunServer::ABILITY)['plain']];
}

it('drafts for the farmer: the farmer holds proposer, approver and buyer, the mill\'s default driver carries it, labelled with the connection\'s name (R29.5, R20.18)', function () {
    $team = Members::mill();
    ['farmer' => $farmer, 'token' => $t] = maFarmer();

    $out = maIrText(maIr($t)->callTool('draft_order', maIrOrder()));
    $draft = DB::table('warden_drafts')->where('ref', $out['order_ref'])->first();
    $roles = DB::table('deal_parties')->where('draft_id', $draft->id)->pluck('user_id', 'role')->all();

    expect($out['catalog'])->toBe('Sample Feed Mill Catalog')->and($draft->origin)->toBe('mcp')->and($draft->origin_label)->toBe('Farmer A AI')
        ->and($roles['proposer'])->toBe($farmer->id)->and($roles['approver'])->toBe($farmer->id)->and($roles['seller'])->toBe($team['mill']->id)
        ->and($roles['carrier'])->toBe($team['driver']->id);
});

it('the AI cannot name a price, a mill, a driver, an account or a role: unknown fields are refused by name (R29.3)', function () {
    Members::mill();
    ['token' => $t] = maFarmer();

    foreach (['price', 'supplier', 'carrier', 'driver', 'payout_account', 'role', 'invite'] as $field) {
        $res = maIr($t)->callTool('draft_order', maIrOrder() + [$field => '1']);
        expect(json_encode($res['json']))->toContain($field)->and(DB::table('warden_drafts')->count())->toBe(0);
    }
});

it('farmer A\'s token cannot see, explain, revise, cancel or verify farmer B\'s order: every tool says "Not found." (R29.2)', function () {
    Members::mill();
    ['token' => $ta] = maFarmer('Farmer A');
    ['token' => $tb, 'farmer' => $b] = maFarmer('Farmer B');
    $ref = maIrText(maIr($tb)->callTool('draft_order', maIrOrder(7)))['order_ref'];
    $btoken = (string) DB::table('warden_drafts')->where('ref', $ref)->value('token');
    $a = maIr($ta);

    $bodies = [];
    foreach ([
        ['get_order_status', ['order_ref' => $ref]], ['explain_order', ['order_ref' => $ref]], ['cancel_draft', ['order_ref' => $ref]],
        ['revise_order', ['order_ref' => $ref] + maIrOrder(3)], ['verify_ledger', ['ref' => $ref]],
    ] as [$name, $args]) {
        $res = $a->callTool($name, $args);
        expect(json_encode($res['json']))->toContain('Not found.');
        $bodies[] = $res['body'];
    }
    $list = $a->callTool('list_my_orders', []);
    $bodies[] = $list['body'];
    foreach (['inputrun://farm-profile', 'inputrun://deal-rules', 'inputrun://catalog'] as $uri) {
        $bodies[] = $a->readResource($uri)['body'];
    }

    expect(maIrText($list)['orders'])->toBe([])
        ->and(DB::table('warden_drafts')->where('ref', $ref)->value('cancelled_at'))->toBeNull()
        ->and(DB::table('warden_drafts')->count())->toBe(1);
    foreach ($bodies as $body) {
        expect($body)->not->toContain($btoken)->and($body)->not->toContain((string) $b->phone)->and($body)->not->toContain($ref);
    }
    expect(maIrText(maIr($tb)->callTool('list_my_orders', []))['orders'])->toHaveCount(1);
});

it('a mill\'s member (the seller) with a token cannot see or cancel a farmer\'s order, only the proposer can (R29.2)', function () {
    $team = Members::mill();
    ['token' => $tf] = maFarmer();
    $ref = maIrText(maIr($tf)->callTool('draft_order', maIrOrder()))['order_ref'];
    $tm = ConnectionTokens::issue($team['mill'], 'Mill AI', InputRunServer::ABILITY)['plain'];

    expect(maIrText(maIr($tm)->callTool('list_my_orders', []))['orders'])->toBe([])
        ->and(json_encode(maIr($tm)->callTool('get_order_status', ['order_ref' => $ref])['json']))->toContain('Not found.')
        ->and(json_encode(maIr($tm)->callTool('cancel_draft', ['order_ref' => $ref])['json']))->toContain('Not found.')
        ->and(DB::table('warden_drafts')->where('ref', $ref)->value('cancelled_at'))->toBeNull();
});

it('a farmer\'s own AI can revise and cancel the farmer\'s own open order (R29.2)', function () {
    Members::mill();
    ['token' => $t] = maFarmer();
    $first = maIrText(maIr($t)->callTool('draft_order', maIrOrder(5)))['order_ref'];

    $revised = maIrText(maIr($t)->callTool('revise_order', ['order_ref' => $first] + maIrOrder(8)));
    $cancelled = maIr($t)->callTool('cancel_draft', ['order_ref' => $revised['order_ref']]);

    expect($revised['order_ref'])->not->toBe($first)
        ->and(DB::table('warden_drafts')->where('ref', $first)->value('cancelled_at'))->not->toBeNull()
        ->and($cancelled['json']['result']['isError'] ?? false)->toBeFalse()
        ->and(DB::table('warden_drafts')->where('ref', $revised['order_ref'])->value('cancelled_at'))->not->toBeNull();
});

it('a judge token cannot reach the live workspace and a member token cannot reach a judge sandbox (R29.2)', function () {
    Members::mill();
    ['token' => $tm] = maFarmer();
    $mref = maIrText(maIr($tm)->callTool('draft_order', maIrOrder()))['order_ref'];
    $judge = Judge::make('Judge');
    $tj = ConnectionTokens::issue($judge, 'J', InputRunServer::ABILITY)['plain'];
    CurrentWorkspace::set((int) $judge->workspace_id);
    $item = (int) DB::table('catalog_items')->where('workspace_id', $judge->workspace_id)->value('id');
    $jref = maIrText(maIr($tj)->callTool('draft_order', ['lines' => [['catalog_item_id' => $item, 'qty' => 5]], 'delivery_option' => 'standard']))['order_ref'] ?? null;

    expect(json_encode(maIr($tj)->callTool('get_order_status', ['order_ref' => $mref])['json']))->toContain('Not found.')
        ->and($jref)->toBeString()
        ->and(json_encode(maIr($tm)->callTool('get_order_status', ['order_ref' => $jref])['json']))->toContain('Not found.');

    DB::table('users')->where('id', $judge->id)->update(['workspace_id' => Workspace::live()->id]);
    expect(maIr($tj)->callTool('list_my_orders', [])['status'])->toBe(403);
});

it('refuses revoked and expired member tokens, and regenerating revokes the old one at once (R29.1)', function () {
    ['farmer' => $farmer, 'token' => $t] = maFarmer();
    expect(maIr($t)->callTool('list_my_orders', [])['status'])->toBe(200);

    $new = ConnectionTokens::regenerate($farmer, 'AI', InputRunServer::ABILITY)['plain'];
    expect(maIr($t)->callTool('list_my_orders', [])['status'])->toBe(401)->and(maIr($new)->callTool('list_my_orders', [])['status'])->toBe(200);

    DB::table('personal_access_tokens')->update(['expires_at' => now()->subMinute()]);
    expect(maIr($new)->callTool('list_my_orders', [])['status'])->toBe(401);

    $again = ConnectionTokens::issue($farmer, 'AI', InputRunServer::ABILITY)['plain'];
    ConnectionTokens::revoke($farmer);
    expect(maIr($again)->callTool('list_my_orders', [])['status'])->toBe(401);
});

it('sends no CORS header, on a normal response or a preflight (R20.15)', function () {
    ['token' => $t] = maFarmer();
    $res = maIr($t)->callTool('list_my_orders', []);
    $pre = test()->call('OPTIONS', '/mcp/input-run', [], [], [], ['HTTP_ORIGIN' => 'https://evil.example', 'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST']);

    expect(array_filter(array_keys($res['headers']), fn ($h) => str_starts_with(strtolower($h), 'access-control-')))->toBe([])
        ->and(array_filter(array_keys($pre->headers->all()), fn ($h) => str_starts_with(strtolower($h), 'access-control-')))->toBe([]);
});

it('the open-order cap is per member: A at the cap does not block B (R29.4)', function () {
    Members::mill();
    config()->set('warden-kobo.members.max_open_drafts', 2);
    ['token' => $ta] = maFarmer('Farmer A');
    ['token' => $tb] = maFarmer('Farmer B');

    maIr($ta)->callTool('draft_order', maIrOrder());
    maIr($ta)->callTool('draft_order', maIrOrder());
    $third = maIr($ta)->callTool('draft_order', maIrOrder());
    $other = maIrText(maIr($tb)->callTool('draft_order', maIrOrder()));

    expect(json_encode($third['json']))->toContain('limit of open orders')->and(DB::table('warden_drafts')->count())->toBe(3)
        ->and($other['order_ref'])->toBeString();
});

it('the rate limit is per member and survives regenerating the token (R29.4)', function () {
    config()->set('warden-kobo.mcp.rate_per_minute', 3);
    ['farmer' => $farmer, 'token' => $t] = maFarmer();
    $statuses = [];
    for ($i = 0; $i < 3; $i++) {
        $statuses[] = maIr($t)->callTool('list_my_orders', [])['status'];
    }
    $statuses[] = maIr(ConnectionTokens::regenerate($farmer, 'AI', InputRunServer::ABILITY)['plain'])->callTool('list_my_orders', [])['status'];
    RateLimiter::clear('mcp:member:'.$farmer->id);

    expect($statuses)->toBe([200, 200, 200, 429]);
});

it('no tool can approve, execute, invite, accept, claim, nominate or revoke; a member\'s tool list is the reviewed list (R29.3)', function () {
    ['token' => $t] = maFarmer();
    $names = array_column(maIr($t)->listTools()['json']['result']['tools'], 'name');

    expect($names)->toEqualCanonicalizing(InputRunServer::REVIEWED_TOOLS);
    foreach ($names as $name) {
        expect($name)->not->toMatch('/approve|execute|invite|accept|claim|nominate|revoke|grant|party|pay|code/i');
    }
    foreach (['approve_order', 'claim_link', 'invite_driver', 'accept_invite'] as $missing) {
        expect(json_encode(maIr($t)->callTool($missing, [])['json']))->toContain('error');
    }
});

it('another member\'s approval link, phone and a planted carrier invite never appear in a result or an audit row (R29.3, R20.8)', function () {
    $team = Members::mill();
    ['token' => $ta] = maFarmer('Farmer A');
    ['token' => $tb, 'farmer' => $b] = maFarmer('Farmer B');
    $pendingDriver = Members::make('Pending driver');
    app(CarrierLinks::class)->invite($team['mill'], PhoneNumber::parse((string) $pendingDriver->phone));
    $bref = maIrText(maIr($tb)->callTool('draft_order', maIrOrder()))['order_ref'];
    $btoken = (string) DB::table('warden_drafts')->where('ref', $bref)->value('token');
    $a = maIr($ta);

    $blobs = [$a->callTool('list_my_orders', [])['body'], $a->callTool('get_order_status', ['order_ref' => $bref])['body'], $a->readResource('inputrun://farm-profile')['body']];
    $mine = maIrText($a->callTool('draft_order', maIrOrder()));
    $mytoken = (string) DB::table('warden_drafts')->where('ref', $mine['order_ref'])->value('token');
    $blobs[] = (string) json_encode(DB::table('mcp_calls')->where('user_id', '!=', $b->id)->get());

    foreach ($blobs as $blob) {
        expect($blob)->not->toContain($btoken)->and($blob)->not->toContain((string) $pendingDriver->phone)->and($blob)->not->toContain((string) $b->phone);
    }
    expect((string) json_encode(DB::table('mcp_calls')->where('name', 'draft_order')->where('user_id', '!=', $b->id)->get()))->not->toContain($mytoken);
});

it('the AI activity feed shows the farmer only their own calls (R29, R20.20)', function () {
    Members::mill();
    ['farmer' => $fa, 'token' => $ta] = maFarmer('Farmer A');
    ['farmer' => $fb, 'token' => $tb] = maFarmer('Farmer B');
    maIr($ta)->callTool('search_catalog', ['query' => 'alpha layer feed']);
    maIr($tb)->callTool('search_catalog', ['query' => 'bravo layer feed']);
    CurrentWorkspace::set((int) $fa->workspace_id);

    Livewire::actingAs($fa)->test(AiActivity::class)->assertSee('alpha layer feed')->assertDontSee('bravo layer feed');
    Livewire::actingAs($fb)->test(AiActivity::class)->assertSee('bravo layer feed')->assertDontSee('alpha layer feed');
});

it('the member profile has the "Connect your own AI" entry and issues a 30-day token (R29.1)', function () {
    $farmer = Members::farmer();

    $this->actingAs($farmer)->get('/profile')->assertOk()->assertSee('Connect your own AI')->assertSee('AI activity');
    CurrentWorkspace::set((int) $farmer->workspace_id);
    Livewire::actingAs($farmer)->test(ConnectAi::class)->call('generate');

    $expires = DB::table('personal_access_tokens')->where('tokenable_id', $farmer->id)->value('expires_at');
    expect(now()->diffInDays($expires, true))->toBeGreaterThan(29.5)->toBeLessThan(30.5);
});
