<?php

declare(strict_types=1);

use App\Mcp\WaybillSafeServer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\Judge;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Mcp\McpRegistry;
use WardenKobo\Testing\RegisteredToolsCheck;
use WardenKobo\Workspace\CurrentWorkspace;

// 10B.3 (R20.19, R20.18): the server, its route behind the 19.6 pipeline, the golden tool list, resources and the label.

uses(DatabaseMigrations::class);

const WB_GOLDEN = ['cancel_deal_link', 'draft_deal_link', 'explain_deal', 'get_deal_status', 'list_my_deals', 'list_parks', 'quote_deal', 'share_message', 'verify_ledger'];

beforeEach(function () {
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    RateLimiter::clear('token:1');
});
afterEach(fn () => CurrentWorkspace::clear());

function wbClient(?string $token): McpHttpClient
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

function wbToken(string $name = 'Kiro'): array
{
    $judge = Judge::make();

    return [ConnectionTokens::issue($judge, $name, 'mcp:waybill-safe')['plain'], $judge];
}

it('registers exactly the golden tool list, and the registered-tools rules pass', function () {
    $entry = McpRegistry::servers()['waybill-safe'] ?? null;

    expect($entry)->not->toBeNull()->and($entry['class'])->toBe(WaybillSafeServer::class);
    $sorted = $entry['tools'];
    sort($sorted);
    expect($sorted)->toBe(WB_GOLDEN)
        ->and(RegisteredToolsCheck::violations(WaybillSafeServer::describeTools(), $entry['tools']))->toBe([]);
});

it('over the real route: lists the golden tools, calls quote_deal, refuses no token and a wrong ability', function () {
    [$token] = wbToken();
    $c = wbClient($token);

    expect($c->initialize()['status'])->toBe(200);
    $names = array_column($c->listTools()['json']['result']['tools'], 'name');
    sort($names);
    expect($names)->toBe(WB_GOLDEN);

    $quote = json_decode($c->callTool('quote_deal', ['item' => 'x', 'price_naira' => '150000', 'carrier_fee_naira' => '5000'])['json']['result']['content'][0]['text'], true);
    expect($quote['buyer_pays'])->toBe('₦155,000');

    $extra = $c->callTool('quote_deal', ['item' => 'x', 'price_naira' => '1', 'carrier_fee_naira' => '1', 'payout_account' => '1']);
    expect(json_encode($extra['json']))->toContain("Unknown field 'payout_account'");
    expect(wbClient(null)->listTools()['status'])->toBe(401);

    $other = ConnectionTokens::issue(Judge::make('Other'), 'wrong', 'mcp:input-run')['plain'];
    expect(wbClient($other)->listTools()['status'])->toBe(403);
});

it('reads the vendor profile with a masked account and its fingerprint, and the deal rules', function () {
    [$token, $judge] = wbToken();
    $c = wbClient($token);

    $uris = array_column($c->request('resources/list', new stdClass())['json']['result']['resources'], 'uri');
    sort($uris);
    expect($uris)->toBe(['waybillsafe://deal-rules', 'waybillsafe://vendor-profile']);

    $profile = $c->readResource('waybillsafe://vendor-profile')['json']['result']['contents'][0]['text'];
    $row = DB::table('payout_accounts')->where('workspace_id', $judge->workspace_id)->where('party_ref', 'seller:ws'.$judge->workspace_id)->first();
    expect($profile)->toContain('••••4417')->toContain($row->fingerprint)->not->toContain('0123454417');

    $rules = $c->readResource('waybillsafe://deal-rules')['json']['result']['contents'][0]['text'];
    expect($rules)->toContain('₦147,750');
});

it('audits the call with origin mcp and the client name', function () {
    [$token] = wbToken('Kiro desktop');

    wbClient($token)->callTool('list_parks', []);

    $row = DB::table('mcp_calls')->where('name', 'list_parks')->first();
    expect($row->origin)->toBe('mcp')->and($row->client_label)->toBe('Kiro desktop')->and($row->server)->toBe('waybill-safe');
});
