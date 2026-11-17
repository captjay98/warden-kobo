<?php

declare(strict_types=1);

/**
 * Green-run helpers shared by post-task-verify.php (writes green.json), tick-gate.php (reads it) and the tests.
 * This file installs NO error handlers on purpose: post-task-verify also runs on Stop and PostTaskExec, where an
 * exit code of 2 must not come from a stray warning. tick-gate requires lib.php as well, which does fail closed.
 *
 * What "the tree" is (what a green run is green FOR): every file git can see (tracked, plus untracked and not
 * ignored), identified by its path and the sha1 of its CURRENT bytes, except
 *   - .kiro/specs/        so ticking a task, or editing the spec, never invalidates a green run;
 *   - .kiro/hooks/logs/   the hooks' own logs and green.json itself;
 *   - docs/               the devlog, usage log and review files are written all the time and are not code;
 *   - .agents/            other agents' task notes.
 * Everything else counts, including .kiro/hooks/** itself (changing a hook invalidates a green run) and the apps'
 * views and CSS. The commit is deliberately NOT part of it: a person committing the very tree that was green
 * leaves it green. Any other change, or a file deleted, added or edited, changes the fingerprint.
 * Only gitignored output (vendor, node_modules, build output, .env) is left out, because git ignores it.
 */

const GATE_FINGERPRINT_SKIP = ['.kiro/specs/', '.kiro/hooks/logs/', 'docs/', '.agents/'];

function gate_root(): string
{
    return dirname(__DIR__, 3);
}

/** Overrides (HOOK_GREEN_FILE, HOOK_FINGERPRINT) are honoured only in the tests, which set HOOK_TEST=1. */
function gate_green_file(): string
{
    $env = getenv('HOOK_GREEN_FILE');
    if (getenv('HOOK_TEST') === '1' && is_string($env) && $env !== '') {
        return $env;
    }
    return gate_root() . '/.kiro/hooks/logs/green.json';
}

/** @throws RuntimeException when git cannot list the tree: a fingerprint of nothing must never count as green. */
function gate_tree_fingerprint(?string $root = null): string
{
    $env = getenv('HOOK_FINGERPRINT');
    if (getenv('HOOK_TEST') === '1' && is_string($env) && $env !== '') {
        return $env;
    }
    $root ??= gate_root();
    $proc = proc_open(['git', '-C', $root, 'ls-files', '-c', '-o', '--exclude-standard', '-z'], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    if (!is_resource($proc)) {
        throw new RuntimeException('cannot start git to fingerprint the tree');
    }
    $list = (string) stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    if (proc_close($proc) !== 0 || $list === '') {
        throw new RuntimeException('git could not list the tree, so there is nothing to fingerprint');
    }
    $files = [];
    foreach (explode("\0", $list) as $f) {
        if ($f === '') {
            continue;
        }
        foreach (GATE_FINGERPRINT_SKIP as $skip) {
            if (str_starts_with($f, $skip)) {
                continue 2;
            }
        }
        $files[] = $f;
    }
    sort($files, SORT_STRING);
    $h = hash_init('sha1');
    foreach ($files as $f) {
        $p = $root . '/' . $f;
        $id = is_link($p) ? 'link:' . (string) readlink($p) : (is_file($p) ? (string) sha1_file($p) : 'gone');
        hash_update($h, $f . ':' . $id . "\n");
    }
    return hash_final($h);
}

/** @param list<string> $steps */
function gate_record_green(string $fingerprint, array $steps): void
{
    $file = gate_green_file();
    @mkdir(dirname($file), 0775, true);
    @file_put_contents($file, json_encode(['at' => gmdate('c'), 'fingerprint' => $fingerprint, 'steps' => $steps], JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
}

/** The recorded fingerprint, or null when there is no readable green run. */
function gate_recorded_green(): ?string
{
    $file = gate_green_file();
    $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    return is_array($data) && is_string($data['fingerprint'] ?? null) && $data['fingerprint'] !== '' ? $data['fingerprint'] : null;
}
