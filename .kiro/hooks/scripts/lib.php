<?php

declare(strict_types=1);

/**
 * Shared helpers for the Warden + Kobo PreToolUse hooks.
 *
 * Contract (kiro.dev/docs/hooks/actions): the event JSON arrives on stdin. Exit 0 allows the tool call. Exit 2
 * blocks a PreToolUse call and sends stderr to the agent. ANY OTHER exit code only shows a warning and the call
 * PROCEEDS (CLI), so a crash, a PHP fatal error or a missing `php` would silently allow the write.
 *
 * These hooks therefore fail closed:
 * - every error, uncaught exception and fatal error in a script is turned into exit 2 (the guard below);
 * - each hook's command is `php ... || exit 2`, so a missing php binary also blocks;
 * - a write call whose payload has no tool input, no recognisable file path or no recognisable content is
 *   blocked rather than waved through, so a payload shape we have not seen is loud, not silent.
 *
 * Payload shapes handled (kiro.dev docs and the IDE probes at awslabs.github.io/aidlc-workflows, "Kiro IDE hook
 * payload"): {tool_name, tool_input} with tool_input {path, content} (CLI `write`), {path, text} (IDE fs_write),
 * {path, oldStr, newStr} or {path, old_str, new_str} (str_replace), and patch text with "*** Update File:" or
 * "+++ b/" headers (apply_patch). A timeout still lets the call proceed; the scripts are kept far below the
 * 10-second timeout. The Pest arch tests in CI remain the final gate (writes through the shell skip all hooks).
 */

const HOOK_MONEY_WORDS = '/(amount|price|fee|balance|total|minor|kobo|naira)/i';

/** Block the call: the one way a hook may refuse. @return never */
function hook_fail(string $reason): void
{
    fwrite(STDERR, "[hook] blocked: {$reason} (fail closed)\n");
    exit(2);
}

// Fail-closed guard, installed as soon as a script requires this file.
set_error_handler(static function (int $no, string $msg, string $file, int $line): bool {
    hook_fail("hook script error: {$msg} at " . basename($file) . ":{$line}");
});
set_exception_handler(static function (Throwable $e): void {
    hook_fail('hook script exception: ' . $e->getMessage());
});
register_shutdown_function(static function (): void {
    $e = error_get_last();
    if ($e !== null && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        hook_fail('hook script fatal error: ' . $e['message']);
    }
});

/** @return array<string, mixed> */
function hook_read_payload(): array
{
    $raw = stream_get_contents(STDIN);
    if ($raw === false || trim($raw) === '') {
        hook_fail('the event payload is empty');
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        hook_fail('the event payload is not valid JSON');
    }
    return $data;
}

/** @param array<string, mixed> $payload @return array<string, mixed> */
function hook_tool_input(array $payload): array
{
    foreach (['tool_input', 'toolInput', 'input'] as $key) {
        if (isset($payload[$key]) && is_array($payload[$key]) && $payload[$key] !== []) {
            return $payload[$key];
        }
    }
    $tool = is_string($payload['tool_name'] ?? null) ? $payload['tool_name'] : 'unknown tool';
    hook_fail("no tool input in the {$tool} event, so the write cannot be checked. Update the field names in .kiro/hooks/scripts/lib.php");
}

/** Patch text, if this is a patch-style edit. @param array<string, mixed> $input */
function hook_patch_text(array $input): ?string
{
    foreach (['patch', 'input', 'diff'] as $key) {
        if (isset($input[$key]) && is_string($input[$key])
            && preg_match('/^(\*\*\* (Update|Add) File: |\+\+\+ )/m', $input[$key]) === 1) {
            return $input[$key];
        }
    }
    return null;
}

/**
 * The file path(s) the call writes. Never empty: a write with no recognisable path is blocked.
 * @param array<string, mixed> $input @return non-empty-list<string>
 */
function hook_paths(array $input): array
{
    $paths = [];
    foreach (['path', 'file_path', 'filePath', 'filename', 'target', 'targetFile', 'target_file', 'file'] as $key) {
        if (isset($input[$key]) && is_string($input[$key]) && $input[$key] !== '') {
            $paths[] = $input[$key];
        }
    }
    $patch = hook_patch_text($input);
    if ($patch !== null && preg_match_all('#^(?:\*\*\* (?:Update|Add) File: |\+\+\+ (?:b/)?)(\S+)#m', $patch, $m) > 0) {
        foreach ($m[1] as $p) {
            if ($p !== '/dev/null') {
                $paths[] = $p;
            }
        }
    }
    if ($paths === []) {
        hook_fail('a write call with no recognisable file path (fields: ' . implode(', ', array_keys($input)) . '). Update the field names in .kiro/hooks/scripts/lib.php');
    }
    $paths = array_values(array_unique($paths));
    if (count($paths) > 1) {
        // The scripts check one file's rules against the added text; a multi-file patch would mix them.
        hook_fail('one call writes ' . count($paths) . ' files (' . implode(', ', $paths) . '). Write one file per call so each file is checked');
    }
    return $paths;
}

/**
 * The text an edit ADDS. Old text (old_str) is never read, so an edit that removes a violation is allowed.
 * @param array<string, mixed> $input
 */
function hook_added_text(array $input): string
{
    $parts = [];
    $found = false;
    foreach (['file_text', 'content', 'text', 'new_str', 'new_string', 'newStr', 'newText', 'new_content', 'insert_text', 'insertText'] as $key) {
        if (isset($input[$key]) && is_string($input[$key])) {
            $parts[] = $input[$key];
            $found = true;
        }
    }
    $patch = hook_patch_text($input);
    if ($patch !== null) {
        // Added lines only ('+', not the '+++' header), so a patch that removes a violation is allowed.
        foreach (preg_split('/\R/', $patch) ?: [] as $line) {
            if (str_starts_with($line, '+') && !str_starts_with($line, '+++')) {
                $parts[] = substr($line, 1);
            }
        }
        $found = true;
    }
    if (!$found) {
        hook_fail('a write call with no recognisable content field (fields: ' . implode(', ', array_keys($input)) . '). Update the field names in .kiro/hooks/scripts/lib.php');
    }
    return implode("\n", $parts);
}

function hook_rel_path(string $path): string
{
    $path = str_replace('\\', '/', $path);
    $root = str_replace('\\', '/', (string) getcwd());
    if ($root !== '' && str_starts_with($path, $root . '/')) {
        $path = substr($path, strlen($root) + 1);
    }
    return ltrim($path, './') === '' ? $path : preg_replace('#^\./#', '', $path);
}

/** Lines of added text, with 1-based numbers. Comment-only lines are skipped (the rules police code, not prose). */
function hook_code_lines(string $text): array
{
    $out = [];
    foreach (preg_split('/\R/', $text) ?: [] as $i => $line) {
        $trim = ltrim($line);
        if ($trim === '' || str_starts_with($trim, '//') || str_starts_with($trim, '#') || str_starts_with($trim, '*') || str_starts_with($trim, '/*')) {
            continue;
        }
        $out[] = [$i + 1, $line];
    }
    return $out;
}

/** Everything under .kiro/ is hook tooling and fixtures; the rules never apply to it. */
function hook_exempt(string $rel): bool
{
    return str_starts_with($rel, '.kiro/');
}

/** @return never */
function hook_block(string $hook, string $rule, string $file, string $message, int $line = 0): void
{
    $where = $file . ($line > 0 ? ':' . $line : '');
    fwrite(STDERR, "[{$hook}] blocked: {$message}\n  where: {$where}\n  rule:  {$rule}\n");
    if (getenv('HOOK_TEST') !== '1') {
        // Log of real blocks, kept for the Kiro write-up (task 1.9).
        $dir = dirname(__DIR__) . '/logs';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents(
            $dir . '/blocks.jsonl',
            json_encode(['at' => gmdate('c'), 'hook' => $hook, 'rule' => $rule, 'file' => $where, 'message' => $message], JSON_UNESCAPED_SLASHES) . "\n",
            FILE_APPEND | LOCK_EX,
        );
    }
    exit(2);
}

// ---------------------------------------------------------------------------------------------------------------
// Added for tick-gate, protect-kiro and guard-shell (shell parsing, every path of a call, the protected paths).
// ---------------------------------------------------------------------------------------------------------------

const HOOK_WRITE_TOOLS = 'write|fs_write|fsWrite|create_file|str_replace|strReplace|fs_append|fsAppend|edit_file|apply_patch';
const HOOK_SHELL_TOOLS = 'shell|execute_bash|executeBash|bash';

function hook_root(): string
{
    return dirname(__DIR__, 3);
}

/** The tests set HOOK_TEST=1; only then are the HOOK_* overrides (branch, fingerprint, green file) honoured. */
function hook_test_mode(): bool
{
    return getenv('HOOK_TEST') === '1';
}

/**
 * Every file path the call writes: path fields, patch headers (Update, Add, Delete, Move to) and `destination`.
 * Never empty: a call with no recognisable path is blocked.
 * @param array<string, mixed> $input @return non-empty-list<string>
 */
function hook_all_paths(array $input): array
{
    $paths = [];
    foreach (['path', 'file_path', 'filePath', 'filename', 'target', 'targetFile', 'target_file', 'file', 'destination'] as $key) {
        if (isset($input[$key]) && is_string($input[$key]) && $input[$key] !== '') {
            $paths[] = $input[$key];
        }
    }
    foreach (['patch', 'input', 'diff'] as $key) {
        if (isset($input[$key]) && is_string($input[$key])
            && preg_match_all('#^(?:\*\*\* (?:Update|Add|Delete) File: |\*\*\* Move to: |\+\+\+ (?:b/)?)(\S.*?)\s*$#m', $input[$key], $m) > 0) {
            foreach ($m[1] as $p) {
                if ($p !== '/dev/null') {
                    $paths[] = $p;
                }
            }
        }
    }
    if ($paths === []) {
        hook_fail('a write call with no recognisable file path (fields: ' . implode(', ', array_keys($input)) . '). Update the field names in .kiro/hooks/scripts/lib.php');
    }
    return array_values(array_unique($paths));
}

/** Path relative to the repo root with `.` and `..` collapsed, so `docs/../.kiro/hooks/x` cannot hide. */
function hook_collapse_path(string $path): string
{
    $path = str_replace('\\', '/', trim($path));
    $abs = str_starts_with($path, '/');
    $out = [];
    foreach (explode('/', $path) as $seg) {
        if ($seg === '' || $seg === '.') {
            continue;
        }
        if ($seg === '..') {
            if ($out !== [] && end($out) !== '..') {
                array_pop($out);
                continue;
            }
            if ($abs) {
                continue;
            }
        }
        $out[] = $seg;
    }
    $joined = implode('/', $out);
    if (!$abs) {
        return $joined;
    }
    $full = '/' . $joined;
    foreach ([hook_root(), (string) realpath(hook_root())] as $r) {
        $r = rtrim(str_replace('\\', '/', $r), '/');
        if ($r === '') {
            continue;
        }
        if ($full === $r) {
            return '';
        }
        if (str_starts_with($full, $r . '/')) {
            return substr($full, strlen($r) + 1);
        }
    }
    return $full;
}

/** The hooks, their scripts, fixtures, tests and logs, and .kiroignore. Case-insensitive (macOS file systems). */
function hook_is_protected_path(string $rel): bool
{
    $rel = strtolower(hook_collapse_path($rel));
    return preg_match('#^\.kiro/hooks(/|$)#', $rel) === 1 || $rel === '.kiroignore';
}

/** A protected path, or a folder that contains one (`.kiro`): removing or replacing it removes the hooks. */
function hook_is_protected_or_parent(string $rel): bool
{
    return hook_is_protected_path($rel) || strtolower(hook_collapse_path($rel)) === '.kiro';
}

/** The shell command of a shell event. Blocks when there is none. @param array<string, mixed> $input */
function hook_shell_command(array $input): string
{
    foreach (['command', 'cmd', 'script'] as $key) {
        if (isset($input[$key]) && is_string($input[$key]) && trim($input[$key]) !== '') {
            return $input[$key];
        }
    }
    hook_fail('a shell call with no recognisable command (fields: ' . implode(', ', array_keys($input)) . '). Update the field names in .kiro/hooks/scripts/lib.php');
}

/** @return list<string> */
function hook_tokenize(string $s): array
{
    $tokens = [];
    $cur = '';
    $q = null;
    $has = false;
    for ($i = 0, $n = strlen($s); $i < $n; $i++) {
        $c = $s[$i];
        if ($q !== null) {
            if ($c === $q) {
                $q = null;
            } elseif ($c === '\\' && $q === '"' && $i + 1 < $n) {
                $cur .= $s[++$i];
            } else {
                $cur .= $c;
            }
            continue;
        }
        if ($c === '"' || $c === "'") {
            $q = $c;
            $has = true;
            continue;
        }
        if ($c === '\\' && $i + 1 < $n) {
            $cur .= $s[++$i];
            $has = true;
            continue;
        }
        if (ctype_space($c)) {
            if ($cur !== '' || $has) {
                $tokens[] = $cur;
                $cur = '';
                $has = false;
            }
            continue;
        }
        $cur .= $c;
    }
    if ($cur !== '' || $has) {
        $tokens[] = $cur;
    }
    return $tokens;
}

/** Split a command line on ; && || | & newline ( ) and backticks, outside quotes. @return list<string> */
function hook_split_segments(string $cmd): array
{
    $segs = [];
    $cur = '';
    $q = null;
    for ($i = 0, $n = strlen($cmd); $i < $n; $i++) {
        $c = $cmd[$i];
        if ($q !== null) {
            $cur .= $c;
            if ($c === $q) {
                $q = null;
            }
            continue;
        }
        if ($c === '\\' && $i + 1 < $n) {
            $cur .= $c . $cmd[++$i];
            continue;
        }
        if ($c === '"' || $c === "'") {
            $q = $c;
            $cur .= $c;
            continue;
        }
        if (str_contains(";&|\n`()", $c)) {
            $segs[] = $cur;
            $cur = '';
            continue;
        }
        $cur .= $c;
    }
    $segs[] = $cur;
    return array_values(array_filter(array_map('trim', $segs), static fn (string $s): bool => $s !== ''));
}

/**
 * Every simple command in a shell line as a token list. Wrappers (sudo, env, time, xargs...) are removed and the text
 * of `bash -c "..."` and `eval ...` is parsed again, so `;` `&&` `||` `|` chains are each checked.
 * @return list<list<string>>
 */
function hook_shell_commands(string $cmd, int $depth = 0): array
{
    $out = [];
    if ($depth > 4) {
        return $out;
    }
    foreach (hook_split_segments($cmd) as $seg) {
        $t = hook_tokenize($seg);
        $guard = 0;
        while ($t !== [] && $guard++ < 10) {
            if (preg_match('/^[A-Za-z_]\w*=/', $t[0]) === 1) {
                array_shift($t);
                continue;
            }
            $head = basename($t[0]);
            if (in_array($head, ['sudo', 'time', 'nohup', 'command', 'exec', 'builtin', 'nice', 'xargs', 'then', 'do', 'else', '!'], true)) {
                array_shift($t);
                while ($t !== [] && str_starts_with($t[0], '-')) {
                    array_shift($t);
                }
                continue;
            }
            if ($head === 'env') {
                array_shift($t);
                while ($t !== [] && (str_starts_with($t[0], '-') || preg_match('/^[A-Za-z_]\w*=/', $t[0]) === 1)) {
                    array_shift($t);
                }
                if ($t === []) {
                    $t = ['env'];
                    break;
                }
                continue;
            }
            break;
        }
        if ($t === []) {
            continue;
        }
        $out[] = $t;
        $head = basename($t[0]);
        if (in_array($head, ['sh', 'bash', 'zsh', 'dash', 'ksh'], true)) {
            foreach ($t as $i => $tok) {
                if (preg_match('/^-[A-Za-z]*c[A-Za-z]*$/', $tok) === 1 && isset($t[$i + 1])) {
                    array_push($out, ...hook_shell_commands($t[$i + 1], $depth + 1));
                    break;
                }
            }
        } elseif ($head === 'eval') {
            array_push($out, ...hook_shell_commands(implode(' ', array_slice($t, 1)), $depth + 1));
        }
    }
    return $out;
}

/**
 * The text of every `bash -c "..."` / `eval ...` inside a command line, at any depth (for scans that need the raw
 * text, such as redirects). @return list<string>
 */
function hook_nested_shell_texts(string $cmd, int $depth = 0): array
{
    $out = [];
    if ($depth > 4) {
        return $out;
    }
    foreach (hook_split_segments($cmd) as $seg) {
        $t = hook_tokenize($seg);
        while ($t !== [] && (preg_match('/^[A-Za-z_]\w*=/', $t[0]) === 1 || in_array(basename($t[0]), ['sudo', 'env', 'time', 'nohup', 'command', 'exec'], true))) {
            array_shift($t);
        }
        if ($t === []) {
            continue;
        }
        $head = basename($t[0]);
        $text = null;
        if (in_array($head, ['sh', 'bash', 'zsh', 'dash', 'ksh'], true)) {
            foreach ($t as $i => $tok) {
                if (preg_match('/^-[A-Za-z]*c[A-Za-z]*$/', $tok) === 1 && isset($t[$i + 1])) {
                    $text = $t[$i + 1];
                    break;
                }
            }
        } elseif ($head === 'eval') {
            $text = implode(' ', array_slice($t, 1));
        }
        if ($text !== null) {
            $out[] = $text;
            array_push($out, ...hook_nested_shell_texts($text, $depth + 1));
        }
    }
    return $out;
}

/**
 * Split a git command into [subcommand, rest, globalOptions]. @param list<string> $t
 * @return array{string, list<string>, list<string>}|null
 */
function hook_git_parts(array $t): ?array
{
    if (basename($t[0]) !== 'git') {
        return null;
    }
    $i = 1;
    $globals = [];
    $n = count($t);
    while ($i < $n && str_starts_with($t[$i], '-')) {
        $globals[] = $t[$i];
        if (in_array($t[$i], ['-C', '-c', '--git-dir', '--work-tree', '--namespace', '--exec-path'], true) && $i + 1 < $n) {
            $globals[] = $t[$i + 1];
            $i++;
        }
        $i++;
    }
    if ($i >= $n) {
        return null;
    }
    return [$t[$i], array_slice($t, $i + 1), $globals];
}

function hook_current_branch(): string
{
    $env = getenv('HOOK_BRANCH');
    if (hook_test_mode() && is_string($env) && $env !== '') {
        return $env;
    }
    return trim((string) @shell_exec('git -C ' . escapeshellarg(hook_root()) . ' branch --show-current 2>/dev/null'));
}
