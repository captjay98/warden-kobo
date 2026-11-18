<?php

declare(strict_types=1);

/**
 * Checks for tick-gate, protect-kiro, guard-shell and build-state (added 18 Nov 2026 at the owner's request, ported from
 * the sibling project Kira and adapted). Included by run.php, which supplies $check, $failures and $root.
 *
 * Covered: registration; every fixture in every payload shape (write guards) or as a shell line (shell guards); the
 * fail-closed cases; the green-run lifecycle with the REAL fingerprint in a throwaway git repo (what counts as the tree,
 * what does not); post-task-verify recording and removing green.json; build-state output in a throwaway repo; and the
 * real-mode block log (no command text, no secrets). The repo's own green.json and blocks.jsonl are never touched:
 * run.php sets HOOK_TEST=1 and the helpers below point the overrides at nothing.
 */

/** @param array<string, string|null> $extra environment overrides; null unsets @return array{int, string, string} */
function ge_run(array|string $cmd, string $stdin, array $extra = [], ?string $cwd = null): array
{
    $env = ['HOOK_TEST' => '1', 'PATH' => (string) getenv('PATH'), 'HOME' => (string) getenv('HOME'), 'HOOK_BRANCH' => 'build',
        'HOOK_GREEN_FILE' => '/nonexistent/green.json', 'HOOK_FINGERPRINT' => 'test-fingerprint'];
    foreach ($extra as $k => $v) {
        if ($v === null) {
            unset($env[$k]);
        } else {
            $env[$k] = $v;
        }
    }
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, $env);
    fwrite($pipes[0], $stdin);
    fclose($pipes[0]);
    $out = (string) stream_get_contents($pipes[1]);
    $err = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($proc), $out, $err];
}

/** @param array<string, string|null> $extra */
function ge_hook(string $hook, string $stdin, array $extra = []): array
{
    return ge_run(['php', ".kiro/hooks/scripts/{$hook}.php"], $stdin, $extra);
}

/** @return array{string, string} [target, body] */
function ge_fixture(string $file): array
{
    $body = (string) file_get_contents($file);
    preg_match('/@target\s+(\S+)/', $body, $m);
    return [$m[1] ?? $file, $body];
}

/** @return array<string, array<string, mixed>> the payload shapes run.php uses for every write guard, plus fs_append */
function ge_shapes(string $target, string $body): array
{
    $patch = "*** Begin Patch\n*** Add File: {$target}\n+" . str_replace("\n", "\n+", $body) . "\n*** End Patch\n";
    return [
        'fs_write create' => ['tool_name' => 'fs_write', 'tool_input' => ['command' => 'create', 'path' => $target, 'file_text' => $body]],
        'CLI write' => ['tool_name' => 'write', 'tool_input' => ['path' => $target, 'content' => $body]],
        'IDE fs_write' => ['tool_name' => 'fs_write', 'tool_input' => ['path' => $target, 'text' => $body]],
        'strReplace' => ['tool_name' => 'strReplace', 'tool_input' => ['path' => $target, 'oldStr' => '', 'newStr' => $body]],
        'fs_append' => ['tool_name' => 'fs_append', 'tool_input' => ['path' => $target, 'text' => $body]],
        'apply_patch' => ['tool_name' => 'apply_patch', 'tool_input' => ['input' => $patch]],
    ];
}

function ge_rrmdir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $f) {
        $f->isDir() && !$f->isLink() ? rmdir($f->getPathname()) : unlink($f->getPathname());
    }
    rmdir($dir);
}

function ge_git(string $dir, string ...$args): string
{
    [, $out] = ge_run(array_merge(['git', '-C', $dir, '-c', 'user.email=t@example.test', '-c', 'user.name=hook-test', '-c', 'commit.gpgsign=false', '-c', 'core.hooksPath=/dev/null'], $args), '');
    return $out;
}

/** A throwaway git repo with a copy of the hook scripts and a stub hook suite (STUB_EXIT, STUB_MUTATE). */
function ge_scratch(bool $git = true): string
{
    $dir = rtrim(sys_get_temp_dir(), '/') . '/wk-gates-' . getmypid() . '-' . bin2hex(random_bytes(3));
    foreach (['.kiro/hooks/scripts', '.kiro/hooks/tests', '.kiro/hooks/logs', '.kiro/specs/demo', 'docs'] as $d) {
        mkdir($dir . '/' . $d, 0775, true);
    }
    foreach (glob('.kiro/hooks/scripts/*.php') ?: [] as $f) {
        copy($f, $dir . '/' . $f);
    }
    file_put_contents($dir . '/.kiro/hooks/tests/run.php', '<?php if (getenv("STUB_MUTATE") === "1") { file_put_contents(dirname(__DIR__, 3) . "/code.txt", "mutated " . microtime()); } exit((int) getenv("STUB_EXIT"));');
    file_put_contents($dir . '/code.txt', "v1\n");
    file_put_contents($dir . '/other.txt', "o1\n");
    file_put_contents($dir . '/.kiro/specs/demo/tasks.md', "# Tasks\n- [ ] 1.1 First task\n- [ ] 1.2 Second task\n");
    if ($git) {
        ge_git($dir, 'init', '-q');
        ge_git($dir, 'add', '-A');
        ge_git($dir, 'commit', '-q', '-m', 'initial');
    }
    return $dir;
}

$blocked = static fn (int $code, string $err, string $hook): bool => $code === 2 && str_contains($err, "[{$hook}] blocked");
$failClosed = static fn (int $code, string $err): bool => $code === 2 && str_contains($err, 'fail closed');
$shellTools = ['shell', 'execute_bash', 'executeBash', 'bash'];
$writeTools = ['write', 'fs_write', 'fsWrite', 'create_file', 'str_replace', 'strReplace', 'fs_append', 'fsAppend', 'edit_file', 'apply_patch'];
$pkMessage = 'fix the code that was blocked, never the hook; only the owner edits hooks';

// ---------------------------------------------------------------------------------------------------------------
// 1. Registration
// ---------------------------------------------------------------------------------------------------------------
foreach (['tick-gate' => $writeTools, 'protect-kiro' => array_merge($writeTools, $shellTools, ['delete_file']), 'guard-shell' => $shellTools] as $name => $need) {
    $file = ".kiro/hooks/{$name}.json";
    $def = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
    $h = is_array($def) ? ($def['hooks'][0] ?? []) : [];
    $check("{$name}: registered (hooks/{$name}.json is valid v1)", is_array($def) && ($def['version'] ?? '') === 'v1' && ($h['name'] ?? '') === $name && count($def['hooks']) === 1);
    $check("{$name}: PreToolUse command guard", ($h['trigger'] ?? '') === 'PreToolUse' && ($h['action']['type'] ?? '') === 'command');
    $check("{$name}: command is `php ... || exit 2` (blocks when php is missing)", preg_match('#^php \.kiro/hooks/scripts/' . preg_quote($name, '#') . '\.php \|\| exit 2$#', (string) ($h['action']['command'] ?? '')) === 1);
    $check("{$name}: timeout is 10 s or less", isset($h['timeout']) && $h['timeout'] > 0 && $h['timeout'] <= 10);
    $matcher = explode('|', (string) ($h['matcher'] ?? ''));
    $check("{$name}: matcher covers every tool name it guards", array_diff($need, $matcher) === [], 'missing: ' . implode(',', array_diff($need, $matcher)));
    $check("{$name}: script exists", is_file(".kiro/hooks/scripts/{$name}.php"));
    $script = (string) @file_get_contents(".kiro/hooks/scripts/{$name}.php");
    $check("{$name}: logs real blocks through hook_block with a rule id", str_contains($script, 'hook_block('));
    foreach (['violating', 'compliant'] as $kind) {
        $check("{$name}: has {$kind} fixtures", (glob(".kiro/hooks/fixtures/{$name}/{$kind}/*") ?: []) !== []);
    }
}
$bs = is_file('.kiro/hooks/build-state.json') ? json_decode((string) file_get_contents('.kiro/hooks/build-state.json'), true) : null;
$bh = is_array($bs) ? ($bs['hooks'][0] ?? []) : [];
$check('build-state: registered on SessionStart as a command', ($bh['trigger'] ?? '') === 'SessionStart' && ($bh['action']['type'] ?? '') === 'command' && str_contains((string) ($bh['action']['command'] ?? ''), 'build-state.php'));
$check('build-state: timeout is 15 s or less', isset($bh['timeout']) && $bh['timeout'] > 0 && $bh['timeout'] <= 15);
foreach (['build-state', 'gate-lib', 'tick-gate', 'protect-kiro', 'guard-shell', 'post-task-verify'] as $s) {
    [$code, $out] = run_proc(['php', '-l', ".kiro/hooks/scripts/{$s}.php"], '');
    $check("lint {$s}.php", $code === 0, trim($out));
}

// ---------------------------------------------------------------------------------------------------------------
// 2. Fixtures: write guards in every payload shape, shell guards line by line
// ---------------------------------------------------------------------------------------------------------------
foreach (['tick-gate' => 'md', 'protect-kiro' => 'php'] as $hook => $ext) {
    foreach (['violating' => 2, 'compliant' => 0] as $kind => $expected) {
        foreach (glob(".kiro/hooks/fixtures/{$hook}/{$kind}/*.{$ext}") ?: [] as $file) {
            [$target, $body] = ge_fixture($file);
            foreach (ge_shapes($target, $body) as $shape => $payload) {
                [$code, , $err] = ge_hook($hook, (string) json_encode($payload));
                $ok = $expected === 2 ? $blocked($code, $err, $hook) : $code === 0;
                $check("{$hook} {$kind} " . basename($file) . " ({$shape})", $ok, "exit {$code}, stderr: " . trim($err));
            }
        }
    }
}
foreach (['guard-shell', 'protect-kiro'] as $hook) {
    foreach (['violating' => 2, 'compliant' => 0] as $kind => $expected) {
        foreach (glob(".kiro/hooks/fixtures/{$hook}/{$kind}/*.cmd") ?: [] as $file) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $i => $line) {
                $tool = $shellTools[$i % count($shellTools)];
                [$code, , $err] = ge_hook($hook, (string) json_encode(['tool_name' => $tool, 'tool_input' => ['command' => $line]]));
                $ok = $expected === 2 ? $blocked($code, $err, $hook) && ($hook !== 'protect-kiro' || str_contains($err, $pkMessage)) : $code === 0;
                $check("{$hook} " . ($expected === 2 ? 'blocks' : 'allows') . " `{$line}`", $ok, "exit {$code}, stderr: " . trim($err));
            }
        }
    }
}

// ---------------------------------------------------------------------------------------------------------------
// 3. Fail closed
// ---------------------------------------------------------------------------------------------------------------
foreach (['tick-gate', 'protect-kiro', 'guard-shell'] as $hook) {
    foreach (['a payload that is not JSON' => 'not json', 'an empty payload' => '', 'a call with no tool input' => (string) json_encode(['tool_name' => 'write', 'tool_input' => []])] as $label => $stdin) {
        [$code, , $err] = ge_hook($hook, $stdin);
        $check("{$hook} blocks {$label}", $failClosed($code, $err), "exit {$code}, stderr: " . trim($err));
    }
}
foreach (['tick-gate', 'protect-kiro'] as $hook) {
    [$code, , $err] = ge_hook($hook, (string) json_encode(['tool_name' => 'write', 'tool_input' => ['content' => 'x']]));
    $check("{$hook} blocks a write with no recognisable file path", $failClosed($code, $err), "exit {$code}");
}
foreach (['guard-shell', 'protect-kiro'] as $hook) {
    [$code, , $err] = ge_hook($hook, (string) json_encode(['tool_name' => 'shell', 'tool_input' => ['foo' => 'bar']]));
    $check("{$hook} blocks a shell call with no command", $failClosed($code, $err), "exit {$code}");
}
[$code, , $err] = ge_hook('tick-gate', (string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => '.kiro/specs/demo/tasks.md', 'body' => '- [x] 1.1']]));
$check('tick-gate blocks a tasks.md write whose content field it does not know', $failClosed($code, $err), "exit {$code}");
[$code, , $err] = ge_hook('tick-gate', (string) json_encode(['tool_name' => 'apply_patch', 'tool_input' => ['input' => "*** Update File: .kiro/specs/demo/tasks.md\n+- [x] 1.1\n*** Update File: code.txt\n+x\n"]]));
$check('tick-gate blocks a patch that writes tasks.md and another file', $failClosed($code, $err), "exit {$code}");
[$code] = ge_hook('tick-gate', (string) json_encode(['tool_name' => 'apply_patch', 'tool_input' => ['input' => "*** Update File: a.php\n+x\n*** Update File: b.php\n+y\n"]]));
$check('tick-gate ignores a patch that touches no tasks.md', $code === 0, "exit {$code}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'apply_patch', 'tool_input' => ['input' => "*** Begin Patch\n*** Delete File: .kiro/hooks/scripts/lib.php\n*** End Patch\n"]]));
$check('protect-kiro blocks an apply_patch Delete File on a hook script', $blocked($code, $err, 'protect-kiro'), "exit {$code}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'apply_patch', 'tool_input' => ['input' => "*** Begin Patch\n*** Update File: docs/a.md\n*** Move to: .kiro/hooks/scripts/lib.php\n*** End Patch\n"]]));
$check('protect-kiro blocks an apply_patch Move to a hook path', $blocked($code, $err, 'protect-kiro'), "exit {$code}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'apply_patch', 'tool_input' => ['input' => "*** Begin Patch\n*** Update File: docs/a.md\n+x\n*** Update File: docs/b.md\n+y\n*** End Patch\n"]]));
$check('protect-kiro allows a two-file patch outside the protected paths', $err === '' && $code === 0, "exit {$code}, {$err}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => $root . '/.kiro/hooks/scripts/lib.php', 'content' => 'x']]));
$check('protect-kiro blocks an absolute path to a hook script', $blocked($code, $err, 'protect-kiro'), "exit {$code}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => (string) realpath($root) . '/.KIRO/hooks/tests/run.php', 'content' => 'x']]));
$check('protect-kiro blocks an absolute path (real path, other case) to a hook test', $blocked($code, $err, 'protect-kiro'), "exit {$code}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'shell', 'tool_input' => ['command' => 'echo x > ' . $root . '/.kiro/hooks/scripts/lib.php']]));
$check('protect-kiro blocks a redirect to an absolute hook path', $blocked($code, $err, 'protect-kiro'), "exit {$code}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'shell', 'tool_input' => ['command' => 'git push --force origin build']]));
$check('protect-kiro leaves other shell commands to guard-shell', $code === 0, "exit {$code}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'delete_file', 'tool_input' => ['targetFile' => '.kiro/hooks/scripts/lib.php', 'explanation' => 'x']]));
$check('protect-kiro blocks the delete_file tool on a hook script', $blocked($code, $err, 'protect-kiro'), "exit {$code}");
[$code, , $err] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'delete_file', 'tool_input' => ['targetFile' => '.kiro/hooks/protect-kiro.json', 'explanation' => 'x']]));
$check('protect-kiro blocks the delete_file tool on its own registration', $blocked($code, $err, 'protect-kiro'), "exit {$code}");
[$code] = ge_hook('protect-kiro', (string) json_encode(['tool_name' => 'delete_file', 'tool_input' => ['targetFile' => 'docs/notes/old.md', 'explanation' => 'x']]));
$check('protect-kiro allows the delete_file tool outside the protected paths', $code === 0, "exit {$code}");

// The registered commands, run through /bin/sh as Kiro runs them.
foreach (['tick-gate' => ['write', ['path' => 'docs/notes.md', 'content' => 'x']], 'protect-kiro' => ['write', ['path' => 'docs/notes.md', 'content' => 'x']], 'guard-shell' => ['shell', ['command' => 'git status']]] as $hook => [$tool, $in]) {
    $def = is_file(".kiro/hooks/{$hook}.json") ? json_decode((string) file_get_contents(".kiro/hooks/{$hook}.json"), true) : [];
    $cmd = (string) ($def['hooks'][0]['action']['command'] ?? '');
    $payload = (string) json_encode(['tool_name' => $tool, 'tool_input' => $in]);
    [$code, , $err] = run_shell($cmd, $payload, (string) getenv('PATH'));
    $check("{$hook} command allows a harmless call", $cmd !== '' && $code === 0, "exit {$code}, {$err}");
    [$code] = run_shell($cmd, $payload, '/nonexistent');
    $check("{$hook} command blocks when php cannot be found", $cmd !== '' && $code === 2, "exit {$code}");
}

// ---------------------------------------------------------------------------------------------------------------
// 4. guard-shell details
// ---------------------------------------------------------------------------------------------------------------
$sh = static fn (string $c): string => (string) json_encode(['tool_name' => 'shell', 'tool_input' => ['command' => $c]]);
[$code, , $err] = ge_hook('guard-shell', $sh('git push'), ['HOOK_BRANCH' => 'main']);
$check('guard-shell blocks a bare `git push` while on main', $blocked($code, $err, 'guard-shell'), "exit {$code}");
[$code, , $err] = ge_hook('guard-shell', $sh('git push origin HEAD'), ['HOOK_BRANCH' => 'master']);
$check('guard-shell blocks `git push origin HEAD` while on master', $blocked($code, $err, 'guard-shell'), "exit {$code}");
[$code] = ge_hook('guard-shell', $sh('git push'), ['HOOK_BRANCH' => 'feature/x']);
$check('guard-shell allows a bare `git push` on a feature branch', $code === 0, "exit {$code}");
[$code] = ge_hook('guard-shell', $sh('git push origin HEAD'), ['HOOK_BRANCH' => 'build']);
$check('guard-shell allows `git push origin HEAD` on the build branch', $code === 0, "exit {$code}");
[$code, , $err] = ge_hook('guard-shell', (string) json_encode(['tool_name' => 'shell', 'tool_input' => ['cmd' => 'git push -f']]));
$check('guard-shell reads the command from a `cmd` field too', $blocked($code, $err, 'guard-shell'), "exit {$code}");

// ---------------------------------------------------------------------------------------------------------------
// 5. Real-mode block log (a throwaway copy): rule id, no command text, no secret, written by the hook process
// ---------------------------------------------------------------------------------------------------------------
$s = ge_scratch(false);
$secret = 'SECRETVALUE' . bin2hex(random_bytes(4));
$real = ['HOOK_TEST' => null, 'HOOK_BRANCH' => null, 'HOOK_GREEN_FILE' => null, 'HOOK_FINGERPRINT' => null];
foreach ([
    ['guard-shell', $sh("git push --force origin build # {$secret}"), 'git-history'],
    ['guard-shell', $sh("psql -c \"DROP TABLE x\" # {$secret}"), 'sql'],
    ['protect-kiro', $sh("echo {$secret} > .kiro/hooks/scripts/lib.php"), 'boundary.md'],
    ['protect-kiro', (string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => '.kiro/hooks/x.json', 'content' => $secret]]), 'boundary.md'],
    ['tick-gate', (string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => '.kiro/specs/demo/tasks.md', 'content' => "- [x] 9.9 {$secret}\n"]]), 'tasks.md'],
] as [$hook, $payload, $rule]) {
    [$code] = ge_run(['php', "{$s}/.kiro/hooks/scripts/{$hook}.php"], $payload, $real, $s);
    $lines = array_values(array_filter(explode("\n", trim((string) @file_get_contents("{$s}/.kiro/hooks/logs/blocks.jsonl")))));
    $last = json_decode((string) end($lines), true);
    $check("{$hook}: a real block is logged with rule `{$rule}` (at, hook, rule, file, message)", $code === 2 && is_array($last) && ($last['hook'] ?? '') === $hook && ($last['rule'] ?? '') === $rule && isset($last['at'], $last['file'], $last['message']), 'exit ' . $code . ' ' . (string) end($lines));
}
$log = (string) @file_get_contents("{$s}/.kiro/hooks/logs/blocks.jsonl");
$check('the block log holds no command text and no secret', !str_contains($log, $secret) && !str_contains($log, 'DROP TABLE') && !str_contains($log, 'origin build'), 'secret or command found in the log');
ge_rrmdir($s);

// ---------------------------------------------------------------------------------------------------------------
// 6. The green-run lifecycle with the real fingerprint, in a throwaway git repo
// ---------------------------------------------------------------------------------------------------------------
$s = ge_scratch();
$tick = static fn (string $old, string $new): string => (string) json_encode(['tool_name' => 'strReplace', 'tool_input' => ['path' => '.kiro/specs/demo/tasks.md', 'oldStr' => $old, 'newStr' => $new]]);
$tickA = $tick('- [ ] 1.1 First task', '- [x] 1.1 First task');
$tickB = $tick('- [ ] 1.2 Second task', '- [x] 1.2 Second task');
$gate = static fn (string $payload): array => ge_run(['php', "{$s}/.kiro/hooks/scripts/tick-gate.php"], $payload, $real, $s);
$verify = static fn (array $extra = []): array => ge_run(['php', "{$s}/.kiro/hooks/scripts/post-task-verify.php"], '', $real + $extra + ['STUB_EXIT' => '0'], $s);
$greenFile = "{$s}/.kiro/hooks/logs/green.json";

[$code, , $err] = $gate($tickA);
$check('tick-gate blocks a tick when no green run was ever recorded', $blocked($code, $err, 'tick-gate') && str_contains($err, 'no green'), "exit {$code}, {$err}");
[$code] = $gate($tick('- [x] 1.1 First task', '- [ ] 1.1 First task'));
$check('tick-gate allows un-ticking with no green run', $code === 0, "exit {$code}");
[$code, $out] = $verify(['STUB_EXIT' => '1']);
$check('post-task-verify with a failing hook suite exits 1 and records nothing', $code === 1 && !is_file($greenFile), "exit {$code}, {$out}");
[$code, $out] = $verify();
$green = is_file($greenFile) ? json_decode((string) file_get_contents($greenFile), true) : null;
$check('post-task-verify with every step green exits 0 and writes green.json (fingerprint, steps, time)', $code === 0 && is_array($green) && preg_match('/^[0-9a-f]{40}$/', (string) ($green['fingerprint'] ?? '')) === 1 && ($green['steps'] ?? []) === ['PASS hook suite'] && isset($green['at']), "exit {$code}, {$out}");
[$code, , $err] = $gate($tickA);
$check('tick-gate allows a tick on the exact tree that was green', $code === 0, "exit {$code}, {$err}");
file_put_contents("{$s}/.kiro/specs/demo/tasks.md", "# Tasks\n- [x] 1.1 First task\n- [ ] 1.2 Second task\n");
file_put_contents("{$s}/.kiro/specs/demo/design.md", "design changed\n");
file_put_contents("{$s}/docs/devlog.md", "an entry\n");
file_put_contents("{$s}/.kiro/hooks/logs/blocks.jsonl", "{}\n");
file_put_contents("{$s}/.kiro/hooks/logs/sessions.jsonl", "{}\n");
[$code, , $err] = $gate($tickB);
$check('editing tasks.md, the spec, docs/ and the hook logs does not invalidate a green run', $code === 0, "exit {$code}, {$err}");
file_put_contents("{$s}/code.txt", "v2\n");
[$code, , $err] = $gate($tickB);
$check('tick-gate blocks a tick after a tracked file was edited', $blocked($code, $err, 'tick-gate') && str_contains($err, 'changed since'), "exit {$code}, {$err}");
file_put_contents("{$s}/code.txt", "v1\n");
[$code] = $gate($tickB);
$check('putting the file back makes the same tree green again', $code === 0, "exit {$code}");
file_put_contents("{$s}/new-file.txt", "x");
[$code, , $err] = $gate($tickB);
$check('tick-gate blocks a tick after an untracked file appeared', $blocked($code, $err, 'tick-gate'), "exit {$code}, {$err}");
unlink("{$s}/new-file.txt");
unlink("{$s}/other.txt");
[$code, , $err] = $gate($tickB);
$check('tick-gate blocks a tick after a tracked file was deleted', $blocked($code, $err, 'tick-gate'), "exit {$code}, {$err}");
file_put_contents("{$s}/other.txt", "o1\n");
mkdir("{$s}/app", 0775);
file_put_contents("{$s}/app/View.blade.php", "<p>view</p>");
[$code, , $err] = $gate($tickB);
$check('tick-gate blocks a tick after a new view file appeared (another builder editing)', $blocked($code, $err, 'tick-gate'), "exit {$code}, {$err}");
[$code, $out] = $verify(['STUB_MUTATE' => '1']);
$check('post-task-verify does not record green when the tree changed while the steps ran', $code === 1 && !is_file($greenFile), "exit {$code}, {$out}");
[$code, $out] = $verify();
$check('a clean run records green again', $code === 0 && is_file($greenFile), "exit {$code}, {$out}");
ge_git($s, 'add', '-A');
ge_git($s, 'commit', '-q', '-m', 'commit the green tree');
[$code, , $err] = $gate($tickB);
$check('committing the green tree (no other change) keeps it green', $code === 0, "exit {$code}, {$err}");
[$code, $out] = $verify(['STUB_EXIT' => '1']);
$check('a failing run removes an older green.json', $code === 1 && !is_file($greenFile), "exit {$code}");
[$code] = $gate($tickB);
$check('tick-gate blocks again after a failing run', $code === 2, "exit {$code}");
file_put_contents("{$s}/.kiro/specs/demo/tasks.md", "# Tasks\n- [x] 1.1 First task\n- [ ] 1.2 Second task\n");
[$code, , $err] = $gate((string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => '.kiro/specs/demo/tasks.md', 'content' => "# Tasks\n- [x] 1.1 First task\n- [ ] 1.2 Second task\n- [ ] 1.3 A new task\n"]]));
$check('tick-gate allows a rewrite that adds no newly ticked line (no green needed)', $code === 0, "exit {$code}, {$err}");
[$code, , $err] = $gate((string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => '.kiro/specs/demo/tasks.md', 'content' => "# Tasks\n- [x] 1.1 First task\n- [x] 1.2 Second task\n"]]));
$check('tick-gate blocks a whole-file rewrite that ticks a new task without green', $blocked($code, $err, 'tick-gate'), "exit {$code}, {$err}");
[$code, , $err] = $gate((string) json_encode(['tool_name' => 'fs_append', 'tool_input' => ['path' => '.kiro/specs/demo/tasks.md', 'text' => "- [x] 2.1 Done already\n"]]));
$check('tick-gate blocks an appended ticked line without green', $blocked($code, $err, 'tick-gate'), "exit {$code}, {$err}");
// The overrides are ignored outside the tests.
file_put_contents($s . '/forged.json', json_encode(['fingerprint' => 'x']));
[$code, , $err] = ge_run(['php', "{$s}/.kiro/hooks/scripts/tick-gate.php"], $tickB, $real + ['HOOK_FINGERPRINT' => 'x', 'HOOK_GREEN_FILE' => $s . '/forged.json'], $s);
$check('HOOK_FINGERPRINT and HOOK_GREEN_FILE are ignored unless HOOK_TEST=1', $blocked($code, $err, 'tick-gate'), "exit {$code}, {$err}");
ge_rrmdir($s);

// No git: nothing can be fingerprinted, so nothing is green and a tick is blocked, never waved through.
$s = ge_scratch(false);
file_put_contents("{$s}/.kiro/hooks/logs/green.json", json_encode(['fingerprint' => 'anything']));
[$code, , $err] = ge_run(['php', "{$s}/.kiro/hooks/scripts/tick-gate.php"], $tickA, $real, $s);
$check('tick-gate fails closed when the tree cannot be fingerprinted (no git)', $failClosed($code, $err), "exit {$code}, {$err}");
[$code, $out, $err] = ge_run(['php', "{$s}/.kiro/hooks/scripts/post-task-verify.php"], '', $real + ['STUB_EXIT' => '0'], $s);
$check('post-task-verify records no green when the tree cannot be fingerprinted', $code === 1 && !is_file("{$s}/.kiro/hooks/logs/green.json"), "exit {$code}, {$out}{$err}");
ge_rrmdir($s);

// The test overrides (HOOK_TEST=1) work, which is what the fixtures above rely on.
$tmpGreen = sys_get_temp_dir() . '/wk-green-' . getmypid() . '.json';
file_put_contents($tmpGreen, json_encode(['fingerprint' => 'test-fingerprint']));
$specReal = (string) json_encode(['tool_name' => 'strReplace', 'tool_input' => ['path' => '.kiro/specs/fixture-spec/tasks.md', 'oldStr' => '- [ ] 1.1', 'newStr' => '- [x] 1.1']]);
[$code] = ge_hook('tick-gate', $specReal, ['HOOK_GREEN_FILE' => $tmpGreen]);
$check('tick-gate allows a tick when the recorded fingerprint matches (test override)', $code === 0, "exit {$code}");
[$code, , $err] = ge_hook('tick-gate', $specReal, ['HOOK_GREEN_FILE' => $tmpGreen, 'HOOK_FINGERPRINT' => 'code-changed-since']);
$check('tick-gate blocks a tick when the fingerprint differs (test override)', $blocked($code, $err, 'tick-gate'), "exit {$code}");
unlink($tmpGreen);

[$code, $out] = run_proc(['php', '.kiro/hooks/scripts/post-task-verify.php', '--dry-run'], '');
$check('post-task-verify --dry-run lists the hook suite and the green record, and writes nothing', $code === 0 && str_contains($out, 'would run: hook suite') && str_contains($out, 'would record'), $out);

// ---------------------------------------------------------------------------------------------------------------
// 7. build-state
// ---------------------------------------------------------------------------------------------------------------
$s = ge_scratch();
foreach (range(1, 7) as $i) {
    file_put_contents("{$s}/docs/c{$i}.txt", (string) $i);
    ge_git($s, 'add', '-A');
    ge_git($s, 'commit', '-q', '-m', "commit number {$i}");
}
$lines = ["# Tasks"];
foreach (range(1, 12) as $i) {
    $lines[] = "- [ ] 3.{$i} " . ($i === 1 ? 'A very long task title that goes on and on well past the eighty character limit so it must be cut short here' : "Open task {$i}");
}
$lines[] = '- [x] 9.1 A finished task';
file_put_contents("{$s}/.kiro/specs/demo/tasks.md", implode("\n", $lines) . "\n");
mkdir("{$s}/.kiro/specs/other", 0775, true);
file_put_contents("{$s}/.kiro/specs/other/tasks.md", "# Other\n- [ ] 1.1 Other spec open task\n");
file_put_contents("{$s}/docs/devlog.md", "# Devlog\n\n## 1 Nov\n\n**[live] 1 Nov.** The first entry that must not be shown.\n\n**[auto] 2 Nov.** The LAST entry, with facts.\n- a commit line\n\n## Next\n\nplans.\n");
file_put_contents("{$s}/untracked.txt", "x");
$bsRun = static fn (string $dir): array => ge_run(['php', "{$dir}/.kiro/hooks/scripts/build-state.php"], '', $real, $dir);
[$code, $out, $err] = $bsRun($s);
$outLines = explode("\n", trim($out));
$check('build-state exits 0 and stays under 40 lines', $code === 0 && count($outLines) <= 40, "exit {$code}, " . count($outLines) . ' lines');
$check('build-state prints the last 5 commits only', str_contains($out, 'commit number 7') && str_contains($out, 'commit number 3') && !str_contains($out, 'commit number 2'), $out);
$check('build-state prints the uncommitted file count (git status --short)', str_contains($out, 'uncommitted files: 3') || preg_match('/uncommitted files: [1-9]/', $out) === 1, $out);
$check('build-state lists open tasks of every spec with id and text cut at 80 characters', str_contains($out, 'demo: 12 open') && str_contains($out, '- 3.1 A very long task title') && str_contains($out, '…') && str_contains($out, 'other: 1 open') && str_contains($out, '- 1.1 Other spec open task') && !str_contains($out, '9.1 A finished task') && preg_match('/^- 3\.1 .{1,81}$/mu', $out) === 1, $out);
$check('build-state caps a long task list and says how many more', preg_match('/\.\.\. and \d+ more in \.kiro\/specs\/demo\/tasks\.md/', $out) === 1, $out);
$check('build-state prints the last devlog entry only', str_contains($out, 'The LAST entry') && !str_contains($out, 'first entry that must not'), $out);
$check('build-state says no green run is recorded', str_contains($out, 'tick-gate: no green run recorded'), $out);
ge_run(['php', "{$s}/.kiro/hooks/scripts/post-task-verify.php"], '', $real + ['STUB_EXIT' => '0'], $s);
[, $out] = $bsRun($s);
$check('build-state says green on the current tree after a green run', str_contains($out, 'tick-gate: green on the current tree'), $out);
file_put_contents("{$s}/code.txt", "v9\n");
[, $out] = $bsRun($s);
$check('build-state says the tree changed since the last green run', str_contains($out, 'tick-gate: the tree changed since the last green run'), $out);
$check('build-state reports no other kiro-cli session when none runs here', preg_match('/other kiro-cli sessions in this repo\nnone/', $out) === 1, $out);
$child = proc_open(['php', '-r', 'sleep(25);', '--', 'tui.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $cp, $s);
usleep(400000);
$childPid = (int) (proc_get_status($child)['pid'] ?? 0);
[, $out] = $bsRun($s);
$check('build-state reports another kiro-cli process whose working directory is this repo', preg_match('/1 other process\(es\) with this repo as working directory: pid ' . $childPid . ' \(chat \(tui\)\)/', $out) === 1, $out);
proc_terminate($child);
proc_close($child);
ge_rrmdir($s);
$s = ge_scratch(false);
ge_rrmdir("{$s}/.kiro/specs");
[$code, $out] = $bsRun($s);
$check('build-state never fails: no git, no specs, no devlog still exits 0 with a report', $code === 0 && str_contains($out, 'no spec under .kiro/specs has a tasks.md') && str_contains($out, '(no commits yet)'), "exit {$code}, {$out}");
ge_rrmdir($s);
$check('build-state does not require lib.php (a SessionStart hook never exits 2)', preg_match("#/lib\.php'#", (string) file_get_contents('.kiro/hooks/scripts/build-state.php')) !== 1);
