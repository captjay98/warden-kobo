<?php

declare(strict_types=1);

/**
 * Hook script: devlog-auto (Stop). When new commits exist since the last one it recorded, appends one "[auto]" entry to
 * docs/devlog.md (before the "## Next" section) with the time, the commit subjects and the change in tasks ticked.
 * It adds facts only; the story ("what we learned") is still written by a person or by the agent.
 * State lives in .kiro/hooks/logs/devlog.state (head, ticked). First run records the current head and writes nothing.
 * Never blocks and never fails the turn. HOOK_TEST=1 prints the entry instead of writing it.
 */

$root = dirname(__DIR__, 3);
$state = $root . '/.kiro/hooks/logs/devlog.state';
$devlog = $root . '/docs/devlog.md';

function git(string $root, string $args): string
{
    return trim((string) @shell_exec('git -C ' . escapeshellarg($root) . ' ' . $args . ' 2>/dev/null'));
}

$head = git($root, 'rev-parse --short HEAD');
$tasks = (string) @file_get_contents($root . '/.kiro/specs/warden-kobo/tasks.md');
$ticked = (int) preg_match_all('/^- \[x\] /m', $tasks);
$open = (int) preg_match_all('/^- \[ \] /m', $tasks);
if ($head === '' || !is_file($devlog)) {
    exit(0);
}
$test = getenv('HOOK_TEST') === '1';
$save = static function () use ($state, $head, $ticked, $test): void {
    if (!$test) {
        @mkdir(dirname($state), 0775, true);
        @file_put_contents($state, json_encode(['head' => $head, 'ticked' => $ticked]) . "\n");
    }
};

$prev = is_file($state) ? json_decode((string) file_get_contents($state), true) : null;
if (!is_array($prev) || !is_string($prev['head'] ?? null)) {
    $save();
    exit(0);
}
if ($prev['head'] === $head) {
    exit(0);
}

$subjects = git($root, 'log --format=%s --reverse ' . escapeshellarg($prev['head'] . '..' . $head));
if ($subjects === '') {
    $save(); // history was rewritten; resync without writing
    exit(0);
}
$lines = array_map(static fn (string $s): string => '- ' . $s, explode("\n", $subjects));
$delta = $ticked - (int) ($prev['ticked'] ?? $ticked);
$entry = "**[auto] " . gmdate('d M H:i') . " UTC.** " . count($lines) . ' commit' . (count($lines) === 1 ? '' : 's')
    . ", tasks ticked {$ticked} of " . ($ticked + $open) . ($delta !== 0 ? sprintf(' (%+d)', $delta) : '') . ".\n"
    . implode("\n", $lines) . "\n\n";

if ($test) {
    echo $entry;
    exit(0);
}
$text = (string) file_get_contents($devlog);
$pos = strpos($text, "\n## Next");
$text = $pos === false ? rtrim($text) . "\n\n" . $entry : substr($text, 0, $pos + 1) . $entry . substr($text, $pos + 1);
@file_put_contents($devlog, $text, LOCK_EX);
$save();
exit(0);
