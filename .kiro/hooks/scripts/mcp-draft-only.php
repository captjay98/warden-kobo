<?php

declare(strict_types=1);

/**
 * Hook: mcp-draft-only (R12.5, R20.4, design 19.10b).
 * For MCP code (packages/warden-kobo/src/Mcp/**, any app/Mcp/**, any app/Agent/Tools/**), blocks anything that
 * could approve, execute or move money: forbidden collaborators and method names (static or dynamic), tool
 * class or tool names containing a denied word, and input field names that look like an account or recipient.
 * DraftGateway.php is the only file allowed to reference Warden, and only draft, previewPayload and cancelDraft.
 *
 * Open point for the spec: design 19.4 says no InputRun field may be named like a price, total or supplier, but
 * the tool table lists search_catalog(query, max_price_naira?). This hook blocks the exact names price, total,
 * fee and supplier (and *_naira forms of price and total) in input-run/ and allows max_price_naira, which is a
 * search filter, not an order value. Confirm that reading with the spec owner.
 */

require __DIR__ . '/lib.php';

const MDO_HOOK = 'mcp-draft-only';
const MDO_DENIED_SEGMENTS = ['approve', 'execute', 'pay', 'payment', 'release', 'reject', 'dispute', 'resolve', 'dispatch', 'arrive', 'arrival', 'code', 'codes', 'account', 'payout', 'time', 'clock', 'advance', 'break', 'naive', 'demo'];
const MDO_DENIED_METHODS = 'approve|execute|apply|placeHold|capture|refund|freeze|releaseFrozen|advance|issue|enter';
/** The only files that may reach Warden (the draft door) and the only file that may name `issue` (a connection token, not a code). */
const MDO_GATEWAY_FILES = ['packages/warden-kobo/src/Mcp/Gateway/DraftGateway.php', 'packages/warden-kobo/src/Mcp/DraftGateway.php'];
const MDO_TOKEN_ISSUER_FILE = 'packages/warden-kobo/src/Mcp/Auth/ConnectionTokens.php';
const MDO_DRAFT_GATEWAY_ALLOWED = ['draft', 'previewPayload', 'cancelDraft'];

$input = hook_tool_input(hook_read_payload());
$paths = hook_paths($input); // never empty: blocks when no path is found
$rel = hook_rel_path($paths[0]);
$inScope = preg_match('#^packages/warden-kobo/src/Mcp/#', $rel) === 1
    || preg_match('#(^|/)app/Mcp/#', $rel) === 1
    || preg_match('#(^|/)app/Agent/Tools/#', $rel) === 1;
if (hook_exempt($rel) || !$inScope || !str_ends_with($rel, '.php')) {
    exit(0);
}
$isGateway = in_array($rel, MDO_GATEWAY_FILES, true);
$deniedMethods = $rel === MDO_TOKEN_ISSUER_FILE ? str_replace('|issue|', '|', '|' . MDO_DENIED_METHODS . '|') : MDO_DENIED_METHODS;
$deniedMethods = trim($deniedMethods, '|');
$text = hook_added_text($input);

/** @return list<string> */
function mdo_segments(string $identifier): array
{
    $spaced = preg_replace('/(?<=[a-z0-9])(?=[A-Z])|_|-/', ' ', $identifier) ?? $identifier;
    return array_values(array_filter(explode(' ', strtolower($spaced))));
}

foreach (hook_code_lines($text) as [$n, $line]) {
    if ($isGateway) {
        if (preg_match_all('/Warden::(\w+)/', $line, $mm) > 0) {
            foreach ($mm[1] as $method) {
                if (!in_array($method, MDO_DRAFT_GATEWAY_ALLOWED, true)) {
                    hook_block(MDO_HOOK, 'R20.4', $rel, "DraftGateway may call only draft, previewPayload and cancelDraft on Warden, not '{$method}'.", $n);
                }
            }
        }
    } elseif (preg_match('/\bWardenKobo\\\\(Warden\\\\Warden|Escrow\\\\|Kobo\\\\)|\b(Warden|Escrow|Kobo)::|\b(CodeIssuer|CodeEntry)\b|Workspace::advance/', $line) === 1) {
        hook_block(MDO_HOOK, 'R20.4', $rel, 'MCP code must not reference Warden, Escrow, Kobo, CodeIssuer, CodeEntry or Workspace::advance. Use DraftGateway.', $n);
    }

    if (preg_match('/(?<![\w$])(Invites|CarrierLinks|Grants|Parties|PartyGate)(?![\w\\\\])/', $line, $pm) === 1) {
        hook_block(MDO_HOOK, 'R22', $rel, "MCP code must not reference {$pm[1]}: claiming an invite, adding a party, creating a grant or acting as a party is a person's action, not an AI's.", $n);
    }
    if (preg_match('/(?:->|::)\s*(' . $deniedMethods . ')\s*\(/', $line, $m) === 1) {
        hook_block(MDO_HOOK, 'R20.4', $rel, "MCP code must not call '{$m[1]}'. Tools may only read, explain, preview, and draft, revise or cancel open drafts.", $n);
    }
    if (preg_match('/call_user_func(_array)?\s*\(|->\{|::\{|\$\w+\s*\(\s*\)\s*;\s*\/\/\s*dynamic/', $line) === 1) {
        hook_block(MDO_HOOK, 'R20.4', $rel, 'Dynamic method calls are not allowed in MCP code (they hide what a tool can reach).', $n);
    }
    if (preg_match('/DB::table\(\s*[\'"]kobo_/', $line) === 1) {
        hook_block(MDO_HOOK, 'R20.4', $rel, 'MCP code must not touch kobo_* tables.', $n);
    }

    if (preg_match('/\bclass\s+(\w+)/', $line, $m) === 1) {
        $bad = array_intersect(mdo_segments($m[1]), MDO_DENIED_SEGMENTS);
        if ($bad !== []) {
            hook_block(MDO_HOOK, 'R20.17', $rel, "tool or class name '{$m[1]}' contains a denied word: " . implode(', ', $bad) . '.', $n);
        }
    }
    if (preg_match('/(?:\$name\s*=\s*|#\[Name\(\s*)[\'"]([a-z0-9_-]+)[\'"]/i', $line, $m) === 1) {
        $bad = array_intersect(mdo_segments($m[1]), MDO_DENIED_SEGMENTS);
        if ($bad !== []) {
            hook_block(MDO_HOOK, 'R20.17', $rel, "tool name '{$m[1]}' contains a denied word: " . implode(', ', $bad) . '.', $n);
        }
    }

    if (preg_match_all('/[\'"]([a-z][a-z0-9_]*)[\'"]/', $line, $mm) > 0) {
        foreach ($mm[1] as $field) {
            if (preg_match('/account|recipient|payee|beneficiary|bank|iban|payout/i', $field) === 1) {
                hook_block(MDO_HOOK, 'R20.5', $rel, "input field '{$field}' looks like an account or recipient. A tool must never accept where money goes.", $n);
            }
            if (str_starts_with($rel, 'input-run/') && preg_match('/^(price|total|fee|supplier|unit_price|price_naira|total_naira|fee_naira)$/', $field) === 1) {
                hook_block(MDO_HOOK, 'R20.5', $rel, "InputRun tool field '{$field}' would let the agent set a price. Prices come from the catalog.", $n);
            }
        }
    }
}
exit(0);
