<?php

declare(strict_types=1);

/**
 * Hook script: post-task-verify (PostTaskExec; stop-gate runs it too, on Stop). A spec task just finished; prove it.
 * Runs the hook suite, then `composer test` in each project that has uncommitted changes (package, waybill-safe,
 * input-run). PostTaskExec cannot block, so a failure is reported on stderr and exit 1, which Kiro shows as a warning.
 *
 * Green run for tick-gate: when EVERY step passes and the tree did not change while the steps ran, it records a
 * fingerprint of the tree in .kiro/hooks/logs/green.json (see gate-lib.php for what the tree is). tick-gate lets a
 * task be ticked in tasks.md only while that fingerprint still equals the current tree. A failing run, or a tree
 * that changed during the run, deletes green.json: nothing stays green by accident.
 *
 *   php .kiro/hooks/scripts/post-task-verify.php             run
 *   php .kiro/hooks/scripts/post-task-verify.php --dry-run   list what would run
 */

require __DIR__ . '/gate-lib.php';

$root = gate_root();
chdir($root);
$dry = in_array('--dry-run', $argv, true);

$changed = [];
exec('git status --porcelain 2>/dev/null', $changed);
$projects = ['packages/warden-kobo', 'waybill-safe', 'input-run', 'mai-gida'];
$touched = [];
foreach ($projects as $p) {
    foreach ($changed as $line) {
        if (str_contains($line, $p . '/')) {
            $touched[] = $p;
            break;
        }
    }
}

$steps = [['hook suite', 'php .kiro/hooks/tests/run.php', $root]];
foreach ($touched as $p) {
    $steps[] = ["composer test ({$p})", 'composer test', $root . '/' . $p];
}

if ($dry) {
    foreach ($steps as [$label, $cmd, $dir]) {
        echo "would run: {$label}: {$cmd} (in {$dir})\n";
    }
    echo "would record: .kiro/hooks/logs/green.json with the tree fingerprint, if every step passes and the tree is unchanged\n";
    exit(0);
}

try {
    $before = gate_tree_fingerprint($root);
} catch (RuntimeException $e) {
    $before = null;
    fwrite(STDERR, 'post-task-verify: ' . $e->getMessage() . ". No green run can be recorded.\n");
}

$failed = 0;
$lines = [];
foreach ($steps as [$label, $cmd, $dir]) {
    $out = [];
    exec('cd ' . escapeshellarg($dir) . ' && ' . $cmd . ' 2>&1', $out, $code);
    $lines[] = ($code === 0 ? 'PASS ' : 'FAIL ') . $label;
    echo end($lines) . "\n";
    if ($code !== 0) {
        $failed++;
        echo implode("\n", array_slice($out, -25)) . "\n";
    }
}

// A failing or doubtful run must not leave an older green behind.
$file = gate_green_file();
if ($failed > 0) {
    @unlink($file);
    fwrite(STDERR, "post-task-verify: {$failed} step(s) failed. The task is not done and may not be ticked.\n");
    exit(1);
}
try {
    $after = gate_tree_fingerprint($root);
} catch (RuntimeException) {
    $after = null;
}
if ($before === null || $after === null || $before !== $after) {
    @unlink($file);
    fwrite(STDERR, "post-task-verify: every step passed, but the tree changed while they ran (or could not be read), so this is not recorded as green. Run it again once nothing is being edited.\n");
    exit(1);
}
gate_record_green($before, $lines);
echo "post-task-verify: green on this tree. A task may now be ticked in tasks.md until the code changes again.\n";
exit(0);
