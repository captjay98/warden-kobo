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
