<?php

declare(strict_types=1);

/**
 * Hook: skeleton-boundary (R12.2).
 * For app code under waybill-safe/ or input-run/, blocks: direct kobo_* table access, use of Kobo model classes,
 * writes to escrow_deals.state or $deal->state, use of the other app's namespace, direct ledger calls that bypass
 * Warden::execute, and plain arithmetic on *_minor values (money maths belongs to the Money class).
 * Tests are exempt.
 */

require __DIR__ . '/lib.php';

const SB_HOOK = 'skeleton-boundary';

$input = hook_tool_input(hook_read_payload());
$paths = hook_paths($input); // never empty: blocks when no path is found
$rel = hook_rel_path($paths[0]);
$inWaybill = str_starts_with($rel, 'waybill-safe/');
$inInputRun = str_starts_with($rel, 'input-run/');
$inMaiGida = str_starts_with($rel, 'mai-gida/');
if (hook_exempt($rel) || (!$inWaybill && !$inInputRun && !$inMaiGida) || !str_ends_with($rel, '.php') || str_contains($rel, '/tests/')) {
    exit(0);
}
$text = hook_added_text($input);

$rules = [
    ['/DB::table\(\s*[\'"]kobo_/', 'App code must not read or write kobo_* tables. Go through Warden and the Kobo facades.'],
    ['/Kobo\\\\Models/', 'App code must not use Kobo\\Models. The ledger is the package\'s alone.'],
    ['/\$\w*deal\w*->state\s*=(?!=)/i', 'Deal state changes only through Escrow::apply.'],
    ['/[\'"]escrow_deals[\'"].*[\'"]state[\'"]\s*=>/', 'escrow_deals.state is written only by the package.'],
    ['/(?:DB::|->)table\(\s*[\'"](deal_parties|wk_party_log|wk_grants|wk_invites|wk_carrier_links|wk_payout_accounts|wk_phone_codes)[\'"]/', 'App code must not touch the party, grant, invite, carrier-link, payout-account or phone-code tables. They belong to the package (R22).'],
    ['/\b(?:Escrow::apply|Warden::approve|Warden::cancelDraft)\s*\(/', 'Apps act on a deal only through PartyGate (apply, approve, cancelDraft), never Escrow::apply, Warden::approve or Warden::cancelDraft (R22).'],
    ['/(?:Kobo::|\$kobo->)\s*(placeHold|capture|refund|freeze|releaseFrozen)\s*\(/i', 'Ledger movements must go through Warden::execute, not a direct Kobo call.'],
    ['/(\$\w+(?:->\w+)*_minor\w*|\b\w+_minor)\s*(?:\+|-|\*|\/)(?!=)\s*[\$\w(]/', 'Arithmetic on a *_minor value outside Money. Use Money::add, sub or mul.'],
];
if ($inWaybill) {
    $rules[] = ['/\bInputRun\\\\|[\'"]input-run\//', 'WaybillSafe must not import or reference InputRun.'];
}
if ($inInputRun) {
    $rules[] = ['/\bWaybillSafe\\\\|[\'"]waybill-safe\//', 'InputRun must not import or reference WaybillSafe.'];
}

foreach (hook_code_lines($text) as [$n, $line]) {
    foreach ($rules as [$pattern, $message]) {
        if (preg_match($pattern, $line) === 1) {
            hook_block(SB_HOOK, 'R12.2', $rel, $message, $n);
        }
    }
}
exit(0);
