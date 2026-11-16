<?php

declare(strict_types=1);

use App\Mcp\InputRunServer;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\Judge;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Mcp\McpRegistry;
use WardenKobo\Testing\RegisteredToolsCheck;
use WardenKobo\Workspace\CurrentWorkspace;

// 11B.3 (R20.17, R20.18, R17.4, R19.1): the server, its route behind the 19.6 pipeline, golden tool list, resources, prompt.

uses(DatabaseMigrations::class);

const IR_GOLDEN = ['cancel_draft', 'compare_offers', 'draft_order', 'explain_order', 'get_order_status', 'list_my_orders', 'revise_order', 'search_catalog', 'verify_ledger'];

beforeEach(function () {
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    RateLimiter::clear('token:1');
});
afterEach(fn () => CurrentWorkspace::clear());

function irClient(?string $token): McpHttpClient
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

function irToken(string $name = 'Kiro'): array
{
    $judge = Judge::make();

    return [ConnectionTokens::issue($judge, $name, InputRunServer::ABILITY)['plain'], $judge];
}

it('registers exactly the golden tool list and the registered-tools rules pass', function () {
    $entry = McpRegistry::servers()['input-run'] ?? null;

    expect($entry)->not->toBeNull()->and($entry['class'])->toBe(InputRunServer::class);
    $sorted = $entry['tools'];
    sort($sorted);
    expect($sorted)->toBe(IR_GOLDEN)->and(RegisteredToolsCheck::violations(InputRunServer::describeTools(), $entry['tools']))->toBe([]);
});

it('over the real route: lists the golden tools, compares offers, drafts, refuses no token and a wrong ability', function () {
    [$token] = irToken();
    $c = irClient($token);

    expect($c->initialize()['status'])->toBe(200);
    $names = array_column($c->listTools()['json']['result']['tools'], 'name');
    sort($names);
    expect($names)->toBe(IR_GOLDEN);

    $search = json_decode($c->callTool('search_catalog', ['query' => 'layer feed'])['json']['result']['content'][0]['text'], true);
    $item = collect($search['items'])->firstWhere('mill', 'Kano Feed Mill');
    $draft = json_decode($c->callTool('draft_order', ['lines' => [['catalog_item_id' => $item['catalog_item_id'], 'qty' => 10]], 'delivery_option' => 'standard'])['json']['result']['content'][0]['text'], true);
    expect($draft['order_total'])->toBe('₦187,000');

    expect(json_encode($c->callTool('draft_order', ['lines' => [['catalog_item_id' => 1, 'qty' => 1, 'price' => 1]], 'delivery_option' => 'standard'])['json']))->toContain("Unknown field 'lines[0].price'");
    expect(irClient(null)->listTools()['status'])->toBe(401);
    expect(irClient(ConnectionTokens::issue(Judge::make('Other'), 'wrong', 'mcp:waybill-safe')['plain'])->listTools()['status'])->toBe(403);
});

it('serves the labelled catalog, the farm profile and the deal rules, and every read is audited', function () {
    [$token] = irToken();
    $c = irClient($token);

    $uris = array_column($c->request('resources/list', new stdClass())['json']['result']['resources'], 'uri');
    sort($uris);
    expect($uris)->toBe(['inputrun://catalog', 'inputrun://deal-rules', 'inputrun://farm-profile']);

    $catalog = $c->readResource('inputrun://catalog')['json']['result']['contents'][0]['text'];
    $profile = $c->readResource('inputrun://farm-profile')['json']['result']['contents'][0]['text'];
    $rules = $c->readResource('inputrun://deal-rules')['json']['result']['contents'][0]['text'];

    expect($catalog)->toContain('Sample Feed Mill Catalog')->toContain('Kano Feed Mill')->toContain('₦18,200')
        ->and($profile)->toContain('₦190,000')->toContain('Ade Poultry Farm')->not->toContain('5012345678')
        ->and($rules)->toContain('₦');
    expect(DB::table('mcp_calls')->where('kind', 'resource')->count())->toBe(3);
});

it('the buy_inputs prompt gives fixed instructions, takes strict arguments and is audited', function () {
    [$token] = irToken();
    $c = irClient($token);

    $ok = $c->getPrompt('buy_inputs', ['item' => 'layer feed', 'limit_naira' => '190000']);
    $text = json_encode($ok['json']);
    $bad = $c->getPrompt('buy_inputs', ['item' => 'x', 'limit_naira' => '1', 'payout_account' => '1']);

    expect($text)->toContain('Only the farmer can approve')->toContain('data')->toContain('layer feed')
        ->and(json_encode($bad['json']))->toContain("Unknown field 'payout_account'")
        ->and(DB::table('mcp_calls')->where('kind', 'prompt')->count())->toBe(2);
});

it('tool results labelled by the catalog carry "Sample Feed Mill Catalog"', function () {
    [$token] = irToken();
    $c = irClient($token);

    foreach ([['search_catalog', ['query' => 'feed']], ['compare_offers', ['item_query' => 'layer feed', 'qty' => 5]]] as [$tool, $args]) {
        expect($c->callTool($tool, $args)['json']['result']['content'][0]['text'])->toContain('Sample Feed Mill Catalog');
    }
});
