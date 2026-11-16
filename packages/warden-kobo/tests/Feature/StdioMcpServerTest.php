<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Mcp\Servers\WardenStdioServer;
use WardenKobo\Testing\RegisteredToolsCheck;
use WardenKobo\Tests\Support\LedgerSeed;
use WardenKobo\Warden\Warden;

// 9.2 and 9B.11 (R13.3, R13.4, R20.12): the read-only stdio server on the kit, through the wk_mcp role.

uses(DatabaseMigrations::class);

const WK_MCP_PASSWORD = 'wk-mcp-test-only';

beforeEach(function () {
    $this->artisan('warden:mcp-role', ['--password' => WK_MCP_PASSWORD])->assertSuccessful();
    config()->set('database.connections.wk_mcp.password', WK_MCP_PASSWORD);
});

/** Run `warden:mcp` as a real process, feed it JSON-RPC lines on stdin, return the decoded replies. */
function wkStdio(int $workspace, array $messages, string $role = 'wk_mcp'): array
{
    $script = dirname(__DIR__).'/Support/Mcp/stdio-runner.php';
    $proc = proc_open([PHP_BINARY, $script, (string) $workspace], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 2), ['WK_MCP_DB_PASSWORD' => WK_MCP_PASSWORD, 'WK_MCP_DB_USERNAME' => $role] + getenv());
    foreach ($messages as $m) {
        fwrite($pipes[0], json_encode($m)."\n");
    }
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    proc_close($proc);
    $replies = [];
    foreach (preg_split('/\R/', trim((string) $out)) ?: [] as $line) {
        $d = json_decode($line, true);
        if (is_array($d) && isset($d['id'])) {
            $replies[$d['id']] = $d;
        }
    }
    if ($replies === []) {
        throw new RuntimeException("no replies; stderr: {$err}; stdout: {$out}");
    }

    return $replies;
}

function wkInit(): array
{
    return ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-06-18', 'capabilities' => new stdClass(), 'clientInfo' => ['name' => 't', 'version' => '1']]];
}

function wkToolText(array $reply): ?array
{
    $t = $reply['result']['content'][0]['text'] ?? null;

    return $t === null ? null : json_decode($t, true);
}

it('the role is read-only: every write through wk_mcp fails', function () {
    $ws = LedgerSeed::workspace();

    expect(fn () => DB::connection('wk_mcp')->table('workspaces')->insert(['name' => 'x']))->toThrow(\Illuminate\Database\QueryException::class);
    expect(fn () => DB::connection('wk_mcp')->table('workspaces')->where('id', $ws)->update(['name' => 'y']))->toThrow(\Illuminate\Database\QueryException::class);
    expect(fn () => DB::connection('wk_mcp')->statement('SET TRANSACTION READ WRITE; INSERT INTO workspaces (name) VALUES (\'z\')'))->toThrow(\Illuminate\Database\QueryException::class);
    expect(DB::connection('wk_mcp')->table('workspaces')->count())->toBe(1);
    expect(DB::connection('wk_mcp')->selectOne('SHOW default_transaction_read_only')->default_transaction_read_only)->toBe('on');
});

it('registers only read tools: get_deal_state and get_ledger_tape', function () {
    $tools = WardenStdioServer::describeTools();

    expect(array_column($tools, 'name'))->toBe(['get_deal_state', 'get_ledger_tape'])
        ->and(RegisteredToolsCheck::violations($tools, ['get_deal_state', 'get_ledger_tape']))->toBe([]);
    foreach ($tools as $t) {
        expect($t['read_only'])->toBeTrue();
    }
});

it('over stdio: lists the tools, reads a deal state and its ledger tape, scoped to the startup workspace, and audits with origin stdio', function () {
    $ws = LedgerSeed::workspace();
    $other = LedgerSeed::workspace();
    $warden = new Warden($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z')));
    $draft = $warden->draft(['total_minor' => 15_500_000], 'p');
    $warden->approve($draft, $draft->payloadHash, 'a');

    $r = wkStdio($ws, [
        wkInit(),
        ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'],
        ['jsonrpc' => '2.0', 'id' => 3, 'method' => 'tools/call', 'params' => ['name' => 'get_deal_state', 'arguments' => ['ref' => $draft->ref]]],
        ['jsonrpc' => '2.0', 'id' => 4, 'method' => 'tools/call', 'params' => ['name' => 'get_ledger_tape', 'arguments' => ['ref' => $draft->ref]]],
    ]);

    expect(array_column($r[2]['result']['tools'], 'name'))->toBe(['get_deal_state', 'get_ledger_tape'])
        ->and(wkToolText($r[3])['state'])->toBe('funded')
        ->and(wkToolText($r[4])['rows'][0]['amount'])->toBe('15,500,000 kobo');

    $foreign = wkStdio($other, [wkInit(), ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'get_deal_state', 'arguments' => ['ref' => $draft->ref]]]]);
    expect($foreign[2]['result']['isError'] ?? false)->toBeTrue();

    expect(DB::table('mcp_calls')->where('origin', 'stdio')->count())->toBe(3)
        ->and(DB::table('mcp_calls')->where('origin', 'stdio')->pluck('server')->unique()->all())->toBe(['warden']);
});

it('reads really go through the read-only role: under a role that does not exist the tool cannot read', function () {
    $ws = LedgerSeed::workspace();
    $draft = (new Warden($ws, new FakeClock(CarbonImmutable::parse('2026-11-15T12:00:00Z'))))->draft(['total_minor' => 100], 'p');

    $r = wkStdio($ws, [wkInit(), ['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/call', 'params' => ['name' => 'get_deal_state', 'arguments' => ['ref' => $draft->ref]]]], 'wk_no_such_role');

    expect(isset($r[2]['error']) || ($r[2]['result']['isError'] ?? false))->toBeTrue();
});
