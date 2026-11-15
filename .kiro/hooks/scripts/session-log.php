<?php

declare(strict_types=1);

/**
 * Hook script: session-log (Stop). Appends one line per finished agent turn to .kiro/hooks/logs/sessions.jsonl:
 * time, session id, git head, tasks ticked and open, and the number of hook blocks so far. The Kiro usage tracker
 * (docs/kiro-usage-tracker.md) points at this file as contemporaneous evidence. Never blocks and never fails the turn.
 */

$root = dirname(__DIR__, 3);
$raw = stream_get_contents(STDIN);
$data = is_string($raw) ? json_decode($raw, true) : null;
$session = is_array($data) && is_string($data['session_id'] ?? null) ? $data['session_id'] : 'unknown';

$tasks = (string) @file_get_contents($root . '/.kiro/specs/warden-kobo/tasks.md');
$head = trim((string) @shell_exec('git -C ' . escapeshellarg($root) . ' rev-parse --short HEAD 2>/dev/null'));
$blocksFile = $root . '/.kiro/hooks/logs/blocks.jsonl';
$blocks = is_file($blocksFile) ? count(file($blocksFile, FILE_SKIP_EMPTY_LINES) ?: []) : 0;

$line = json_encode([
    'at' => gmdate('c'),
    'session' => $session,
    'head' => $head,
    'ticked' => preg_match_all('/^- \[x\] /m', $tasks),
    'open' => preg_match_all('/^- \[ \] /m', $tasks),
    'blocks' => $blocks,
], JSON_UNESCAPED_SLASHES);

$dir = $root . '/.kiro/hooks/logs';
if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
}
if (getenv('HOOK_TEST') !== '1') {
    @file_put_contents($dir . '/sessions.jsonl', $line . "\n", FILE_APPEND | LOCK_EX);
} else {
    echo $line . "\n";
}
exit(0);
