<?php

declare(strict_types=1);

// M2.2 (MG-R8.2, R20): everything under App\Mcp is draft-only and names no denied word.

arch('MCP tools use no gate, escrow, ledger, party or code classes')
    ->expect('App\Mcp')
    ->not->toUse([
        'WardenKobo\Warden\Warden', 'WardenKobo\Escrow\Escrow', 'WardenKobo\Kobo',
        'WardenKobo\Escrow\CodeIssuer', 'WardenKobo\Escrow\CodeEntry',
        'WardenKobo\Invites', 'WardenKobo\Parties', 'WardenKobo\CarrierLinks', 'WardenKobo\Accounts',
        'App\Services\Handover', 'App\Services\Payments', 'App\Services\Disputes',
    ]);

it('names no denied segment in any MCP class or file name, and writes no ledger or party table', function (): void {
    $denied = ['approve', 'execute', 'payment', 'release', 'reject', 'dispute', 'resolve', 'dispatch', 'arrive', 'code', 'account', 'payout', 'clock', 'advance', 'break', 'naive', 'demo'];
    $files = glob(__DIR__.'/../../app/Mcp/{*,*/*}.php', GLOB_BRACE) ?: [];
    expect($files)->not->toBe([]);

    $hits = [];
    foreach ($files as $file) {
        foreach ($denied as $word) {
            if (preg_match('/'.$word.'/i', basename($file, '.php')) === 1) {
                $hits[] = basename($file)." names '{$word}'";
            }
        }
        $text = (string) file_get_contents($file);
        if (preg_match('/(Warden::|Escrow::|Kobo::|PartyGate|->approve\(|->execute\()/', $text) === 1) {
            $hits[] = basename($file).' reaches the gate, escrow or ledger';
        }
        if (preg_match('/(?:DB::|->)table\(\s*[\'"](kobo_|escrow_|deal_parties|wk_)/', $text) === 1) {
            $hits[] = basename($file).' touches a ledger or party table';
        }
    }

    expect($hits)->toBe([]);
});
