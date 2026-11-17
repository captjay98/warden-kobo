<?php

declare(strict_types=1);

/**
 * Hook test script (task 1.9, R12.4): runs every hook against its violating and compliant fixture, in every
 * payload shape Kiro is documented to send, and asserts block (exit 2) and allow (exit 0). It also proves the
 * hooks fail closed: unreadable or unfamiliar payloads, script crashes and a missing php binary all block.
 *
 * Run from the repo root: php .kiro/hooks/tests/run.php
 * Exit code is 0 only when every case passes.
 */

$root = dirname(__DIR__, 3);
chdir($root);
putenv('HOOK_TEST=1');

/** @param list<string>|string $cmd */
function run_proc(array|string $cmd, string $stdin, ?string $path = null): array
{
    $env = ['HOOK_TEST' => '1', 'PATH' => $path ?? (string) getenv('PATH')];
    $proc = proc_open($cmd, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $env);
    fwrite($pipes[0], $stdin);
    fclose($pipes[0]);
    $out = stream_get_contents($pipes[1]);
    $err = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($proc), (string) $out, (string) $err];
}

function run_hook(string $script, string $stdin): array
{
    return run_proc(['php', $script], $stdin);
}

/** Run a hook's JSON command through /bin/sh, as Kiro does, with the given PATH. */
function run_shell(string $command, string $stdin, string $path): array
{
    return run_proc(['/bin/sh', '-c', $command], $stdin, $path);
}

$failures = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . ($ok || $detail === '' ? '' : "  -> {$detail}") . "\n";
    if (!$ok) {
        $failures++;
    }
};

foreach (['no-float-money', 'skeleton-boundary', 'migration-check', 'mcp-draft-only', 'package-vocabulary'] as $hook) {
    $script = ".kiro/hooks/scripts/{$hook}.php";
    foreach (['violating' => 2, 'compliant' => 0] as $kind => $expected) {
        foreach (glob(".kiro/hooks/fixtures/{$hook}/{$kind}/*.php") ?: [] as $file) {
            $content = (string) file_get_contents($file);
            preg_match('/@target\s+(\S+)/', $content, $m);
            $target = $m[1] ?? $file;
            // The same file as each payload shape Kiro is documented to send (see lib.php).
            $patch = "*** Begin Patch\n*** Add File: {$target}\n+" . str_replace("\n", "\n+", $content) . "\n*** End Patch\n";
            $shapes = [
                'fs_write create' => ['tool_name' => 'fs_write', 'tool_input' => ['command' => 'create', 'path' => $target, 'file_text' => $content]],
                'CLI write' => ['tool_name' => 'write', 'tool_input' => ['path' => $target, 'content' => $content]],
                'IDE fs_write' => ['tool_name' => 'fs_write', 'tool_input' => ['path' => $target, 'text' => $content]],
                'strReplace' => ['tool_name' => 'strReplace', 'tool_input' => ['path' => $target, 'oldStr' => '', 'newStr' => $content]],
                'apply_patch' => ['tool_name' => 'apply_patch', 'tool_input' => ['input' => $patch]],
            ];
            foreach ($shapes as $shape => $payload) {
                [$code, , $err] = run_hook($script, (string) json_encode($payload));
                $ok = $code === $expected && ($expected === 0 || str_contains($err, "[{$hook}] blocked"));
                $check("{$hook} {$kind} " . basename($file) . " ({$shape})", $ok, "exit {$code}, stderr: " . trim($err));
            }
        }
    }

    // Fail closed: anything the hook cannot read is blocked, never waved through.
    $closed = [
        'a payload that is not JSON' => 'not json',
        'an empty payload' => '',
        'a write with no tool input' => (string) json_encode(['tool_name' => 'write', 'tool_input' => []]),
        'a write with no recognisable file path' => (string) json_encode(['tool_name' => 'write', 'tool_input' => ['content' => '<?php']]),
        'a patch that writes two files' => (string) json_encode(['tool_name' => 'apply_patch', 'tool_input' => ['input' => "*** Update File: a.php\n+x\n*** Update File: b.php\n+y\n"]]),
    ];
    foreach ($closed as $label => $stdin) {
        [$code, , $err] = run_hook($script, $stdin);
        $check("{$hook} blocks {$label}", $code === 2 && str_contains($err, 'fail closed'), "exit {$code}, stderr: " . trim($err));
    }

    // The command in the hook's JSON, run the way Kiro runs it (through the shell).
    $def = json_decode((string) file_get_contents(".kiro/hooks/{$hook}.json"), true);
    $command = $def['hooks'][0]['action']['command'] ?? '';
    $compliant = glob(".kiro/hooks/fixtures/{$hook}/compliant/*.php")[0] ?? '';
    $c = (string) file_get_contents($compliant);
    preg_match('/@target\s+(\S+)/', $c, $m);
    $ok = (string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => $m[1] ?? $compliant, 'content' => $c]]);
    [$code] = run_shell($command, $ok, (string) getenv('PATH'));
    $check("{$hook} command allows a compliant write", $code === 0, "exit {$code}");
    [$code] = run_shell($command, $ok, '/nonexistent');
    $check("{$hook} command blocks when php cannot be found", $code === 2, "exit {$code}");
}

// A write outside every hook's scope is allowed even if its content field is unfamiliar: nothing to check.
[$code] = run_hook('.kiro/hooks/scripts/no-float-money.php', (string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => 'docs/notes.md', 'body' => 'x']]));
$check('no-float-money allows a write outside its scope', $code === 0, "exit {$code}");

// An in-scope write with no recognisable content field is blocked.
[$code, , $err] = run_hook('.kiro/hooks/scripts/migration-check.php', (string) json_encode(['tool_name' => 'write', 'tool_input' => ['path' => 'database/migrations/2026_11_15_000001_x.php', 'body' => 'x']]));
$check('migration-check blocks an in-scope write with no content field', $code === 2 && str_contains($err, 'fail closed'), "exit {$code}");

// Crashes inside a hook script block the call instead of letting it through.
foreach ([
    'a fatal error' => 'require ".kiro/hooks/scripts/lib.php"; undefined_function_for_test();',
    'an uncaught exception' => 'require ".kiro/hooks/scripts/lib.php"; throw new RuntimeException("boom");',
    'a warning' => 'require ".kiro/hooks/scripts/lib.php"; $a = []; echo $a["missing"];',
] as $label => $code_) {
    [$code, , $err] = run_proc(['php', '-r', $code_], '');
    $check("lib.php turns {$label} into a block", $code === 2 && str_contains($err, 'fail closed'), "exit {$code}, stderr: " . trim($err));
}

// Edits that REMOVE a violation must be allowed: only new_str counts, old_str is ignored.
$edit = (string) json_encode(['tool_name' => 'str_replace', 'tool_input' => [
    'path' => 'database/migrations/2026_11_15_000001_create_deals_table.php',
    'old_str' => "\$table->decimal('amount', 12, 2);",
    'new_str' => "\$table->bigInteger('amount_minor');",
]]);
[$code] = run_hook('.kiro/hooks/scripts/no-float-money.php', $edit);
$check('no-float-money allows an edit that fixes a violation', $code === 0, "exit {$code}");

// tick-gate, protect-kiro, guard-shell, build-state (ported from Kira, 18 Nov 2026): see gates.php.
require __DIR__ . '/gates.php';

echo $failures === 0 ? "\nAll hook checks passed.\n" : "\n{$failures} hook check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
