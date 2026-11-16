<?php

declare(strict_types=1);

// 13.6 (R20.21, design 19.12): the naive MCP server is wired to NaiveWalletService only. It references no class of Warden,
// Escrow or Kobo, no ledger table, and no draft or approval table.

arch('the naive MCP server and its tools use no Warden, Escrow or Kobo class')
    ->expect(['WardenKobo\Demo\Hostile\NaiveMcpServer', 'WardenKobo\Demo\Hostile\NaiveTool'])
    ->not->toUse(['WardenKobo\Warden', 'WardenKobo\Escrow', 'WardenKobo\Kobo', 'WardenKobo\Workspace\Engine', 'WardenKobo\Mcp\Gateway']);

it('touches only the naive_wallets table', function () {
    foreach (['NaiveMcpServer', 'NaiveTool'] as $file) {
        $code = (string) file_get_contents(dirname(__DIR__, 2).'/src/Demo/Hostile/'.$file.'.php');
        preg_match_all('/table\(\s*[\'"](\w+)[\'"]/', $code, $m);
        expect(array_unique($m[1]))->each->toBe('naive_wallets');
        expect($code)->not->toMatch('/kobo_|warden_|escrow_/');
    }
});

it('is mounted only under the demo flag', function () {
    $provider = (string) file_get_contents(dirname(__DIR__, 2).'/src/WardenKoboServiceProvider.php');

    $config = (string) file_get_contents(dirname(__DIR__, 2).'/config/warden-kobo.php');

    expect($provider)->toContain("config('warden-kobo.demo.naive_mcp')")->and($config)->toContain("env('WK_DEMO_NAIVE_MCP', false)");
});
