<?php

declare(strict_types=1);

/**
 * Hook script: build-state (SessionStart). Prints where the build stands, so a new session starts from durable state
 * instead of memory: branch and last 5 commits, uncommitted file count, the open tasks of every spec in .kiro/specs
 * (id and first 80 characters), the last entry of docs/devlog.md, whether tick-gate would allow a tick right now, and
 * whether other kiro-cli processes are running in this repo (working directory match). STDOUT is added to the
 * session's context, so the output stays under about 40 lines. Never blocks and never fails: any error prints nothing
 * for that part and the exit code is always 0.
 *
 *   php .kiro/hooks/scripts/build-state.php
 */

require __DIR__ . '/gate-lib.php';

$root = gate_root();

function bs_run(string $cmd): string
{
    return trim((string) @shell_exec($cmd . ' 2>/dev/null'));
}

function bs_cut(string $s, int $max): string
{
    $s = trim((string) preg_replace('/\s+/', ' ', str_replace('**', '', $s)));
    return mb_strlen($s) > $max ? rtrim(mb_substr($s, 0, $max - 1)) . '…' : $s;
}

/** @return list<string> */
function bs_commits(string $root): array
{
    $log = bs_run('git -C ' . escapeshellarg($root) . ' log --oneline -n 5');
    return $log === '' ? ['(no commits yet)'] : array_map(static fn (string $l): string => bs_cut($l, 110), explode("\n", $log));
}

/** @return array<string, list<array{string, string}>> spec => open [id, text] */
function bs_open_tasks(string $root): array
{
    $out = [];
    $files = glob($root . '/.kiro/specs/*/tasks.md') ?: [];
    sort($files);
    foreach ($files as $f) {
        preg_match_all('/^\s*[-*] \[ \] (\S+)\s+(.*)$/m', (string) file_get_contents($f), $m, PREG_SET_ORDER);
        $out[basename(dirname($f))] = array_map(static fn (array $x): array => [rtrim($x[1], '.'), bs_cut($x[2], 80)], $m);
    }
    return $out;
}

function bs_last_devlog(string $root): string
{
    $file = $root . '/docs/devlog.md';
    if (!is_file($file)) {
        return '(docs/devlog.md does not exist)';
    }
    $entry = '';
    foreach (preg_split('/\R{2,}/', (string) file_get_contents($file)) ?: [] as $para) {
        if (preg_match('/^\*\*\[[a-z]+\]/', ltrim($para)) === 1) {
            $entry = $para;
        }
    }
    return $entry === '' ? '(no entries yet)' : bs_cut($entry, 300);
}

/** Process ids of this process and its ancestors, so this session is never reported as "another". @return list<int> */
function bs_ancestors(): array
{
    $ids = [];
    $pid = getmypid();
    for ($i = 0; $i < 12 && $pid > 1; $i++) {
        $ids[] = $pid;
        $pid = (int) bs_run('ps -o ppid= -p ' . $pid);
    }
    return $ids;
}

/** @return list<string> lines about other kiro-cli processes whose working directory is this repo */
function bs_other_sessions(string $root): array
{
    $ps = bs_run('ps -axo pid=,command=');
    if ($ps === '') {
        return ['unknown (ps gave nothing)'];
    }
    $mine = bs_ancestors();
    $cand = [];
    foreach (explode("\n", $ps) as $line) {
        if (preg_match('/^\s*(\d+)\s+(.*)$/', $line, $m) !== 1 || in_array((int) $m[1], $mine, true)) {
            continue;
        }
        $cmd = $m[2];
        $kind = match (true) {
            str_contains($cmd, 'tui.js') => 'chat (tui)',
            str_contains($cmd, 'acp-server.js') => 'agent server',
            preg_match('#(^|/)kiro-cli(\s|$)#', $cmd) === 1 => 'kiro-cli',
            default => null,
        };
        if ($kind !== null) {
            $cand[(int) $m[1]] = $kind;
        }
    }
    if ($cand === []) {
        return ['none'];
    }
    if (bs_run('command -v lsof') === '') {
        return ['unknown (lsof not available to read working directories)'];
    }
    $real = (string) realpath($root);
    $cwds = bs_run('lsof -a -d cwd -Fpn -p ' . implode(',', array_keys($cand)));
    $found = [];
    $pid = 0;
    foreach (explode("\n", $cwds) as $l) {
        if (str_starts_with($l, 'p')) {
            $pid = (int) substr($l, 1);
        } elseif (str_starts_with($l, 'n') && isset($cand[$pid])) {
            $dir = substr($l, 1);
            if ($dir === $root || $dir === $real || str_starts_with($dir, $root . '/') || str_starts_with($dir, $real . '/')) {
                $found[] = "pid {$pid} ({$cand[$pid]})";
            }
        }
    }
    return $found === [] ? ['none'] : [count($found) . ' other process(es) with this repo as working directory: ' . implode(', ', array_slice($found, 0, 6)) . '. Check before editing files they may also be editing.'];
}

try {
    $branch = bs_run('git -C ' . escapeshellarg($root) . ' branch --show-current');
    $dirty = (int) bs_run('git -C ' . escapeshellarg($root) . ' status --short | wc -l');
    echo '## Build state (' . gmdate('Y-m-d H:i') . " UTC). Trust this, not memory.\n";
    echo 'branch: ' . ($branch === '' ? '(detached)' : $branch) . ", uncommitted files: {$dirty}\n";
    echo "### last 5 commits\n" . implode("\n", bs_commits($root)) . "\n";

    $specs = bs_open_tasks($root);
    echo "### open tasks\n";
    if ($specs === []) {
        echo "no spec under .kiro/specs has a tasks.md\n";
    }
    $cap = max(3, intdiv(14, max(1, count($specs))));
    foreach ($specs as $name => $open) {
        echo "{$name}: " . count($open) . " open\n";
        foreach (array_slice($open, 0, $cap) as [$id, $text]) {
            echo "- {$id} {$text}\n";
        }
        if (count($open) > $cap) {
            echo '- ... and ' . (count($open) - $cap) . " more in .kiro/specs/{$name}/tasks.md\n";
        }
    }

    echo "### last devlog entry\n" . bs_last_devlog($root) . "\n";

    $recorded = gate_recorded_green();
    try {
        $state = $recorded === null ? 'no green run recorded: ticking a task is blocked until post-task-verify passes'
            : (hash_equals($recorded, gate_tree_fingerprint($root)) ? 'green on the current tree: a task may be ticked' : 'the tree changed since the last green run: run post-task-verify before ticking');
    } catch (RuntimeException) {
        $state = 'tree could not be fingerprinted';
    }
    echo "### gates\ntick-gate: {$state}\n";
    echo "### other kiro-cli sessions in this repo\n" . implode("\n", bs_other_sessions($root)) . "\n";
} catch (Throwable $e) {
    echo 'build-state: could not finish (' . $e->getMessage() . ")\n";
}
exit(0);
