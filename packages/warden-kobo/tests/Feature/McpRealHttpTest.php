<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;
use WardenKobo\Mcp\Demo\Hostile\McpHttpClient;
use WardenKobo\Workspace\Workspace;

// 9B.6 over real HTTP: `vendor/bin/testbench serve` with PHP_CLI_SERVER_WORKERS, the real McpHttpClient, real sockets.
// The served app reads the rows this test commits (DatabaseMigrations, no wrapping transaction).

uses(DatabaseMigrations::class);

/** Stop the server and the PHP workers it started (proc_terminate alone leaves the children running). */
function wkStop($proc, int $port): void
{
    // The PHP built-in server forks its workers with the same command line, so match on the port.
    exec('pkill -9 -f '.escapeshellarg("127.0.0.1:{$port}").' 2>/dev/null');
    proc_terminate($proc, 9);
    proc_close($proc);
}

function wkServe(): array
{
    $port = random_int(20000, 40000);
    $proc = proc_open(
        [PHP_BINARY, 'vendor/bin/testbench', 'serve', '--port='.$port, '--no-reload'],
        [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
        $pipes,
        dirname(__DIR__, 2),
        ['PHP_CLI_SERVER_WORKERS' => '4'] + getenv(),
    );
    $deadline = microtime(true) + 15;
    while (microtime(true) < $deadline) {
        $s = @fsockopen('127.0.0.1', $port);
        if ($s !== false) {
            fclose($s);

            return [$proc, "http://127.0.0.1:{$port}/mcp/test", $port];
        }
        usleep(100_000);
    }
    proc_terminate($proc);
    throw new RuntimeException('testbench serve did not start');
}

it('over real HTTP: initialize, list, call in the token\'s workspace; refuse no token, wrong token and another workspace', function () {
    [$proc, $url, $port] = wkServe();
    try {
        $wa = Workspace::create(['name' => 'a']);
        $wb = Workspace::create(['name' => 'b']);
        $a = WkUser::create(['name' => 'a', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $wa->id]);
        $b = WkUser::create(['name' => 'b', 'password' => Hash::make('password-one'), 'kind' => 'judge', 'workspace_id' => $wb->id]);
        config()->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
        $ta = ConnectionTokens::issue($a, 'Real A', 'mcp:test-agent')['plain'];
        $tb = ConnectionTokens::issue($b, 'Real B', 'mcp:test-agent')['plain'];

        $ca = new McpHttpClient($url, $ta);
        $init = $ca->initialize(); expect($init['status'])->toBe(200, substr($init['body'], 0, 600));
        expect(array_column($ca->listTools()['json']['result']['tools'] ?? [], 'name'))->toBe(['where_am_i']);
        $where = json_decode($ca->callTool('where_am_i', [])['json']['result']['content'][0]['text'], true);
        expect($where)->toBe(['workspace_id' => $wa->id, 'client' => 'Real A']);

        $whereB = json_decode((new McpHttpClient($url, $tb))->callTool('where_am_i', [])['json']['result']['content'][0]['text'], true);
        expect($whereB['workspace_id'])->toBe($wb->id);

        expect((new McpHttpClient($url, null))->listTools()['status'])->toBe(401)
            ->and((new McpHttpClient($url, '1|not-a-real-token'))->listTools()['status'])->toBe(401);

        ConnectionTokens::revoke($a);
        expect($ca->listTools()['status'])->toBe(401);
    } finally {
        wkStop($proc, $port);
    }
});
