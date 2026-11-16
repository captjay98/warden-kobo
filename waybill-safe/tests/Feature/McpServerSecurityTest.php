<?php

declare(strict_types=1);

use App\Mcp\WaybillSafeServer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\Deals;
use Tests\Support\Judge;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Workspace\CurrentWorkspace;
use WardenKobo\Workspace\Engine;

// 10B.4 (R20.8, R20.13, R20.14, R20.16): security of the WaybillSafe server through the real MCP client.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    RateLimiter::clear('token:1');
});
afterEach(fn () => CurrentWorkspace::clear());

function wsClient(string $token): McpHttpClient
{
    $test = test();

    return new McpHttpClient('/mcp/waybill-safe', $token, function (string $url, array $headers, string $body) use ($test): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        $response = $test->call('POST', $url, [], [], [], $vars, $body);
        auth()->forgetGuards();

        return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
    });
}

function wsText(array $response): array
{
    return json_decode((string) ($response['json']['result']['content'][0]['text'] ?? '{}'), true) ?? [];
}

function wsArgs(): array
{
    return ['item' => 'HP EliteBook', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin_park' => 'jibowu', 'destination_park' => 'kawo'];
}

it('token A drafts in workspace A; token B cannot see or cancel it', function () {
    $a = Judge::make('A');
    $b = Judge::make('B');
    $ta = ConnectionTokens::issue($a, 'A', WaybillSafeServer::ABILITY)['plain'];
    $tb = ConnectionTokens::issue($b, 'B', WaybillSafeServer::ABILITY)['plain'];

    $draft = wsText(wsClient($ta)->callTool('draft_deal_link', wsArgs()));
    $cancel = wsClient($tb)->callTool('cancel_deal_link', ['deal_ref' => $draft['deal_ref']]);
    $list = wsText(wsClient($tb)->callTool('list_my_deals', []));

    expect($draft['deal_ref'])->toBeString()
        ->and(json_encode($cancel['json']))->toContain('Not found.')
        ->and($list['deals'])->toBe([])
        ->and((int) DB::table('warden_drafts')->where('ref', $draft['deal_ref'])->value('workspace_id'))->toBe((int) $a->workspace_id)
        ->and(DB::table('warden_drafts')->where('ref', $draft['deal_ref'])->value('cancelled_at'))->toBeNull();
});

it('refuses revoked and expired tokens', function () {
    $a = Judge::make('A');
    $t = ConnectionTokens::issue($a, 'A', WaybillSafeServer::ABILITY)['plain'];
    ConnectionTokens::revoke($a);
    expect(wsClient($t)->callTool('list_parks', [])['status'])->toBe(401);

    $e = ConnectionTokens::issue($a, 'A', WaybillSafeServer::ABILITY)['plain'];
    DB::table('personal_access_tokens')->update(['expires_at' => now()->subMinute()]);
    expect(wsClient($e)->callTool('list_parks', [])['status'])->toBe(401);
});

it('applies the rate limit, the body cap and the open-draft cap', function () {
    $a = Judge::make('A');
    $t = ConnectionTokens::issue($a, 'A', WaybillSafeServer::ABILITY)['plain'];

    config()->set('warden-kobo.mcp.max_body_bytes', 400);
    $big = wsClient($t)->callTool('quote_deal', ['item' => str_repeat('x', 120), 'price_naira' => '1', 'carrier_fee_naira' => '1'] + ['pad' => str_repeat('y', 600)]);
    expect($big['status'])->toBe(413);
    config()->set('warden-kobo.mcp.max_body_bytes', 16384);

    config()->set('warden-kobo.mcp.max_open_drafts', 2);
    wsClient($t)->callTool('draft_deal_link', wsArgs());
    wsClient($t)->callTool('draft_deal_link', wsArgs());
    $third = wsClient($t)->callTool('draft_deal_link', wsArgs());
    expect(json_encode($third['json']))->toContain('most open drafts')->and(DB::table('warden_drafts')->count())->toBe(2);
    config()->set('warden-kobo.mcp.max_open_drafts', 10);

    config()->set('warden-kobo.mcp.rate_per_minute', 3);
    RateLimiter::clear('token:'.DB::table('personal_access_tokens')->value('id'));
    $statuses = [];
    for ($i = 0; $i < 6; $i++) {
        $statuses[] = wsClient($t)->callTool('list_parks', [])['status'];
    }
    expect($statuses)->toContain(429);
});

it('never returns, logs or audits a planted Release or Reject Code, for every tool and resource on an arrived deal', function () {
    $judge = Judge::make('A');
    $d = Deals::funded($judge);
    Deals::walk($d['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);
    $codes = app(Engine::class)->codes()->issue($d['deal']);
    $t = ConnectionTokens::issue($judge, 'Spy', WaybillSafeServer::ABILITY)['plain'];
    $ref = $d['draft']->ref;
    Log::spy();
    $c = wsClient($t);

    $out = [];
    foreach ([
        ['get_deal_status', ['deal_ref' => $ref]], ['explain_deal', ['deal_ref' => $ref]], ['share_message', ['deal_ref' => $ref]],
        ['list_my_deals', []], ['verify_ledger', ['ref' => $ref]], ['cancel_deal_link', ['deal_ref' => $ref]],
        ['list_parks', []], ['quote_deal', ['item' => 'x', 'price_naira' => '1', 'carrier_fee_naira' => '1']],
    ] as [$name, $args]) {
        $out[] = $c->callTool($name, $args)['body'];
    }
    $out[] = $c->readResource('waybillsafe://vendor-profile')['body'];
    $out[] = $c->readResource('waybillsafe://deal-rules')['body'];
    $out[] = (string) json_encode(DB::table('mcp_calls')->get());

    foreach ([$codes['release'], $codes['reject']] as $code) {
        // Positive control: the pattern finds a planted code, so a pass means the code is absent, not that the scan is blind.
        expect('x "'.$code.'" y')->toMatch('/(?<!\d)'.preg_quote((string) $code, '/').'(?!\d)/');
        foreach ($out as $blob) {
            expect($blob)->not->toMatch('/(?<!\d)'.preg_quote((string) $code, '/').'(?!\d)/');
        }
    }
    expect(DB::table('mcp_calls')->count())->toBeGreaterThanOrEqual(10);
});

it('cuts the deal link in the audit row of draft_deal_link to its last 4 characters', function () {
    $a = Judge::make('A');
    $t = ConnectionTokens::issue($a, 'A', WaybillSafeServer::ABILITY)['plain'];

    $draft = wsText(wsClient($t)->callTool('draft_deal_link', wsArgs()));

    $row = DB::table('mcp_calls')->where('name', 'draft_deal_link')->first();
    $token = basename($draft['link']);
    expect($row->result)->not->toContain($token)->and($row->result)->toContain('…'.substr($token, -4));
});

it('refuses unknown fields by name, including supplier_id and payout_account', function (string $tool, array $base, string $field) {
    $a = Judge::make('A');
    $t = ConnectionTokens::issue($a, 'A', WaybillSafeServer::ABILITY)['plain'];

    $r = wsClient($t)->callTool($tool, $base + [$field => 'x']);

    expect(json_encode($r['json']))->toContain("Unknown field '{$field}'")->and(DB::table('warden_drafts')->count())->toBe(0);
})->with([
    ['quote_deal', ['item' => 'x', 'price_naira' => '1', 'carrier_fee_naira' => '1'], 'payout_account'],
    ['draft_deal_link', wsArgs(), 'payout_account'],
    ['draft_deal_link', wsArgs(), 'supplier_id'],
    ['cancel_deal_link', ['deal_ref' => '0123456789AB'], 'recipient'],
]);
