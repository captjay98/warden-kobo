<?php

declare(strict_types=1);

// Enforces skeleton-boundary (R12.2, R22) and R1.3 independence inside mai-gida/app.
test('mai-gida app code respects skeleton boundary and independence rules', function (): void {
    $root = dirname(__DIR__, 2).'/app';
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
    $rules = [
        '/DB::table\(\s*[\'"]kobo_/' => 'direct kobo_* table access',
        '/Kobo\\\\Models/' => 'Kobo\\Models import',
        '/\$\w*deal\w*->state\s*=(?!=)/i' => 'direct deal->state mutation',
        '/[\'"]escrow_deals[\'"].*[\'"]state[\'"]\s*=>/' => 'direct escrow_deals.state write',
        '/(?:DB::|->)table\(\s*[\'"](deal_parties|wk_party_log|wk_grants|wk_invites|wk_carrier_links|wk_payout_accounts|wk_phone_codes|escrow_codes|escrow_code_attempts|escrow_events)[\'"]/' => 'direct package party/account table write',
        '/\b(?:Escrow::apply|Warden::approve|Warden::cancelDraft)\s*\(/' => 'direct Escrow::apply / Warden::approve / cancelDraft outside PartyGate',
        '/(?:Kobo::|\$kobo->)\s*(placeHold|capture|refund|freeze|releaseFrozen)\s*\(/i' => 'direct Kobo ledger call bypassing Warden::execute',
        '/(\$\w+(?:->\w+)*_minor\w*|\b\w+_minor)\s*(?:\+|-|\*|\/)(?!=)\s*[\$\w(]/' => 'raw arithmetic on *_minor outside Money',
        '/\b(WaybillSafe|InputRun)\b|waybill-safe|input-run/i' => 'cross-app reference violating R1.3',
    ];

    $violations = [];
    foreach ($it as $file) {
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [];
        foreach ($lines as $idx => $line) {
            foreach ($rules as $pattern => $reason) {
                if (preg_match($pattern, $line) === 1) {
                    $violations[] = $file->getPathname().':'.($idx + 1).' -> '.$reason;
                }
            }
        }
    }

    expect($violations)->toBe([]);
});
