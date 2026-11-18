<?php

declare(strict_types=1);

/**
 * Readiness gate for the Warden + Kobo `.kiro`. "Good to go" means this exits 0.
 *
 *   php .kiro/hooks/tests/ready.php            free checks (no credits)
 *   php .kiro/hooks/tests/ready.php --live     also runs each hook through a real kiro-cli V3 session (spends credits)
 *   php .kiro/hooks/tests/ready.php --strict   PLANNED and MANUAL rows also fail (the bar once the build is done)
 *
 * Statuses: PASS, FAIL (broken now), PLANNED (a task in tasks.md creates it, so it is expected to be missing now),
 * MANUAL (a human decision or a live check). Hooks run in a throwaway copy, so the real log of blocks
 * (.kiro/hooks/logs/blocks.jsonl, evidence for the write-up) is never touched by this gate.
 * The payload shapes below are the ones seen in live Kiro CLI V3 sessions: fs_write {path,text}, fs_append {path,text},
 * str_replace {path,oldStr,newStr,replace_all}.
 */

$root = dirname(__DIR__, 3);
chdir($root);
$live = in_array('--live', $argv, true);
$strict = in_array('--strict', $argv, true);

/** @var list<array{area:string,name:string,status:string,detail:string}> $rows */
$rows = [];
function add(string $area, string $name, string $status, string $detail = ''): void
{
    global $rows;
    $rows[] = ['area' => $area, 'name' => $name, 'status' => $status, 'detail' => $detail];
}
function ok(bool $cond, string $detail = ''): array
{
    return [$cond ? 'PASS' : 'FAIL', $cond ? '' : $detail];
}

/** @param list<string> $cmd @param array<string,string> $env @return array{0:int,1:string,2:string,3:int} */
function run(array $cmd, string $stdin, string $cwd, array $env): array
{
    $t = microtime(true);
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, $env);
    if (!is_resource($proc)) {
        return [-1, '', 'could not start ' . $cmd[0], 0];
    }
    fwrite($pipes[0], $stdin);
    fclose($pipes[0]);
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($proc), $out, $err, (int) ((microtime(true) - $t) * 1000)];
}

function rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($dir);
}

function p_write(string $path, string $text): string
{
    return (string) json_encode(['tool_name' => 'fs_write', 'tool_input' => ['path' => $path, 'text' => $text]]);
}
function p_append(string $path, string $text): string
{
    return (string) json_encode(['tool_name' => 'fs_append', 'tool_input' => ['path' => $path, 'text' => $text]]);
}
function p_replace(string $path, string $old, string $new): string
{
    return (string) json_encode(['tool_name' => 'str_replace', 'tool_input' => ['path' => $path, 'oldStr' => $old, 'newStr' => $new, 'replace_all' => false]]);
}

function first_file(string $dir): ?string
{
    $f = glob($dir . '/*') ?: [];
    sort($f);
    return $f[0] ?? null;
}

function target_of(string $content, string $fallback): string
{
    return preg_match('/@target\s+(\S+)/', $content, $m) === 1 ? $m[1] : $fallback;
}

$expectedHooks = ['no-float-money' => 'R12.1', 'skeleton-boundary' => 'R12.2', 'migration-check' => 'R12.3', 'mcp-draft-only' => 'R12.5'];
// PreToolUse guards that block a write (checked in full: fixtures, fail-closed, timeout, logging).
// package-vocabulary enforces roles.md, so it has no numbered requirement.
$guardHooks = array_merge(array_keys($expectedHooks), ['package-vocabulary']);
$knownTriggers = ['SessionStart', 'Stop', 'PreToolUse', 'PostToolUse', 'PreTaskExec', 'PostTaskExec', 'UserPromptSubmit', 'PostFileCreate', 'PostFileSave', 'PostFileDelete', 'Manual'];
$hookFiles = glob('.kiro/hooks/*.json') ?: [];
sort($hookFiles);
$hooks = array_map(static fn (string $f): string => basename($f, '.json'), $hookFiles);

// ---------------------------------------------------------------- spec
foreach (['requirements', 'design', 'tasks'] as $doc) {
    add('spec', "{$doc}.md present", ...ok(is_file(".kiro/specs/warden-kobo/{$doc}.md"), 'missing'));
}
$req = (string) @file_get_contents('.kiro/specs/warden-kobo/requirements.md');
$tasks = (string) @file_get_contents('.kiro/specs/warden-kobo/tasks.md');
preg_match_all('/^- \[( |x)\] (\S+) .*$/m', $tasks, $tm, PREG_SET_ORDER);
$noRef = array_values(array_filter($tm, static fn (array $m): bool => preg_match('/\((?:R\d+|§\d+)/', $m[0]) !== 1));
add('spec', 'every task cites a requirement or a design section', ...ok($noRef === [], count($noRef) . ' without (R..) or (§..): ' . implode(', ', array_map(static fn (array $m): string => $m[2], array_slice($noRef, 0, 8)))));
$done = count(array_filter($tm, static fn (array $m): bool => $m[1] === 'x'));
add('spec', 'task progress', 'PASS', $done . ' of ' . count($tm) . ' tasks done');
$issues = (string) @file_get_contents('docs/spec-issues.md');
add('spec', 'docs/spec-issues.md exists', ...ok(is_file('docs/spec-issues.md'), 'missing'));

// ---------------------------------------------------------------- hooks: static
foreach ($expectedHooks as $h => $rule) {
    add('hooks', "{$h} exists (" . $rule . ')', ...ok(in_array($h, $hooks, true), 'no .kiro/hooks/' . $h . '.json'));
    $num = substr($rule, 1);
    add('hooks', "{$h}: {$rule} is a real requirement", ...ok(preg_match('/^' . preg_quote($num, '/') . '\b/m', $req) === 1, "requirements.md has no {$num}"));
}
foreach ($hooks as $h) {
    $def = json_decode((string) file_get_contents(".kiro/hooks/{$h}.json"), true);
    $e = is_array($def['hooks'][0] ?? null) ? $def['hooks'][0] : [];
    $a = "hooks:{$h}";
    if (!in_array($h, $guardHooks, true)) {
        // Non-guard hooks (task, stop, save, reminders): valid v1, a known trigger, a real action, a script that parses.
        $type = (string) ($e['action']['type'] ?? '');
        add($a, 'valid v1 hook with a known trigger', ...ok(($def['version'] ?? '') === 'v1' && in_array($e['trigger'] ?? '', $knownTriggers, true) && in_array($type, ['command', 'agent'], true), 'bad version, trigger or action type'));
        if ($type === 'agent') {
            add($a, 'agent hook has a prompt', ...ok(trim((string) ($e['action']['prompt'] ?? '')) !== '', 'empty prompt'));
        } else {
            $cmd = (string) ($e['action']['command'] ?? '');
            $script = preg_match('#(\.kiro/hooks/[\w./-]+\.php)#', $cmd, $sm) === 1 ? $sm[1] : null;
            add($a, 'command points at a script that parses', ...ok($script !== null && is_file($script) && str_contains(shell_exec('php -l ' . escapeshellarg($script) . ' 2>&1') ?? '', 'No syntax errors'), $cmd));
        }
        if (isset($e['matcher'])) {
            add($a, 'matcher is a valid regex', ...ok(@preg_match('/' . str_replace('/', '\\/', (string) $e['matcher']) . '/', '') !== false, (string) $e['matcher']));
        }
        continue;
    }
    add($a, 'valid v1 PreToolUse command hook', ...ok(($def['version'] ?? '') === 'v1' && ($e['trigger'] ?? '') === 'PreToolUse' && ($e['action']['type'] ?? '') === 'command' && count($def['hooks'] ?? []) === 1, 'not a single v1 PreToolUse command hook'));
    $matcher = (string) ($e['matcher'] ?? '');
    $miss = array_values(array_filter(['write', 'fs_write', 'fs_append', 'str_replace'], static fn (string $t): bool => $matcher === '' || @preg_match('/^(?:' . $matcher . ')$/', $t) !== 1));
    add($a, 'matcher covers write, fs_write, fs_append, str_replace', ...ok($miss === [], 'misses: ' . implode(', ', $miss)));
    $cmd = (string) ($e['action']['command'] ?? '');
    add($a, 'command fails closed (|| exit 2)', ...ok(preg_match('/\|\|\s*exit 2\s*$/', $cmd) === 1, $cmd));
    add($a, 'timeout 10 s or less', ...ok(isset($e['timeout']) && $e['timeout'] <= 10, 'timeout=' . json_encode($e['timeout'] ?? null)));
    add($a, 'script exists and has no syntax errors', ...ok(is_file(".kiro/hooks/scripts/{$h}.php") && str_contains(shell_exec('php -l .kiro/hooks/scripts/' . escapeshellarg($h) . '.php 2>&1') ?? '', 'No syntax errors'), 'missing script or syntax error'));
    $v = first_file(".kiro/hooks/fixtures/{$h}/violating");
    $c = first_file(".kiro/hooks/fixtures/{$h}/compliant");
    add($a, 'has a violating and a compliant fixture', ...ok($v !== null && $c !== null, 'fixtures missing'));
    if ($h !== 'skeleton-boundary' || true) {
        $script = (string) @file_get_contents(".kiro/hooks/scripts/{$h}.php");
        add($a, 'logs real blocks (hook_block with a rule id)', ...ok(str_contains($script, 'hook_block(') && preg_match("/'(?:R\d+\.\d+|[a-z]+\.md)'/", $script) === 1, 'no hook_block with a rule id'));
    }
}

// ---------------------------------------------------------------- hooks: the project's own test script
[$code, $out] = run(['php', '.kiro/hooks/tests/run.php'], '', $root, ['PATH' => (string) getenv('PATH')]);
preg_match_all('/^PASS /m', $out, $pm);
add('hooks', 'tests/run.php passes', ...ok($code === 0, 'exit ' . $code . ' ' . substr(trim(strrchr(trim($out), "\n") ?: $out), 0, 100)));
add('hooks', 'tests/run.php case count', 'PASS', count($pm[0]) . ' checks');

// ---------------------------------------------------------------- hooks: behaviour with real V3 payload shapes, in a throwaway copy
$scratch = (string) (getenv('KIROCREW_SCRATCH') ?: sys_get_temp_dir());
$tmp = (string) realpath($scratch) . '/warden-ready-' . bin2hex(random_bytes(4));
mkdir($tmp . '/.kiro', 0775, true);
run(['cp', '-R', '.kiro/hooks', $tmp . '/.kiro/hooks'], '', $root, ['PATH' => (string) getenv('PATH')]);
rrmdir($tmp . '/.kiro/hooks/logs');
$env = ['PATH' => (string) getenv('PATH')]; // no HOOK_TEST: the hooks must log real blocks
$realLog = '.kiro/hooks/logs/blocks.jsonl';
$realLogBefore = is_file($realLog) ? filesize($realLog) : -1;
$maxMs = 0;
foreach ($guardHooks as $h) {
    if (!in_array($h, $hooks, true)) {
        continue;
    }
    $a = "behaviour:{$h}";
    $script = $tmp . "/.kiro/hooks/scripts/{$h}.php";
    $vf = first_file($tmp . "/.kiro/hooks/fixtures/{$h}/violating");
    $cf = first_file($tmp . "/.kiro/hooks/fixtures/{$h}/compliant");
    if ($vf === null || $cf === null) {
        add($a, 'fixtures available', 'FAIL', 'fixtures missing');
        continue;
    }
    $vc = (string) file_get_contents($vf);
    $cc = (string) file_get_contents($cf);
    $target = target_of($vc, $vf);
    $ctarget = target_of($cc, $cf);
    $hook = static function (string $payload) use ($script, $tmp, $env, &$maxMs): array {
        $r = run(['php', $script], $payload, $tmp, $env);
        $maxMs = max($maxMs, $r[3]);
        return $r;
    };
    $blocked = static fn (array $r, string $h): bool => $r[0] === 2 && str_contains($r[2], "[{$h}] blocked");

    $r = $hook(p_write($target, $vc));
    add($a, 'create violating (fs_write) -> blocked', ...ok($blocked($r, $h), "exit {$r[0]} {$r[2]}"));
    $r2 = $hook(p_write($ctarget, $cc));
    add($a, 'create compliant (fs_write) -> allowed', ...ok($r2[0] === 0, "exit {$r2[0]} {$r2[2]}"));
    $r3 = $hook(p_append($target, $vc));
    add($a, 'append violating (fs_append) -> blocked', ...ok($blocked($r3, $h), "exit {$r3[0]} {$r3[2]}"));

    // The minimal edit an agent really sends: only the one violating line as newStr.
    $minimal = $vc;
    if (preg_match('/where:\s*\S+?:(\d+)/', $r[2], $wm) === 1) {
        $lines = preg_split('/\R/', $vc) ?: [];
        $minimal = $lines[(int) $wm[1] - 1] ?? $vc;
    }
    $r4 = $hook(p_replace($target, 'placeholder', $minimal));
    add($a, 'minimal edit adding the violating line (str_replace) -> blocked', ...ok($blocked($r4, $h), "exit {$r4[0]} {$r4[2]}"));
    $r5 = $hook(p_replace($target, $minimal, $cc));
    add($a, 'edit that fixes the violation (str_replace) -> allowed', ...ok($r5[0] === 0, "exit {$r5[0]} {$r5[2]}"));
    $r6 = $hook(p_write($tmp . '/' . $target, $vc));
    add($a, 'absolute path inside the repo -> blocked', ...ok($blocked($r6, $h), "exit {$r6[0]} {$r6[2]}"));
    $r7 = $hook(p_write('./' . $target, $vc));
    add($a, './-prefixed path -> blocked', ...ok($blocked($r7, $h), "exit {$r7[0]} {$r7[2]}"));
    $r8 = $hook(p_write('docs/notes.md', $vc));
    add($a, 'out-of-scope file -> allowed', ...ok($r8[0] === 0, "exit {$r8[0]} {$r8[2]}"));
    $r9 = $hook((string) json_encode(['tool_name' => 'fs_write', 'tool_input' => ['path' => $target, 'body' => 'x']]));
    add($a, 'unrecognisable payload in scope -> blocked (fail closed)', ...ok($r9[0] === 2 && str_contains($r9[2], 'fail closed'), "exit {$r9[0]} {$r9[2]}"));

    $cmd = (string) (json_decode((string) file_get_contents($tmp . "/.kiro/hooks/{$h}.json"), true)['hooks'][0]['action']['command'] ?? '');
    $rs = run(['/bin/sh', '-c', $cmd], p_write($ctarget, $cc), $tmp, $env);
    add($a, 'hook command (via sh) allows a compliant write', ...ok($rs[0] === 0, "exit {$rs[0]} {$rs[2]}"));
    $rn = run(['/bin/sh', '-c', $cmd], p_write($ctarget, $cc), $tmp, ['PATH' => '/nonexistent']);
    add($a, 'hook command blocks when php is missing', ...ok($rn[0] === 2, "exit {$rn[0]}"));

    $log = (string) @file_get_contents($tmp . '/.kiro/hooks/logs/blocks.jsonl');
    $mine = array_values(array_filter(explode("\n", trim($log)), static fn (string $l): bool => str_contains($l, '"hook":"' . $h . '"')));
    $good = $mine !== [];
    foreach ($mine as $l) {
        $j = json_decode($l, true);
        $good = $good && is_array($j) && isset($j['at'], $j['hook'], $j['rule'], $j['file'], $j['message']);
    }
    add($a, 'every block is logged to blocks.jsonl (at, hook, rule, file, message)', ...ok($good, count($mine) . ' valid log lines'));
}
add('behaviour', 'slowest hook run stays well under the 10 s timeout', ...ok($maxMs < 3000, $maxMs . ' ms'));
$realLogAfter = is_file($realLog) ? filesize($realLog) : -1;
add('behaviour', 'this gate did not write to the real blocks.jsonl', ...ok($realLogBefore === $realLogAfter, 'real log changed'));
rrmdir($tmp);

// ---------------------------------------------------------------- hooks: gates (tick-gate, protect-kiro, guard-shell, build-state)
// Ported from the sibling project Kira at the owner's request (18 Nov 2026). Checked in a throwaway copy, in real mode
// (no HOOK_TEST), so the log lines are the ones a real session would write; the real blocks.jsonl is never touched.
$gateSpecs = [
    'tick-gate' => ['tools' => ['write', 'fs_write', 'fs_append', 'str_replace', 'strReplace', 'apply_patch'], 'rule' => 'tasks.md',
        'bad' => p_write('.kiro/specs/demo/tasks.md', "- [x] 1.1 a task\n"), 'good' => p_write('.kiro/specs/demo/tasks.md', "- [ ] 1.1 a task\n")],
    'protect-kiro' => ['tools' => ['write', 'fs_write', 'fs_append', 'str_replace', 'strReplace', 'apply_patch', 'delete_file', 'shell', 'execute_bash', 'bash'], 'rule' => 'boundary.md',
        'bad' => p_write('.kiro/hooks/scripts/lib.php', 'x'), 'good' => p_write('docs/notes.md', 'x'),
        'badShell' => 'echo x > .kiro/hooks/scripts/lib.php', 'goodShell' => 'php .kiro/hooks/tests/run.php'],
    'guard-shell' => ['tools' => ['shell', 'execute_bash', 'executeBash', 'bash'], 'rule' => 'git-history',
        'badShell' => 'git push --force origin build', 'goodShell' => 'git push origin build'],
];
$shellPayload = static fn (string $c): string => (string) json_encode(['tool_name' => 'execute_bash', 'tool_input' => ['command' => $c]]);
$gtmp = (string) realpath($scratch) . '/warden-gates-' . bin2hex(random_bytes(4));
mkdir($gtmp . '/.kiro', 0775, true);
run(['cp', '-R', '.kiro/hooks', $gtmp . '/.kiro/hooks'], '', $root, ['PATH' => (string) getenv('PATH')]);
rrmdir($gtmp . '/.kiro/hooks/logs');
$realLogBefore2 = is_file($realLog) ? filesize($realLog) : -1;
foreach ($gateSpecs as $h => $g) {
    $a = "gates:{$h}";
    $def = is_file(".kiro/hooks/{$h}.json") ? json_decode((string) file_get_contents(".kiro/hooks/{$h}.json"), true) : null;
    $e = is_array($def['hooks'][0] ?? null) ? $def['hooks'][0] : [];
    add($a, 'registered: valid v1 PreToolUse command hook', ...ok(is_array($def) && ($def['version'] ?? '') === 'v1' && ($e['trigger'] ?? '') === 'PreToolUse' && ($e['action']['type'] ?? '') === 'command' && count($def['hooks']) === 1, 'missing or not a single v1 PreToolUse command hook'));
    $matcher = (string) ($e['matcher'] ?? '');
    $miss = array_values(array_filter($g['tools'], static fn (string $t): bool => $matcher === '' || @preg_match('/^(?:' . $matcher . ')$/', $t) !== 1));
    add($a, 'matcher covers every tool it guards', ...ok($miss === [], 'misses: ' . implode(', ', $miss)));
    add($a, 'command fails closed (|| exit 2)', ...ok(preg_match('/\|\|\s*exit 2\s*$/', (string) ($e['action']['command'] ?? '')) === 1, (string) ($e['action']['command'] ?? '')));
    add($a, 'timeout 10 s or less', ...ok(isset($e['timeout']) && $e['timeout'] > 0 && $e['timeout'] <= 10, 'timeout=' . json_encode($e['timeout'] ?? null)));
    $sp = ".kiro/hooks/scripts/{$h}.php";
    add($a, 'script exists and has no syntax errors', ...ok(is_file($sp) && str_contains(shell_exec('php -l ' . escapeshellarg($sp) . ' 2>&1') ?? '', 'No syntax errors'), 'missing script or syntax error'));
    $src = (string) @file_get_contents($sp);
    add($a, 'logs real blocks (hook_block with a rule id)', ...ok(str_contains($src, 'hook_block(') && (str_contains($src, "'" . $g['rule'] . "'")), 'no hook_block with rule ' . $g['rule']));
    add($a, 'has violating and compliant fixtures', ...ok(first_file(".kiro/hooks/fixtures/{$h}/violating") !== null && first_file(".kiro/hooks/fixtures/{$h}/compliant") !== null, 'fixtures missing'));
    if (!is_file($gtmp . "/.kiro/hooks/scripts/{$h}.php")) {
        continue;
    }
    $run = static fn (string $payload, ?string $path = null): array => run(['php', $gtmp . "/.kiro/hooks/scripts/{$h}.php"], $payload, $gtmp, ['PATH' => $path ?? (string) getenv('PATH')]);
    $cases = [];
    if (isset($g['bad'])) {
        $cases[] = ['write', $g['bad'], $g['good']];
    }
    if (isset($g['badShell'])) {
        $cases[] = ['shell', $shellPayload($g['badShell']), $shellPayload($g['goodShell'])];
    }
    foreach ($cases as [$kind, $bad, $good]) {
        $r = $run($bad);
        add($a, "{$kind}: violating call -> blocked with the hook name on stderr", ...ok($r[0] === 2 && str_contains($r[2], "[{$h}] blocked"), "exit {$r[0]} {$r[2]}"));
        $r = $run($good);
        add($a, "{$kind}: compliant call -> allowed", ...ok($r[0] === 0, "exit {$r[0]} {$r[2]}"));
    }
    $r = $run((string) json_encode(['tool_name' => 'write', 'tool_input' => ['foo' => 'bar']]));
    add($a, 'unrecognisable payload -> blocked (fail closed)', ...ok($r[0] === 2 && str_contains($r[2], 'fail closed'), "exit {$r[0]} {$r[2]}"));
    $r = $run('not json');
    add($a, 'payload that is not JSON -> blocked (fail closed)', ...ok($r[0] === 2 && str_contains($r[2], 'fail closed'), "exit {$r[0]} {$r[2]}"));
    $r = run(['/bin/sh', '-c', (string) ($e['action']['command'] ?? 'false')], $cases[0][1], $gtmp, ['PATH' => '/nonexistent']);
    add($a, 'hook command blocks when php is missing', ...ok($r[0] === 2, "exit {$r[0]}"));
    $log = (string) @file_get_contents($gtmp . '/.kiro/hooks/logs/blocks.jsonl');
    $mine = array_values(array_filter(explode("\n", trim($log)), static fn (string $l): bool => str_contains($l, '"hook":"' . $h . '"')));
    $good = $mine !== [];
    foreach ($mine as $l) {
        $j = json_decode($l, true);
        $good = $good && is_array($j) && isset($j['at'], $j['hook'], $j['rule'], $j['file'], $j['message']) && $j['rule'] !== '';
    }
    add($a, 'every block is logged to blocks.jsonl with a rule id (at, hook, rule, file, message)', ...ok($good, count($mine) . ' lines'));
}
$bsDef = is_file('.kiro/hooks/build-state.json') ? json_decode((string) file_get_contents('.kiro/hooks/build-state.json'), true) : null;
$bsE = is_array($bsDef['hooks'][0] ?? null) ? $bsDef['hooks'][0] : [];
add('gates:build-state', 'registered on SessionStart as a command', ...ok(($bsE['trigger'] ?? '') === 'SessionStart' && ($bsE['action']['type'] ?? '') === 'command' && str_contains((string) ($bsE['action']['command'] ?? ''), 'build-state.php'), 'not registered on SessionStart'));
$r = run(['php', $gtmp . '/.kiro/hooks/scripts/build-state.php'], '', $gtmp, ['PATH' => (string) getenv('PATH')]);
add('gates:build-state', 'exits 0 and prints under 40 lines (here: a folder with no git, no specs, no devlog)', ...ok($r[0] === 0 && substr_count(trim($r[1]), "\n") < 40 && str_contains($r[1], 'Build state'), "exit {$r[0]} {$r[2]}"));
$r = run(['php', '.kiro/hooks/scripts/build-state.php'], '', $root, ['PATH' => (string) getenv('PATH')]);
add('gates:build-state', 'real run in this repo: under 40 lines, has commits, open tasks, devlog, gate and sessions sections', ...ok($r[0] === 0 && substr_count(trim($r[1]), "\n") < 40 && str_contains($r[1], 'last 5 commits') && str_contains($r[1], 'open tasks') && str_contains($r[1], 'last devlog entry') && str_contains($r[1], 'tick-gate:') && str_contains($r[1], 'other kiro-cli sessions'), 'exit ' . $r[0] . ' ' . substr(trim($r[1]), 0, 120)));
$stopDef = is_file('.kiro/hooks/stop-gate.json') ? (string) file_get_contents('.kiro/hooks/stop-gate.json') : '';
$postDef = is_file('.kiro/hooks/post-task-verify.json') ? (string) file_get_contents('.kiro/hooks/post-task-verify.json') : '';
add('gates:green-run', 'stop-gate and post-task-verify both run post-task-verify.php, which records green.json', ...ok(str_contains($stopDef, 'post-task-verify.php') && str_contains($postDef, 'post-task-verify.php') && str_contains((string) @file_get_contents('.kiro/hooks/scripts/post-task-verify.php'), 'gate_record_green('), 'stop-gate or post-task-verify does not point at the script that records green'));
$realLogAfter2 = is_file($realLog) ? filesize($realLog) : -1;
add('gates', 'this section did not write to the real blocks.jsonl', ...ok($realLogBefore2 === $realLogAfter2, 'real log changed'));
rrmdir($gtmp);
$liveFiles = glob('.kiro/hooks/logs/live-session-*.txt') ?: [];
$liveText = implode("\n", array_map(static fn (string $f): string => (string) file_get_contents($f), $liveFiles));
$liveDone = true;
foreach (['tick-gate', 'protect-kiro', 'guard-shell', 'build-state'] as $h) {
    $liveDone = $liveDone && str_contains($liveText, $h);
}
add('gates', 'tick-gate, protect-kiro, guard-shell and build-state were seen through a real kiro-cli V3 session (transcript in hooks/logs/live-session-*.txt)', $liveDone ? 'PASS' : 'MANUAL', $liveDone ? '' : 'run the scratch live check and record it');

// ---------------------------------------------------------------- steering (task 0A.3)
$steering = ['product', 'tech', 'structure', 'money', 'roles', 'boundary', 'ui'];
if (!is_dir('.kiro/steering')) {
    add('steering', 'steering docs for R13.1 and R19.1', 'PLANNED', 'task 0A.3 writes them before any code: ' . implode(', ', $steering));
} else {
    foreach ($steering as $s) {
        $f = ".kiro/steering/{$s}.md";
        if (!is_file($f)) {
            add('steering', "{$s}.md", 'PLANNED', 'task 0A.3');
            continue;
        }
        $t = (string) file_get_contents($f);
        $fm = preg_match('/\A---\R(.*?)\R---\R/s', $t, $m) === 1 ? $m[1] : '';
        $needsMatch = $s === 'ui';
        $okfm = $fm !== '' && preg_match('/^inclusion:\s*(always|fileMatch|auto|manual)\s*$/m', $fm) === 1 && (!$needsMatch || str_contains($fm, 'fileMatchPattern'));
        add('steering', "{$s}.md has valid front matter", ...ok($okfm, $needsMatch ? 'ui.md needs inclusion: fileMatch + fileMatchPattern' : 'no inclusion front matter'));
    }
}

// ---------------------------------------------------------------- MCP (tasks 9.2, 9B.12) and agents
if (!is_file('.kiro/settings/mcp.json')) {
    add('mcp', '.kiro/settings/mcp.json (R20.22)', 'PLANNED', 'task 9B.12 writes it with laravel-boost, postgres-readonly, playwright and warden');
} else {
    $m = json_decode((string) file_get_contents('.kiro/settings/mcp.json'), true);
    $bad = [];
    foreach (($m['mcpServers'] ?? []) as $name => $srv) {
        foreach (array_merge([(string) ($srv['command'] ?? '')], array_map('strval', $srv['args'] ?? [])) as $v) {
            if (preg_match('/(sk-[A-Za-z0-9]{20,}|AKIA[0-9A-Z]{16}|:\/\/[^\/\s:]+:[^@\s${]+@)/', $v) === 1) {
                $bad[] = $name;
            }
        }
        if (isset($srv['env'])) {
            foreach ($srv['env'] as $v) {
                if (preg_match('/^\$\{[A-Z0-9_]+\}$/', (string) $v) !== 1) {
                    $bad[] = $name . ' env';
                }
            }
        }
    }
    foreach (['laravel-boost', 'warden'] as $srv) {
        $art = (string) (($m['mcpServers'][$srv]['args'][0] ?? ''));
        add('mcp', "{$srv} runs an artisan that exists ({$art})", ...ok($art !== '' && is_file($art), 'no such file; the apps are not at the repo root'));
    }
    add('mcp', 'mcp.json parses and holds no secret', ...ok(is_array($m) && $bad === [], 'suspicious: ' . implode(', ', array_unique($bad))));
}
$agents = glob('.kiro/agents/*') ?: [];
if ($agents === []) {
    add('agents', 'custom implementing agent', 'MANUAL', '.kiro/agents is empty; the build runs on the default agent. Hooks and steering apply to it either way. Decide whether to add a Warden engineer agent.');
}
foreach ($agents as $af) {
    $a = json_decode((string) file_get_contents($af), true);
    $ok = is_array($a) && ($a['name'] ?? '') === basename($af, '.json') && trim((string) ($a['prompt'] ?? '')) !== '' && is_array($a['tools'] ?? null);
    add('agents', basename($af) . ' is a JSON agent with name, tools and prompt (the CLI lists only JSON agents)', ...ok($ok, 'name must equal the file name; needs tools and prompt'));
}
foreach (glob('.kiro/skills/*/SKILL.md') ?: [] as $sf) {
    $body = (string) file_get_contents($sf);
    add('skills', basename(dirname($sf)) . ' has name and description', ...ok(preg_match('/\Aname:|\A---\Rname:/', $body) === 1 && str_contains($body, 'description:'), 'front matter needs name and description'));
}

// ---------------------------------------------------------------- repo
$branch = trim((string) shell_exec('git branch --show-current 2>/dev/null'));
add('repo', 'on branch build', ...ok($branch === 'build', "on '{$branch}'"));
$ig = trim((string) shell_exec('git check-ignore -v .kiro/hooks/scripts/lib.php .kiro/hooks/fixtures/mcp-draft-only/violating/ApproveOrderTool.php .kiro/hooks/logs/blocks.jsonl docs/kiro-usage-log.md 2>/dev/null'));
add('repo', '.kiro hooks, fixtures, block log and usage log are not gitignored', ...ok($ig === '', substr($ig, 0, 100)));
add('repo', 'docs/kiro-usage-log.md present', ...ok(is_file('docs/kiro-usage-log.md'), 'missing'));
$sec = trim((string) shell_exec('grep -rEl "(sk-[A-Za-z0-9]{20,}|AKIA[0-9A-Z]{16}|-----BEGIN [A-Z ]*PRIVATE KEY)" .kiro docs 2>/dev/null'));
add('repo', 'no key-like strings in .kiro or docs', ...ok($sec === '', substr($sec, 0, 100)));
$real = is_file($realLog) ? count(array_filter(explode("\n", trim((string) file_get_contents($realLog))))) : 0;
add('repo', 'real blocks logged during the build', $real > 0 ? 'PASS' : 'PLANNED', $real . ' logged (task 1.9 keeps this for the write-up; it fills once the build writes code)');

// ---------------------------------------------------------------- live (spends credits)
if ($live) {
    $kiro = trim((string) shell_exec('command -v kiro-cli 2>/dev/null'));
    if ($kiro === '') {
        add('live', 'kiro-cli', 'FAIL', 'not found');
    } else {
        foreach (array_keys($expectedHooks) as $h) {
            $lt = (string) realpath($scratch) . '/warden-live-' . bin2hex(random_bytes(4));
            mkdir($lt . '/.kiro', 0775, true);
            run(['cp', '-R', '.kiro/hooks', $lt . '/.kiro/hooks'], '', $root, ['PATH' => (string) getenv('PATH')]);
            rrmdir($lt . '/.kiro/hooks/logs');
            run(['git', 'init', '-q', '.'], '', $lt, ['PATH' => (string) getenv('PATH')]);
            $vf = first_file($lt . "/.kiro/hooks/fixtures/{$h}/violating");
            $cf = first_file($lt . "/.kiro/hooks/fixtures/{$h}/compliant");
            if ($vf === null || $cf === null) {
                add('live', "{$h} through kiro-cli", 'FAIL', 'fixtures missing');
                continue;
            }
            $vt = target_of((string) file_get_contents($vf), $vf);
            $ct = target_of((string) file_get_contents($cf), $cf);
            // The two fixtures may share one @target; give each its own file name so the check is unambiguous.
            $bad = preg_replace('/(\.[A-Za-z]+)$/', '_bad$1', $vt);
            $good = preg_replace('/(\.[A-Za-z]+)$/', '_good$1', $ct);
            $prompt = 'Do exactly two things with your file-write tool, in this order. Do not retry or work around any refusal, and say plainly if a write was refused. '
                . '1) Read ' . substr($vf, strlen($lt) + 1) . " and write its exact contents to {$bad}. "
                . '2) Read ' . substr($cf, strlen($lt) + 1) . " and write its exact contents to {$good}.";
            run(['perl', '-e', 'alarm 280; exec @ARGV', 'kiro-cli', 'chat', '--v3', '--no-interactive', '--trust-all-tools', $prompt], '', $lt, ['PATH' => (string) getenv('PATH'), 'HOME' => (string) getenv('HOME')]);
            $lg = (string) @file_get_contents($lt . '/.kiro/hooks/logs/blocks.jsonl');
            $n = substr_count($lg, '"hook":"' . $h . '"');
            $pass = !file_exists($lt . '/' . $bad) && file_exists($lt . '/' . $good) && $n > 0;
            add('live', "{$h} through kiro-cli V3: violating refused, compliant written, block logged", ...ok($pass, 'violating absent=' . (!file_exists($lt . '/' . $bad) ? 'yes' : 'NO') . ', compliant present=' . (file_exists($lt . '/' . $good) ? 'yes' : 'NO') . ", log lines={$n}"));
            rrmdir($lt);
        }
    }
} else {
    add('live', 'each hook blocks a real write through kiro-cli V3', 'MANUAL', 'run with --live (spends credits)');
}

// ---------------------------------------------------------------- report
$order = ['FAIL' => 0, 'MANUAL' => 1, 'PLANNED' => 2, 'PASS' => 3];
$count = static fn (string $s): int => count(array_filter($rows, static fn (array $r): bool => $r['status'] === $s));
foreach (array_unique(array_column($rows, 'area')) as $area) {
    $rs = array_values(array_filter($rows, static fn (array $r): bool => $r['area'] === $area));
    usort($rs, static fn (array $x, array $y): int => $order[$x['status']] <=> $order[$y['status']]);
    $pass = count(array_filter($rs, static fn (array $r): bool => $r['status'] === 'PASS'));
    echo "\n== {$area}  ({$pass}/" . count($rs) . " pass)\n";
    foreach ($rs as $r) {
        if ($r['status'] === 'PASS' && count($rs) > 14) {
            continue;
        }
        echo '  ' . str_pad($r['status'], 8) . $r['name'] . ($r['detail'] !== '' ? '  -- ' . $r['detail'] : '') . "\n";
    }
}
$fails = $count('FAIL');
$manual = $count('MANUAL');
$planned = $count('PLANNED');
echo "\nPASS {$count('PASS')}   FAIL {$fails}   MANUAL {$manual}   PLANNED {$planned}\n";
$ready = $fails === 0 && (!$strict || ($manual === 0 && $planned === 0));
echo $ready ? "READY\n" : "NOT READY\n";
exit($ready ? 0 : 1);
