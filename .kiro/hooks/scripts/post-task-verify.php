<?php

declare(strict_types=1);

/**
 * Hook script: post-task-verify (PostTaskExec). A spec task just finished; prove it.
 * Runs the hook suite, then `composer test` in each project that has uncommitted changes (package, waybill-safe,
 * input-run). PostTaskExec cannot block, so a failure is reported on stderr and exit 1, which Kiro shows as a warning.
 *
 *   php .kiro/hooks/scripts/post-task-verify.php             run
 *   php .kiro/hooks/scripts/post-task-verify.php --dry-run   list what would run
 */

$root = dirname(__DIR__, 3);
chdir($root);
$dry = in_array('--dry-run', $argv, true);

$changed = [];
exec('git status --porcelain 2>/dev/null', $changed);
$projects = ['packages/warden-kobo', 'waybill-safe', 'input-run'];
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

$failed = 0;
foreach ($steps as [$label, $cmd, $dir]) {
    if ($dry) {
        echo "would run: {$label}: {$cmd} (in {$dir})\n";
        continue;
    }
    $out = [];
    exec('cd ' . escapeshellarg($dir) . ' && ' . $cmd . ' 2>&1', $out, $code);
    echo ($code === 0 ? 'PASS ' : 'FAIL ') . $label . "\n";
    if ($code !== 0) {
        $failed++;
        echo implode("\n", array_slice($out, -25)) . "\n";
    }
}
if ($failed > 0) {
    fwrite(STDERR, "post-task-verify: {$failed} step(s) failed. The task is not done until they pass.\n");
    exit(1);
}
exit(0);
