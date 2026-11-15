<?php

declare(strict_types=1);

/**
 * Hook: package-vocabulary (roles.md, R3.1).
 * The package knows only the neutral roles (proposer, approver, buyer, seller, carrier, origin, destination,
 * resolver). For package code under src, config, database, resources and routes, blocks added text that names an
 * app word: vendor, park, feed mill, farmer, farm gate, haulage, waybill, inputrun. Same word list and scope as
 * tests/Arch/BoundaryTest.php, so the write is refused before the arch test would fail in CI. Comments count: the
 * rule says package code "never contains" these words. "vendor/" and "vendor\" are Composer's, not an app word.
 */

require __DIR__ . '/lib.php';

const PV_HOOK = 'package-vocabulary';
const PV_APP_WORDS = '/\b(vendor|park|parks|feed\s*mill|farmer|farm\s*gate|haulage|waybill|waybillsafe|inputrun|input-run)\b/i';

$input = hook_tool_input(hook_read_payload());
$paths = hook_paths($input); // never empty: blocks when no path is found
$rel = hook_rel_path($paths[0]);
if (hook_exempt($rel)
    || preg_match('#^packages/warden-kobo/(src|config|database|resources|routes)/#', $rel) !== 1
    || preg_match('/\.(php|js|css)$/', $rel) !== 1) {
    exit(0);
}
$text = hook_added_text($input);

foreach (preg_split('/\R/', $text) ?: [] as $i => $line) {
    $clean = (string) preg_replace('#vendor/|vendor\\\\#i', '', $line);
    if (preg_match(PV_APP_WORDS, $clean, $m) === 1) {
        hook_block(
            PV_HOOK,
            'roles.md',
            $rel,
            "package code must stay neutral: \"{$m[0]}\" is an app word. Use the role name (proposer, approver, buyer, seller, carrier, origin, destination, resolver); the app labels it in config/roles.php.",
            $i + 1,
        );
    }
}
exit(0);
