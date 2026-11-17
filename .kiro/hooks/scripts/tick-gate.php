<?php

declare(strict_types=1);

/**
 * Hook: tick-gate (PreToolUse, write tools). A task in .kiro/specs/<spec>/tasks.md may be ticked (`- [ ]` to `- [x]`)
 * only when the tests were green on THIS tree. post-task-verify.php (which stop-gate runs) records a fingerprint of the
 * tree in .kiro/hooks/logs/green.json when every step passes; gate-lib.php defines what the tree is (and that editing
 * the spec, docs/ or the hook logs does not change it). A tick is blocked when no green run is recorded or the
 * fingerprint differs from the current tree. Un-ticking and every other edit of tasks.md are always allowed, and so is
 * a rewrite that adds no tick line that was not already ticked in the file.
 * Ticks through the shell are blocked by protect-kiro, which keeps this gate from being walked around.
 */

require __DIR__ . '/lib.php';
require __DIR__ . '/gate-lib.php';

const TG_HOOK = 'tick-gate';
const TG_RULE = 'tasks.md';

/** @return list<string> normalised ticked task lines */
function tg_ticked_lines(string $text): array
{
    $out = [];
    foreach (preg_split('/\R/', $text) ?: [] as $line) {
        if (preg_match('/^\s*[-*]\s*\[[xX]\]/', $line) === 1) {
            $out[] = (string) preg_replace('/\s+/', ' ', preg_replace('/\[X\]/', '[x]', trim($line)));
        }
    }
    return $out;
}

$input = hook_tool_input(hook_read_payload());
$paths = array_map('hook_collapse_path', hook_all_paths($input));
$specPaths = array_values(array_filter($paths, static fn (string $p): bool => preg_match('#^\.kiro/specs/[^/]+/tasks\.md$#i', $p) === 1));
if ($specPaths === []) {
    exit(0);
}
if (count($paths) > 1) {
    hook_fail('one call writes ' . count($paths) . ' files including a tasks.md (' . implode(', ', $paths) . '). Write tasks.md on its own so a tick can be checked');
}
$rel = $specPaths[0];

$added = tg_ticked_lines(hook_added_text($input));
if ($added === []) {
    exit(0);
}
$onDisk = is_file(hook_root() . '/' . $rel) ? tg_ticked_lines((string) file_get_contents(hook_root() . '/' . $rel)) : [];
if (array_diff($added, $onDisk) === []) {
    exit(0); // nothing newly ticked: only lines that are already ticked in the file
}

$recorded = gate_recorded_green();
if ($recorded === null) {
    hook_block(TG_HOOK, TG_RULE, $rel, 'no green test run is recorded for this tree. Run `php .kiro/hooks/scripts/post-task-verify.php`; tick the task only after it passes.');
}
try {
    $now = gate_tree_fingerprint();
} catch (RuntimeException $e) {
    hook_fail('cannot fingerprint the tree to check the tick: ' . $e->getMessage());
}
if (!hash_equals($recorded, $now)) {
    hook_block(TG_HOOK, TG_RULE, $rel, 'the code changed since the last green run. Run `php .kiro/hooks/scripts/post-task-verify.php` again; tick the task only after it passes.');
}
exit(0);
