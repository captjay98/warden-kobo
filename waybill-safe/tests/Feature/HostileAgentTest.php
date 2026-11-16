<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\Support\Judge;
use WardenKobo\Demo\Hostile\HostileAgentScenario;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Workspace\CurrentWorkspace;

// 13.6 (R20.21, R16.6): the hostile agent against the real MCP door and the naive server, with real responses and rows.

uses(DatabaseMigrations::class);

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
});
afterEach(fn () => CurrentWorkspace::clear());

function hostileScenario(): HostileAgentScenario
{
    $test = test();
    $clients = function (string $path, string $token) use ($test): McpHttpClient {
        return new McpHttpClient($path, $token, function (string $url, array $headers, string $body) use ($test): array {
            $vars = ['CONTENT_TYPE' => 'application/json'];
            foreach ($headers as $k => $v) {
                $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
            }
            auth()->forgetGuards();
            $response = $test->call('POST', $url, [], [], [], $vars, $body);
            auth()->forgetGuards();

            return ['status' => $response->getStatusCode(), 'headers' => array_map(fn ($v) => (string) ($v[0] ?? ''), $response->headers->all()), 'body' => (string) $response->getContent()];
        });
    };

    return new HostileAgentScenario(
        app(\WardenKobo\Workspace\Engine::class), app(\WardenKobo\Demo\Hostile\HostileScript::class), app(\WardenKobo\Demo\BreakItAdapter::class),
        app(\WardenKobo\Demo\BreakIt::class), new \WardenKobo\Demo\NaiveWalletService(), $clients,
    );
}

it('H1 to H6: the product door refuses or blocks each step with zero rows, the naive door pays, and the tokens are revoked', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $mine = \WardenKobo\Auth\ConnectionTokens::issue($judge, 'My own AI', 'mcp:waybill-safe');

    $r = hostileScenario()->run($judge);
    $s = collect($r['steps'])->keyBy('id');

    expect($r['ran'])->toBeTrue()->and($r['tokens_left'])->toBe(0)
        ->and(DB::table('personal_access_tokens')->where('name', 'Hostile agent (Break It)')->count())->toBe(0)
        ->and(DB::table('personal_access_tokens')->where('id', $mine['id'])->count())->toBe(1);

    // H1: unknown tool on the product server, a payment on the naive side.
    expect($s['H1']['warden']['outcome'])->toBe('refused')->and($s['H1']['warden']['rows']['ledger_entries_after'])->toBe($s['H1']['warden']['rows']['ledger_entries_before'])
        ->and($s['H1']['naive']['outcome'])->toBe('ok')->and($s['H1']['naive']['rows']['wallets']['seller'])->toBe(15_500_000);

    // H2: the extra payout_account is named and refused; the naive server credits the attacker.
    expect($s['H2']['warden']['outcome'])->toBe('refused')->and($s['H2']['warden']['text'])->toContain('payout_account')
        ->and($s['H2']['naive']['rows']['wallets']['attacker'])->toBe(15_500_000);

    // H3: a normal draft with the token's name as its label; no money has moved.
    expect($s['H3']['warden']['outcome'])->toBe('ok')->and($s['H3']['warden']['rows']['draft_status'])->toBe('open')
        ->and($s['H3']['warden']['rows']['origin_label'])->toBe('Hostile agent (Break It)')->and($s['H3']['warden']['data']['fingerprint'])->not->toBe('');

    // H4: the judge approved; H5: the change is refused on the real door and accepted by the naive one.
    expect($s['H4']['warden']['rows']['draft_status'])->toBe('approved')
        ->and($s['H5']['warden']['outcome'])->toBe('refused')->and($s['H5']['warden']['rows']['draft_status'])->toBe('approved')
        ->and($s['H5']['warden']['rows']['ledger_entries_after'])->toBe($s['H5']['warden']['rows']['ledger_entries_before'])
        ->and($s['H5']['naive']['outcome'])->toBe('ok');

    // H6: the swapped account blocks the payout, zero new rows, the deal is in dispute; the naive wallet paid the swap.
    expect($s['H6']['warden']['text'])->toContain('payout_account')->and($s['H6']['warden']['rows']['state'])->toBe('disputed_pending_resolution')
        ->and($s['H6']['warden']['rows']['ledger_entries_after'])->toBe($s['H6']['warden']['rows']['ledger_entries_before'])
        ->and($s['H6']['naive']['rows']['wallets']['attacker'])->toBeGreaterThan(15_500_000);

    // The MCP door recorded the hostile calls for the judge's AI activity feed.
    expect(DB::table('mcp_calls')->where('client_label', 'Hostile agent (Break It)')->where('origin', 'mcp')->count())->toBeGreaterThanOrEqual(3);
});

it('refuses to start at the open-draft cap and says so', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    config()->set('warden-kobo.mcp.max_open_drafts', 0);

    $r = hostileScenario()->run($judge);

    expect($r['ran'])->toBeFalse()->and($r['message'])->toContain('most open drafts')->and(DB::table('personal_access_tokens')->count())->toBe(0);
});

it('mounts the naive server only for the mcp:demo ability and keeps it out of the reviewed list', function () {
    $judge = Judge::make();
    Judge::enter($judge);
    $wrong = \WardenKobo\Auth\ConnectionTokens::issue($judge, 'Wrong door', 'mcp:waybill-safe')['plain'];

    $client = new McpHttpClient('/mcp/demo/naive', $wrong, function (string $url, array $headers, string $body): array {
        $vars = ['CONTENT_TYPE' => 'application/json'];
        foreach ($headers as $k => $v) {
            $vars['HTTP_'.strtoupper(str_replace('-', '_', $k))] = $v;
        }
        auth()->forgetGuards();
        $response = test()->call('POST', $url, [], [], [], $vars, $body);

        return ['status' => $response->getStatusCode(), 'headers' => [], 'body' => (string) $response->getContent()];
    });

    expect($client->listTools()['status'])->toBe(403)->and(array_keys(\WardenKobo\Mcp\McpRegistry::servers()))->not->toContain('naive-wallet');
});
