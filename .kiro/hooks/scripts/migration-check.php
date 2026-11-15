<?php

declare(strict_types=1);

/**
 * Hook: migration-check (R12.3).
 * In migrations: a column whose name looks like money must be bigInteger (or unsignedBigInteger) and named *_minor;
 * a column holding a code or a pin must be named *_hash (codes are stored hashed, R7.1).
 * Names that clearly are not stored money or secrets (basis points, timestamps, currency_code) are allowed.
 */

require __DIR__ . '/lib.php';

const MC_HOOK = 'migration-check';
const MC_ALLOWED_SUFFIX = '/_(bps|at|id|ids|count|ref|hash|version|status|key)$/';
const MC_ALLOWED_CODES = ['currency_code', 'country_code', 'postal_code', 'zip_code', 'status_code', 'error_code', 'http_code', 'reason_code'];

$input = hook_tool_input(hook_read_payload());
$paths = hook_paths($input); // never empty: blocks when no path is found
$rel = hook_rel_path($paths[0]);
if (hook_exempt($rel) || preg_match('#(^|/)database/migrations/#', $rel) !== 1 || !str_ends_with($rel, '.php')) {
    exit(0);
}

foreach (hook_code_lines(hook_added_text($input)) as [$n, $line]) {
    if (preg_match('/\$table->(\w+)\(\s*[\'"]([A-Za-z0-9_]+)[\'"]/', $line, $m) !== 1) {
        continue;
    }
    [$type, $name] = [$m[1], strtolower($m[2])];
    $isMoney = preg_match('/(amount|price|fee|balance|total|kobo|naira|minor)/', $name) === 1
        && preg_match(MC_ALLOWED_SUFFIX, $name) !== 1;
    if ($isMoney) {
        if (!in_array($type, ['bigInteger', 'unsignedBigInteger'], true)) {
            hook_block(MC_HOOK, 'R12.3', $rel, "money column '{$name}' is {$type}. It must be bigInteger.", $n);
        }
        if (!str_ends_with($name, '_minor')) {
            hook_block(MC_HOOK, 'R12.3', $rel, "money column '{$name}' must be named *_minor.", $n);
        }
    }

    $segments = explode('_', $name);
    $isSecret = array_intersect($segments, ['code', 'codes', 'pin', 'pins']) !== [] && !in_array($name, MC_ALLOWED_CODES, true);
    if ($isSecret && !str_ends_with($name, '_hash')) {
        hook_block(MC_HOOK, 'R12.3', $rel, "column '{$name}' looks like a code or pin. Store it hashed and name it *_hash.", $n);
    }
}
exit(0);
