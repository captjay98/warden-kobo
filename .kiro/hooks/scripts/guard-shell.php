<?php

declare(strict_types=1);

/**
 * Hook: guard-shell (PreToolUse, shell tools). Blocks shell commands that rewrite shared history, skip git hooks, merge
 * pull requests, delete recursively, drop or truncate data, or destroy this project's AWS resources. Every simple
 * command in a chain (`;` `&&` `||` `|`, `$( )`, `bash -c`, `eval`, sudo/env/xargs wrappers) is tokenised and checked on
 * its own, so `git -C . push origin +dev`, `bash -c 'git push -f'` and `"git" push --f"orce"` are all seen.
 *
 * Allowed on purpose: bin/deploy, `bref deploy`, `osls deploy`, `aws ... get-*|describe-*|list-*`, `aws ssm get-parameter`,
 * a normal `git push` to a feature branch, composer, php, npx playwright. The messages never repeat the command (it can
 * hold a secret), and each block is logged with the rule group: git-history, git-hooks, github, fs-delete, sql, aws, deploy.
 * A guardrail, not a sandbox: a command built from a variable or a script file cannot be read here.
 */

require __DIR__ . '/lib.php';

const GSH_HOOK = 'guard-shell';

function gsh_block(string $rule, string $why): never
{
    hook_block(GSH_HOOK, $rule, 'shell', $why . ' This is owner-only: ask the owner to run it.');
}

/** @param list<string> $rest */
function gsh_check_push(array $rest): void
{
    $positional = [];
    $valued = ['-o', '--push-option', '--repo', '--receive-pack', '--exec'];
    for ($i = 0, $n = count($rest); $i < $n; $i++) {
        $a = $rest[$i];
        if (str_starts_with($a, '--')) {
            $name = explode('=', $a, 2)[0];
            if (in_array($name, ['--force', '--force-with-lease', '--force-if-includes', '--no-verify', '--mirror', '--delete', '--all', '--prune'], true)) {
                gsh_block('git-history', "`git push {$name}` rewrites or bypasses shared history or hooks.");
            }
            if (in_array($name, $valued, true) && !str_contains($a, '=')) {
                $i++;
            }
            continue;
        }
        if (str_starts_with($a, '-') && strlen($a) > 1) {
            if (preg_match('/[fd]/', substr($a, 1)) === 1) {
                gsh_block('git-history', 'a forced or delete push (-f, -d) rewrites shared history.');
            }
            if (in_array($a, $valued, true)) {
                $i++;
            }
            continue;
        }
        $positional[] = $a;
    }
    $refspecs = array_slice($positional, 1);
    $branch = hook_current_branch();
    $onMain = in_array($branch, ['main', 'master'], true);
    if ($refspecs === [] && $onMain) {
        gsh_block('git-history', "a bare `git push` while on `{$branch}` publishes to the protected branch.");
    }
    foreach ($refspecs as $spec) {
        if (str_starts_with($spec, '+')) {
            gsh_block('git-history', 'a `+ref` push is a force push.');
        }
        if (str_starts_with($spec, ':')) {
            gsh_block('git-history', '`git push remote :ref` deletes a remote ref.');
        }
        $dst = str_contains($spec, ':') ? substr($spec, (int) strrpos($spec, ':') + 1) : $spec;
        $dst = preg_replace('#^refs/heads/#', '', $dst) ?? $dst;
        if (preg_match('#(^|/)(main|master)$#', $dst) === 1) {
            gsh_block('git-history', 'a push to main or master is owner-only: push a feature branch and let the owner merge.');
        }
        if (in_array($spec, ['HEAD', '@'], true) && $onMain) {
            gsh_block('git-history', "`git push {$spec}` while on `{$branch}` publishes to the protected branch.");
        }
    }
}

/** May this path be removed recursively? Temp folders and regenerable build output only. */
function gsh_rm_allowed(string $target): bool
{
    if (preg_match('/[$`~]/', $target) === 1) {
        return false;
    }
    $target = preg_replace('#/\*$#', '', rtrim($target, '/')) ?? $target;
    if ($target === '' || preg_match('/[*?\[\]{}]/', $target) === 1) {
        return false;
    }
    $rel = hook_collapse_path($target);
    if (str_starts_with($rel, '/')) {
        return preg_match('#^/(?:private/)?(?:tmp|var/folders)/[^/]+#', $rel) === 1 && !str_contains($rel, '/../');
    }
    if ($rel === '' || str_starts_with($rel, '..') || preg_match('#^\.(kiro|git)(/|$)#', $rel) === 1) {
        return false;
    }
    return preg_match('#(^|/)(vendor|node_modules|\.serverless|test-results|playwright-report|blob-report)(/|$)#', $rel) === 1
        || preg_match('#^\.build(/|$)#', $rel) === 1
        || preg_match('#(^|/)(bootstrap/cache|storage/framework)/#', $rel) === 1;
}

/** @param list<string> $t */
function gsh_check_aws(array $t): void
{
    $valued = ['--profile', '--region', '--output', '--endpoint-url', '--query', '--color', '--ca-bundle', '--cli-read-timeout', '--cli-connect-timeout', '--cli-binary-format'];
    $pos = [];
    $args = array_slice($t, 1);
    for ($i = 0, $n = count($args); $i < $n; $i++) {
        $a = $args[$i];
        if (str_starts_with($a, '-')) {
            if (in_array($a, $valued, true)) {
                $i++;
            }
            continue;
        }
        $pos[] = $a;
    }
    $service = $pos[0] ?? '';
    $op = $pos[1] ?? '';
    foreach (array_slice($pos, 0, 3) as $p) {
        if (preg_match('/^(?:delete|terminate)-[a-z0-9-]+$/', $p) === 1) {
            gsh_block('aws', "`aws {$service} {$p}` deletes or terminates an AWS resource.");
        }
    }
    if ($service === 's3' && $op === 'rb') {
        gsh_block('aws', '`aws s3 rb` removes a bucket.');
    }
    if ($service === 's3' && $op === 'rm' && in_array('--recursive', $args, true)) {
        gsh_block('aws', '`aws s3 rm --recursive` empties a bucket or prefix.');
    }
    if ($service === 's3' && in_array($op, ['sync', 'mv'], true) && in_array('--delete', $args, true)) {
        gsh_block('aws', '`aws s3 sync --delete` deletes objects at the destination.');
    }
}

$input = hook_tool_input(hook_read_payload());
$cmd = hook_shell_command($input);

$textTools = ['grep', 'egrep', 'fgrep', 'rg', 'ag', 'ack', 'cat', 'head', 'tail', 'less', 'more', 'wc', 'echo', 'printf', 'ls', 'diff', 'bat', 'git'];
$allText = true;

foreach (hook_shell_commands($cmd) as $t) {
    $head = basename($t[0]);
    $args = array_slice($t, 1);
    if (!in_array($head, $textTools, true)) {
        $allText = false;
    }

    foreach ($args as $a) {
        if ($a === '--no-verify') {
            gsh_block('git-hooks', '`--no-verify` skips the git hooks, which hides failures.');
        }
    }

    if (($g = hook_git_parts($t)) !== null) {
        [$sub, $rest, $globals] = $g;
        foreach (array_merge($globals, $rest) as $a) {
            if (preg_match('/^core\.hookspath/i', $a) === 1) {
                gsh_block('git-hooks', 'redirecting git hooks (core.hooksPath) hides failures.');
            }
        }
        if ($sub === 'commit') {
            foreach ($rest as $i => $a) {
                if (preg_match('/^-[A-Za-z]*n[A-Za-z]*$/', $a) === 1 && !in_array($rest[$i - 1] ?? '', ['-m', '--message', '-F', '-C', '-c'], true)) {
                    gsh_block('git-hooks', '`git commit -n` skips the git hooks.');
                }
            }
        }
        if ($sub === 'push') {
            gsh_check_push($rest);
        }
        if ($sub === 'reset' && in_array('--hard', $rest, true)) {
            gsh_block('git-history', '`git reset --hard` discards uncommitted work.');
        }
        if ($sub === 'clean') {
            $dry = false;
            foreach ($rest as $a) {
                if ($a === '--dry-run' || preg_match('/^-[A-Za-z]*n[A-Za-z]*$/', $a) === 1) {
                    $dry = true;
                }
            }
            if (!$dry) {
                gsh_block('git-history', '`git clean` deletes untracked files (only a dry run, `-n`, is allowed).');
            }
        }
        continue;
    }

    if ($head === 'gh') {
        $pos = array_values(array_filter($args, static fn (string $a): bool => !str_starts_with($a, '-')));
        $pairs = ['pr' => ['merge'], 'repo' => ['delete', 'archive', 'rename'], 'release' => ['delete'], 'secret' => ['set', 'delete', 'remove'], 'workflow' => ['disable']];
        foreach ($pos as $i => $p) {
            if (isset($pairs[$p], $pos[$i + 1]) && in_array($pos[$i + 1], $pairs[$p], true)) {
                gsh_block('github', "`gh {$p} {$pos[$i + 1]}` is owner-only (the owner merges and administers the repository).");
            }
        }
        if (preg_match('/(?:^|\s)(?:-X\s*|--method[\s=])(?:DELETE|PUT|PATCH)\b/i', implode(' ', $args)) === 1) {
            gsh_block('github', 'mutating the GitHub API directly (DELETE, PUT, PATCH) is owner-only.');
        }
        continue;
    }

    if ($head === 'rm') {
        $recursive = false;
        $targets = [];
        $dashdash = false;
        $skipNext = false;
        foreach ($args as $i => $a) {
            if ($skipNext) {
                $skipNext = false;
                continue;
            }
            if (preg_match('/^(?:\d*|&)[<>]/', $a) === 1) {
                $skipNext = preg_match('/^(?:\d*|&)[<>]+&?$/', $a) === 1; // a bare `>` is followed by its target file
                continue; // a redirect (2>/dev/null, >out.txt, 2>) is not something rm removes
            }
            if (!$dashdash && $a === '--') {
                $dashdash = true;
            } elseif (!$dashdash && str_starts_with($a, '--')) {
                $recursive = $recursive || $a === '--recursive';
            } elseif (!$dashdash && str_starts_with($a, '-') && strlen($a) > 1) {
                $recursive = $recursive || preg_match('/[rR]/', $a) === 1;
            } else {
                $targets[] = $a;
            }
        }
        if ($recursive) {
            if ($targets === []) {
                gsh_block('fs-delete', 'a recursive `rm` with no target it can see is irreversible.');
            }
            foreach ($targets as $x) {
                if (!gsh_rm_allowed($x)) {
                    gsh_block('fs-delete', 'a recursive `rm` (rm -rf, -fr, -r -f) is irreversible. Only vendor, node_modules, .build, .serverless, framework caches, test output and folders under /tmp may be removed recursively.');
                }
            }
        }
        continue;
    }

    if ($head === 'aws') {
        gsh_check_aws($t);
        continue;
    }

    $runner = $head;
    $rest = $args;
    if (in_array($head, ['npx', 'pnpx', 'bunx', 'yarn', 'pnpm', 'npm'], true)) {
        foreach (array_slice($args, 0, 4) as $i => $a) {
            if (in_array(basename($a), ['bref', 'osls', 'serverless', 'sls'], true)) {
                $runner = basename($a);
                $rest = array_slice($args, $i + 1);
                break;
            }
        }
    }
    if (in_array($runner, ['bref', 'osls', 'serverless', 'sls'], true)) {
        foreach ($rest as $a) {
            if (!str_starts_with($a, '-') && in_array($a, ['remove', 'destroy'], true)) {
                gsh_block('deploy', "`{$runner} {$a}` tears down the deployed stack.");
            }
        }
    }
}

// SQL: only when something other than a plain text tool runs (grep, cat, echo and git may mention DROP freely).
if (!$allText) {
    $lower = strtolower($cmd);
    $objects = 'database|schema|table|index|trigger|view|materialized|role|user|owned|extension|function|procedure|type|sequence|column|constraint|policy|publication|subscription|tablespace|domain|cast|aggregate|rule|server|foreign|event|operator|collation|language|group';
    if (preg_match('/\bdrop\s+(?:' . $objects . ')\b/', $lower) === 1 || preg_match('/\bdropdb\b/', $lower) === 1 || preg_match('/\bpg_restore\b[^;&|]*--clean/', $lower) === 1) {
        gsh_block('sql', 'SQL DROP (and dropdb, pg_restore --clean) destroys data.');
    }
    if (preg_match('/\b(?:psql|mysql|mariadb|sqlite3|tinker|db::|schema::|pg_\w+|statement)/', $lower) === 1 && preg_match('/\btruncate\s+(?:table\s+)?(?:only\s+)?["\w]/', $lower) === 1) {
        gsh_block('sql', 'SQL TRUNCATE destroys data.');
    }
}
exit(0);
