<?php

declare(strict_types=1);

/**
 * Hook: protect-kiro (PreToolUse, write tools AND shell). The hooks, their scripts, fixtures, tests and logs
 * (.kiro/hooks/**) and .kiroignore are owner-only: an agent that is blocked fixes its code, never the hook.
 *
 * Write tools: every path of the call (patch headers, Delete and Move to included, `..` collapsed, any case).
 * Shell: a command that CHANGES a protected path: a redirect into it, rm, rmdir, unlink, mv, tee, touch, chmod, chown,
 * truncate, dd, ed/ex/vim, cp/rsync/install/ln into it, sed -i, perl -i, git checkout/restore/reset/stash/rm/mv/apply...
 * on it, find -delete/-exec on it, an interpreter with inline code that names it, or any of those after `cd .kiro`.
 * Reading (cat, ls, grep, sed -n, git diff) and running the tests (`php .kiro/hooks/tests/run.php`) are allowed.
 * The same shell rule covers a spec's tasks.md: ticks are made with a write tool, where tick-gate checks them; a
 * `sed -i` or `echo >>` on tasks.md would skip that gate, so it is blocked here.
 * The hooks' own log writes (blocks.jsonl, sessions.jsonl, green.json) are made by hook PROCESSES, not by tool calls,
 * so this guard never sees them. There is no environment switch: only the owner edits hooks, outside the agent.
 */

require __DIR__ . '/lib.php';

const PK_HOOK = 'protect-kiro';
const PK_RULE = 'boundary.md';
const PK_WHY = 'The hooks, their scripts, fixtures, tests and logs, and .kiroignore, are owner-only: fix the code that was blocked, never the hook; only the owner edits hooks.';
const PK_MENTION = '#(?<![\w.-])(?:[\w./-]*/)?\.kiro/hooks(?![\w-])|(?<![\w.-])\.kiroignore(?![\w.-])#i';

/** @return list<string> targets of `>`, `>>`, `>|`, `&>` and `>&file` redirects outside quotes (fd duplications like 2>&1 are not targets) */
function pk_redirect_targets(string $text): array
{
    $out = [];
    $q = null;
    $n = strlen($text);
    for ($i = 0; $i < $n; $i++) {
        $c = $text[$i];
        if ($q !== null) {
            if ($c === $q) {
                $q = null;
            } elseif ($c === '\\' && $q === '"') {
                $i++;
            }
            continue;
        }
        if ($c === '\\') {
            $i++;
            continue;
        }
        if ($c === '"' || $c === "'") {
            $q = $c;
            continue;
        }
        if ($c !== '>') {
            continue;
        }
        $j = $i + 1;
        if ($j < $n && $text[$j] === '>') {
            $j++;
        }
        if ($j < $n && $text[$j] === '&') {
            if ($j + 1 < $n && (ctype_digit($text[$j + 1]) || $text[$j + 1] === '-')) {
                $i = $j;
                continue;
            }
            $j++;
        }
        if ($j < $n && $text[$j] === '|') {
            $j++;
        }
        while ($j < $n && ($text[$j] === ' ' || $text[$j] === "\t")) {
            $j++;
        }
        $word = '';
        $q2 = null;
        for (; $j < $n; $j++) {
            $d = $text[$j];
            if ($q2 !== null) {
                if ($d === $q2) {
                    $q2 = null;
                } else {
                    $word .= $d;
                }
                continue;
            }
            if ($d === '"' || $d === "'") {
                $q2 = $d;
                continue;
            }
            if ($d === '\\' && $j + 1 < $n) {
                $word .= $text[++$j];
                continue;
            }
            if (ctype_space($d) || str_contains(';|&()<>', $d)) {
                break;
            }
            $word .= $d;
        }
        if ($word !== '') {
            $out[] = $word;
        }
        $i = $j - 1;
    }
    return $out;
}

/** Is this command argument (or redirect target) a protected path, a parent of one, or a spec's tasks.md? */
function pk_arg_protected(string $a, bool $inKiro): bool
{
    $a = (string) preg_replace('#^(?:of|--target-directory|--output|--file)=#', '', $a);
    if ($a === '' || $a === '-') {
        return false;
    }
    if (str_contains($a, '$') || str_contains($a, '`')) {
        return preg_match('#\.kiro|\.kiroignore#i', $a) === 1; // built from a variable that names .kiro: cannot be resolved, so refused
    }
    $rel = hook_collapse_path($a);
    if (str_starts_with($rel, '/') || $rel === '..' || str_starts_with($rel, '../')) {
        return false; // resolves outside this repository (a scratch copy under /tmp, another checkout)
    }
    if (hook_is_protected_or_parent($rel) || strtolower(basename($rel)) === 'tasks.md') {
        return true;
    }
    if ($inKiro && !str_starts_with($a, '-')) {
        return true; // after `cd .kiro`, any relative target is inside it
    }
    return false;
}

/** @return never */
function pk_block(string $message): void
{
    hook_block(PK_HOOK, PK_RULE, 'shell', $message . ' ' . PK_WHY);
}

$payload = hook_read_payload();
$input = hook_tool_input($payload);
$tool = is_string($payload['tool_name'] ?? null) ? $payload['tool_name'] : '';
$isShell = preg_match('/^(' . HOOK_SHELL_TOOLS . ')$/i', $tool) === 1
    || (isset($input['command']) && is_string($input['command']) && !isset($input['path']) && !isset($input['file_path']) && !isset($input['filePath']));

if (!$isShell) {
    foreach (hook_all_paths($input) as $p) {
        if (hook_is_protected_path($p)) {
            hook_block(PK_HOOK, PK_RULE, hook_collapse_path($p), PK_WHY);
        }
    }
    exit(0);
}

$cmd = hook_shell_command($input);
$commands = hook_shell_commands($cmd);

// `cd`/`pushd` into .kiro (or a spec folder) makes every later relative path protected.
$inKiro = false;
foreach ($commands as $t) {
    if (in_array(basename($t[0]), ['cd', 'pushd'], true)) {
        foreach (array_slice($t, 1) as $a) {
            if (!str_starts_with($a, '-') && (hook_is_protected_or_parent($a) || preg_match('#^\.kiro/specs(/|$)#i', hook_collapse_path($a)) === 1)) {
                $inKiro = true;
            }
        }
    }
}

// Redirects, in the line and in every `bash -c` / `eval` text inside it.
foreach (array_merge([$cmd], hook_nested_shell_texts($cmd)) as $text) {
    foreach (pk_redirect_targets($text) as $target) {
        if (pk_arg_protected($target, $inKiro)) {
            pk_block('a redirect writes into .kiro/hooks, .kiroignore or a spec tasks.md.');
        }
    }
}

$interpreters = ['python', 'python3', 'ruby', 'node', 'perl', 'osascript', 'deno', 'bun', 'lua', 'php'];
$rawMentions = preg_match(PK_MENTION, str_replace(['"', "'", '`'], '', $cmd)) === 1;
$gitMutating = ['checkout', 'restore', 'reset', 'stash', 'clean', 'rm', 'mv', 'apply', 'am', 'cherry-pick', 'revert', 'merge', 'rebase', 'pull', 'switch'];

foreach ($commands as $t) {
    $head = basename($t[0]);
    $args = array_slice($t, 1);
    $operands = array_values(array_filter($args, static fn (string $a): bool => !str_starts_with($a, '-') || preg_match('#^(?:of|--target-directory|--output|--file)=#', $a) === 1));

    if (in_array($head, ['rm', 'rmdir', 'unlink', 'mv', 'tee', 'touch', 'chmod', 'chown', 'chgrp', 'truncate', 'sponge', 'shred', 'patch', 'ed', 'ex', 'vi', 'vim', 'nano', 'emacs', 'dd'], true)) {
        foreach ($operands as $a) {
            if (pk_arg_protected($a, $inKiro)) {
                pk_block("`{$head}` would change .kiro/hooks, .kiroignore or a spec tasks.md.");
            }
        }
        continue;
    }
    if (in_array($head, ['cp', 'rsync', 'install', 'ln', 'scp'], true)) {
        $dest = $operands === [] ? null : end($operands);
        foreach ($args as $i => $a) {
            if (($a === '-t' || $a === '--target-directory') && isset($args[$i + 1])) {
                $dest = $args[$i + 1];
            }
        }
        if ($dest !== null && pk_arg_protected($dest, $inKiro)) {
            pk_block("`{$head}` would write into .kiro/hooks, .kiroignore or a spec tasks.md.");
        }
        continue;
    }
    if (in_array($head, ['sed', 'perl', 'ruby', 'gsed'], true) && array_filter($args, static fn (string $a): bool => preg_match('/^-[A-Za-z]*i|^--in-place/', $a) === 1) !== []) {
        foreach ($operands as $a) {
            if (pk_arg_protected($a, $inKiro)) {
                pk_block("`{$head}` in place would edit .kiro/hooks, .kiroignore or a spec tasks.md.");
            }
        }
        continue;
    }
    if ($head === 'find' && array_filter($args, static fn (string $a): bool => in_array($a, ['-delete', '-exec', '-execdir', '-ok', '-okdir', '-fprint', '-fprintf', '-fls'], true)) !== []) {
        foreach ($operands as $a) {
            if (pk_arg_protected($a, $inKiro)) {
                pk_block('`find` with an action would change .kiro/hooks or .kiroignore.');
            }
        }
        continue;
    }
    if (($g = hook_git_parts($t)) !== null) {
        [$sub, $rest, $globals] = $g;
        $gitInKiro = $inKiro;
        foreach ($globals as $a) {
            $gitInKiro = $gitInKiro || (!str_starts_with($a, '-') && hook_is_protected_or_parent($a));
        }
        if (in_array($sub, $gitMutating, true)) {
            $paths = array_values(array_filter($rest, static fn (string $a): bool => !str_starts_with($a, '-')));
            foreach ($paths as $a) {
                if (pk_arg_protected($a, $gitInKiro) || in_array($a, ['.', '*'], true) && in_array($sub, ['checkout', 'restore', 'rm'], true)) {
                    pk_block("`git {$sub}` would overwrite or remove files under .kiro/hooks, .kiroignore or a spec tasks.md.");
                }
            }
            if ($sub === 'stash' && ($paths === [] || in_array($paths[0], ['push', 'save'], true)) && array_diff($paths, ['push', 'save', 'stash']) === []) {
                pk_block('`git stash` would shelve edits to .kiro/hooks along with everything else.');
            }
        }
        continue;
    }
    if (in_array($head, $interpreters, true)) {
        // Only what THIS command names counts (a chain such as `php artisan test && php .kiro/hooks/tests/run.php` must pass),
        // plus code fed on stdin (heredoc or pipe), which can only be judged against the whole line.
        $own = str_replace(['"', "'", '`'], '', implode(' ', $args));
        $ownMentions = preg_match(PK_MENTION, $own) === 1;
        $bare = array_values(array_filter($operands, static fn (string $a): bool => $a !== '-' && !str_starts_with($a, '<')));
        $stdinCode = $bare === [] && (str_contains($cmd, '<<') || str_contains($cmd, '|'));
        $runsScript = $head === 'php' && isset($operands[0]) && str_ends_with(strtolower($operands[0]), '.php')
            && array_filter($args, static fn (string $a): bool => preg_match('/^-[rREBF]$/', $a) === 1) === [];
        $codeFlag = array_filter($args, static fn (string $a): bool => in_array($a, ['-c', '-e', '-E', '-r', '-R', '-p', '-pe', '-ne', '-B', '--eval'], true)) !== [];
        // Inline code that names a tasks.md only counts when it also writes (reading the open tasks is fine).
        $namesTasks = $codeFlag && preg_match('/tasks\.md/i', implode(' ', $args)) === 1
            && preg_match('/write|put_contents|fputs|fwrite|rename|unlink|remove|replace|\bsub\b|append|truncate|open\([^)]*,\s*[\'"][wax+]|>>?\s*\S/i', implode(' ', $args)) === 1;
        if (!$runsScript && ($ownMentions || ($stdinCode && $rawMentions) || $inKiro || $namesTasks)) {
            pk_block("`{$head}` with inline code or an input that names .kiro/hooks, .kiroignore or a spec tasks.md cannot be checked.");
        }
    }
}
exit(0);
