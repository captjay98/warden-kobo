<?php

declare(strict_types=1);

/**
 * Hook: no-float-money (R12.1).
 * Blocks float, double or decimal for money: migration columns whose name looks like money, and PHP float
 * declarations, casts and floatval() on lines that name money. Tests are exempt (they must be able to prove
 * that a float is refused).
 */

require __DIR__ . '/lib.php';

const NFM_HOOK = 'no-float-money';

$input = hook_tool_input(hook_read_payload());
$paths = hook_paths($input); // never empty: blocks when no path is found
$rel = hook_rel_path($paths[0]);
if (hook_exempt($rel) || !str_ends_with($rel, '.php') || str_contains($rel, '/tests/') || str_starts_with($rel, 'tests/')) {
    exit(0);
}
$text = hook_added_text($input);

if (preg_match('#(^|/)database/migrations/#', $rel) === 1) {
    foreach (hook_code_lines($text) as [$n, $line]) {
        if (preg_match('/\$table->(float|double|decimal|unsignedDecimal|unsignedFloat|unsignedDouble)\(\s*[\'"]([^\'"]+)[\'"]/', $line, $m) === 1
            && preg_match(HOOK_MONEY_WORDS, $m[2]) === 1) {
            hook_block(NFM_HOOK, 'R12.1', $rel, "money column '{$m[2]}' uses {$m[1]}(). Money is a bigInteger named *_minor (kobo).", $n);
        }
    }
    exit(0);
}

foreach (hook_code_lines($text) as [$n, $line]) {
    if (preg_match(HOOK_MONEY_WORDS, $line) !== 1) {
        continue;
    }
    if (preg_match('/\b(float|double)\s+\$|:\s*\??(float|double)\b|\((float|double)\)|\b(floatval|doubleval)\s*\(/', $line) === 1) {
        hook_block(NFM_HOOK, 'R12.1', $rel, 'float or double used on a money value. Use the Money value object (integer kobo).', $n);
    }
}
exit(0);
