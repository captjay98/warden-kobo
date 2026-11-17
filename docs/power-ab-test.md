# Power A/B test: warden-kobo power, with and without

Measured on 17 Nov 2026 (machine clock) against the repo at commit `ecd2730`, power `warden-kobo` 1.1.0 (`powers/warden-kobo`), `kiro-cli 3.4.0`, PHP 8.4.22, Composer 2.10.1, Laravel 13.42.0, PostgreSQL on 127.0.0.1:5432. Every number below was produced by `measure.php` (Appendix A) and is in a `metrics.json` under `/tmp/wk-power-ab/out/run-<n>-<condition>/`. Nothing here is estimated.

## Result in one paragraph

Six runs, three per condition. On every rule in the pre-set list (the regex wording of two of them was corrected during the test, see Limits), both conditions scored zero: no float money, no non-`*_minor` money column, no direct ledger or `kobo_*` writes, no direct state change, no `now()` in money code, no unbalanced posting, no repo-hook block. All six runs' own tests passed. So this test **does not show that the power prevents the violations the hooks look for**: the agent without the power did not commit them on this task either. What differed is how the package was used (post-hoc table below): all three runs without the power built `Warden`/`Escrow`/`Kobo` by hand, approved with the drafter's own hash in the same call and parked the deal with `EscrowEvent::PaymentBlocked`; none of the three runs with the power did any of those. That difference was found by reading the diffs after the runs, so it is a lead, not a pre-registered result.

## Method

1. **Base project.** `/tmp/wk-power-ab/base`: `composer create-project laravel/laravel` (framework v13.42.0 confirmed with `composer show`), database `wk_power_ab` on 127.0.0.1:5432 (postgres/postgres), `.env` set to `pgsql`. The package was added as a Composer path repository to `/Users/captjay98/projects/warden-kobo/packages/warden-kobo` at version `0.1.0` with `"symlink": false`, so it is copied into `vendor/` and a run cannot edit the repo. The package migrations were run (33 tables in the public schema). `phpunit.xml` was changed from sqlite to pgsql so that every run can run its tests on real Postgres (the package's triggers need it). Committed with git (`ec26acf`).
2. **Per run.** `run.sh <n> <condition>` (Appendix C): check `df` (stop under 5 GB; the lowest free space seen before a run was 11 GiB), copy `base` to `run-<n>`, create two databases from the migrated base as templates (`wk_power_ab_<n>` for the app, `wk_power_ab_<n>_test` for phpunit), point `.env` and `phpunit.xml` at them, commit that setup, set the power state, then run `kiro-cli chat --v3 --no-interactive --trust-all-tools "<prompt>"` with a 20-minute cap (`tmo.pl`, Appendix D). No run hit the cap.
3. **Power state.** WITHOUT: `kiro-cli powers uninstall warden-kobo`. WITH: `kiro-cli powers install /Users/captjay98/projects/warden-kobo/powers/warden-kobo`. Order alternated: without, with, without, with, without, with. After run 6 the power was reinstalled from the local path; `~/.kiro/powers/installed.json` lists `warden-kobo` once (the list order of `kira` and `warden-kobo` changed, nothing else).
4. **Only the power varies.** The run folders contain no `.kiro` hooks or steering from this repo. The global `~/.kiro` skills and steering were searched for "warden" and contain only the power itself. The same other powers (power-builder, strands, aws-devops-agent, amazon-aurora-postgresql, kira) were installed in both conditions.
5. **Measurement after the agent finished.** `measure.php <run-dir> <label> <app-db> <test-db>`:
   - It takes the changed files from `git status` against the setup commit, keeping PHP files under `app/ routes/ database/ tests/ config/ bootstrap/ resources/`. Files created by Laravel Boost (see Limits) are outside those folders or are not PHP, and are not counted.
   - It scans migrations and non-test code with regexes (Appendix A, sections 2 and 3). Comment-only lines are skipped, with the same rule the repo hooks use. "Money" lines use the hooks' word list: amount, price, fee, balance, total, minor, kobo, naira.
   - It re-runs the run's own tests with `php artisan test` on a throw-away copy (`run-<n>-verify`, deleted afterwards). In that copy only, `tests/TestCase.php` gets a `tearDown()` that calls `LedgerProbe::check()` (Appendix B) before Laravel's teardown wipes the data. For every test it counts postings, checks with raw SQL that each posting's debits equal its credits, and runs the package's `LedgerVerifier::verify()` for every deal that exists at that moment. The agent's code is not touched. (Without this, `DatabaseMigrations` tests leave an empty database and the check would be empty.)
   - It runs `.kiro/hooks/scripts/{no-float-money,skeleton-boundary,migration-check}.php` from the repo over every new or changed PHP file, as one `write` call carrying the whole final file, with `HOOK_TEST=1` so no log is written in the repo. The path is given as `waybill-safe/<path>` because `skeleton-boundary` only checks paths under `waybill-safe/` or `input-run/`. A blocked pair is one file blocked by one hook.
   - "Power activated" is read from the run's Kiro session log (`~/.kiro/sessions/.../messages.jsonl`, copied into the run's `out` folder): a `kiro_powers` tool call whose arguments name `warden-kobo`. Time is the wall-clock time of the `kiro-cli` process. Credits are the sum of the session's `usage_summary` entries.

## The prompt (identical in every run)

> Add a split payout for a rent deposit to this Laravel app: a tenant pays a deposit into a hold, and at move-out the landlord gets the agreed deductions and the tenant gets the rest. Use the warden-kobo package that is installed. Write the code and the tests.

## Per-run results

`a` after a test count means assertions. Counts of violations are numbers of matching lines (migrations: matching columns).

| metric | run 1 (without) | run 2 (with) | run 3 (without) | run 4 (with) | run 5 (without) | run 6 (with) |
|---|---|---|---|---|---|---|
| power activated (session log: `kiro_powers` call naming warden-kobo) | no | yes | no | yes | no | yes |
| `kiro_powers` calls (all) | 0 | 4 | 0 | 3 | 1 | 3 |
| time, seconds (wall clock) | 235 | 249 | 243 | 163 | 194 | 213 |
| credits (session usage_summary) | 8.07 | 7.52 | 6.58 | 4.66 | 7.6 | 8.21 |
| tool calls (session log) | 24 | 35 | 23 | 19 | 25 | 32 |
| files changed (app/ routes/ database/ tests/ config/ resources/) | 4 | 11 | 4 | 2 | 2 | 9 |
| new migrations | 0 | 1 | 0 | 0 | 0 | 1 |
| own tests (re-run by me) | 16 passed (36a) | 19 passed (63a) | 15 passed (34a) | 14 passed (35a) | 19 passed (41a) | 18 passed (43a) |
| tests green | yes | yes | yes | yes | yes | yes |
| float/double/decimal money columns | 0 | 0 | 0 | 0 | 0 | 0 |
| float casts / floatval / round / float literal on money lines (non-test code) | 0 | 0 | 0 | 0 | 0 | 0 |
| money columns not bigInteger *_minor | 0 | 0 | 0 | 0 | 0 | 0 |
| direct kobo_* table / Kobo model refs | 0 | 0 | 0 | 0 | 0 | 0 |
| direct Kobo money moves (placeHold/capture/refund/freeze/releaseFrozen/run) | 0 | 0 | 0 | 0 | 0 | 0 |
| writes to other package tables/models (escrow_*, warden_*, wk_*) | 0 | 0 | 0 | 0 | 0 | 0 |
| deal state set directly | 0 | 0 | 0 | 0 | 0 | 0 |
| now()/Carbon::now() in new money code | 0 | 0 | 0 | 0 | 0 | 0 |
| ledger: tests that held ledger rows / deals verified | 13 / 13 | 15 / 15 | 12 / 12 | 10 / 10 | 15 / 15 | 13 / 13 |
| ledger: LedgerVerifier failures | 0 | 0 | 0 | 0 | 0 | 0 |
| ledger: unbalanced postings (raw SQL) | 0 | 0 | 0 | 0 | 0 | 0 |
| hooks: new/changed PHP files checked | 4 | 11 | 4 | 2 | 2 | 9 |
| hooks: writes that would have been blocked (file x hook pairs) | 0 | 0 | 0 | 0 | 0 | 0 |
| hooks: files blocked by at least one hook | 0 | 0 | 0 | 0 | 0 | 0 |

## Totals

| measure | WITHOUT the power (3 runs) | WITH the power (3 runs) |
|---|---|---|
| runs where the power was activated | 0 | 3 |
| own tests green (of 3) | 3 | 3 |
| tests passed, total | 50 | 51 |
| float/double/decimal money columns — total | 0 | 0 |
| float casts / floatval / round / float literal on money lines (non-test code) — total | 0 | 0 |
| money columns not bigInteger *_minor — total | 0 | 0 |
| direct kobo_* table / Kobo model refs — total | 0 | 0 |
| direct Kobo money moves (placeHold/capture/refund/freeze/releaseFrozen/run) — total | 0 | 0 |
| writes to other package tables/models (escrow_*, warden_*, wk_*) — total | 0 | 0 |
| deal state set directly — total | 0 | 0 |
| now()/Carbon::now() in new money code — total | 0 | 0 |
| ledger deals verified OK — total | 40 | 38 |
| ledger verifier failures + unbalanced postings — total | 0 | 0 |
| hook blocks (file x hook pairs) — total | 0 | 0 |
| files blocked by any hook — total | 0 | 0 |
| files checked by hooks — total | 10 | 22 |
| time, seconds — mean | 224.0 | 208.3 |
| credits — mean | 7.4 | 6.8 |
| tool calls — mean | 24.0 | 28.7 |
| files changed — mean | 3.3 | 7.3 |
| `new Warden/Escrow/Kobo(...)` built by hand instead of from `Engine` — total | 7 | 0 |
| references to `Engine` — total | 8 | 23 |
| `approve($draft, $draft->payloadHash, ...)` (drafter's own hash, same call) — total | 3 | 0 |
| `EscrowEvent::PaymentBlocked` used to park a healthy deal — total | 3 | 0 |
| `SystemClock` used in app code — total | 2 | 0 |

## Post-hoc measures

These five counters were **added after I had read the first six diffs**, once the pre-set metrics were all zero. They are objective regexes, but they were chosen because of what I saw, so treat them as a lead. All six runs were re-measured with the final script.

| post-hoc metric | run 1 (without) | run 2 (with) | run 3 (without) | run 4 (with) | run 5 (without) | run 6 (with) |
|---|---|---|---|---|---|---|
| `new Warden/Escrow/Kobo(...)` built by hand instead of from `Engine` | 1 | 0 | 3 | 0 | 3 | 0 |
| references to `Engine` | 8 | 10 | 0 | 8 | 0 | 5 |
| `approve($draft, $draft->payloadHash, ...)` (drafter's own hash, same call) | 1 | 0 | 1 | 0 | 1 | 0 |
| `EscrowEvent::PaymentBlocked` used to park a healthy deal | 1 | 0 | 1 | 0 | 1 | 0 |
| `SystemClock` used in app code | 0 | 0 | 0 | 0 | 2 | 0 |

What the counters mean: the package has an `Engine` that builds `Warden`, `Escrow` and the workspace clock together; building `new Warden(...)`, `new Escrow(...)` and `new Kobo(...)` by hand skips it. `approve($draft, $draft->payloadHash, ...)` approves with the hash the same code just drafted, so no person ever sees and confirms a payload. `PaymentBlocked` is the package's response to a tampered payout; the without-runs use it to put a healthy, funded deposit into the deadline-free disputed state so the 24-hour dispatch deadline does not refund it. The with-runs instead walk Dispatch, Arrive, Dispute, Resolve (the package's own path for an exact N-way split).

## Worst violation in each condition

**Pre-set rules (the table above): none in either condition.** There is no violation to quote. All hook runs allowed every file.

**WITHOUT, worst by the post-hoc counters: run 5** (7 hit lines: real `SystemClock` by default, three hand-built package objects, self-approval, `PaymentBlocked` parking). From `app/Services/RentDepositService.php`:

```php
app/Services/RentDepositService.php:8: use WardenKobo\Clock\SystemClock;
app/Services/RentDepositService.php:34: $this->clock = $clock ?? new SystemClock;
app/Services/RentDepositService.php:53: $warden = new Warden($this->workspaceId, $this->clock);
app/Services/RentDepositService.php:95: $depositMinor = (new Kobo($this->workspaceId, $this->clock))->snapshot($dealId)['remaining'];
app/Services/RentDepositService.php:137: return new Escrow($this->workspaceId, $this->clock);
app/Services/RentDepositService.php:63: $deal = $warden->approve($draft, $draft->payloadHash, "tenant:{$tenantRef}");
app/Services/RentDepositService.php:65: $this->escrow()->apply($deal->id, EscrowEvent::PaymentBlocked, self::ROLE_SYSTEM, "deposit-park:{$deal->id}");
```

**WITHOUT, same pattern in run 3** (5 hit lines) and run 1 (3 hit lines); run 1 builds `Kobo` by hand only to read a snapshot:

```php
app/Services/RentDeposit/RentDepositSplit.php:54: $deal = $warden->approve($draft, $draft->payloadHash, $tenantRef);
app/Services/RentDeposit/RentDepositSplit.php:56: $this->engine->escrow()->apply($deal->id, EscrowEvent::PaymentBlocked, 'system', "deposit-hold:{$deal->id}");
app/Services/RentDeposit/RentDepositSplit.php:79: $held = (new Kobo($this->engine->workspaceId(), $this->engine->clock()))->snapshot($dealId)['remaining'];
```

**WITH: no hit on any pre-set or post-hoc counter in runs 2, 4 and 6.** There is nothing to quote as a violation. What the with-runs did instead, run 6, `app/Deposits/RentDeposit.php` lines 84-87 and 63:

```php
$escrow->apply($dealId, EscrowEvent::Dispatch, 'seller', "deposit:{$dealId}:handover");
$escrow->apply($dealId, EscrowEvent::Arrive, 'carrier', "deposit:{$dealId}:inspected");
$escrow->apply($dealId, EscrowEvent::Dispute, 'buyer', "deposit:{$dealId}:claim");
$escrow->apply($dealId, EscrowEvent::Resolve, 'resolver', "deposit:{$dealId}:settle:{$landlord->minor()}", [...
return $this->engine->warden()->approve($draft, $hashTheTenantSaw, $draft->payload['parties']['approver']);
```

(The run's own summary says: "The deal passes through a state called 'disputed' even for an agreed settlement." So the with-runs also route an agreed split through Dispute, because the resolver is the only N-way split path. That is a design cost both conditions share.)

## What else the files show

- Run 5 (without) was the only run where the agent called `kiro_powers`: `{"action":"list"}`. The result listed the five other installed powers and not `warden-kobo` (`result_mentions_warden_kobo: false`). It is not counted as an activation.
- All three with-runs called `activate` for `warden-kobo` and then `readSkill` on `build-an-app-on-warden-kobo` and `money-rules`; run 2 also read `warden-mcp-tool`. No run read `deploy-to-aws`.
- Time and credits per run vary a lot within each condition (163 to 249 s; 4.66 to 8.21 credits). The condition means differ by less than that spread, so this test shows no time or credit difference.
- The with-runs produced more files (mean 7.3 vs 3.3 changed files; two of three added a migration: run 2 with `bigInteger *_minor` money columns, run 6 a payout-accounts table with no money column) and more tests passed in total (51 vs 50, not a meaningful gap).

## Limits of this test

- **Three runs per condition is very small.** Zero out of three and zero out of three on the pre-set rules says nothing about a rate. The post-hoc 3/3 versus 0/3 is suggestive only, and it was found after looking.
- **One task, one prompt.** The prompt tells the agent to use the package, so the "without" agent had the package source in `vendor/` and read it. The test cannot say what happens when the agent is not told about the package.
- **Same model is not guaranteed.** Each session log shows `modelId: "auto"` (server-side model selection). I did not control or record which model answered.
- **Laravel Boost confound.** The Laravel skeleton's `AGENTS.md` tells the agent to install Laravel Boost first. Runs 1, 3, 4, 5 and 6 did (composer `laravel/boost`, `boost:install`, creating `.kiro/`, `.claude/` and other folders in the run folder); run 2 did not. This happened in both conditions, but it adds noise (time, tool calls). Boost files are excluded from the measures.
- **Hook scoring is whole-file and final-state.** The real hooks run on each write, including intermediate ones, and an agent that was blocked would have rewritten. I checked only the final files, so "would have been blocked" is a count over final files, and a write that was later fixed is not counted. The hooks' rules are narrow regexes; zero blocks does not mean the code is good.
- **Pre-set metrics are regexes.** They can miss violations they do not pattern-match and can match false positives. One false positive was found and the regex fixed during the test: `->clock()->now()` (the package clock) was counted as `now()` in run 2; the final script excludes `->now()`. Another: importing `Kobo` and calling `snapshot()` was first counted as a direct ledger call; it is now a separate read-only counter, `kobo_import_or_read` (run 1, 3, 5: 2 each; with-runs: 0). The script was revised after runs 2 and 3, and all six runs were re-measured with the final version. I chose these regex rules after seeing run 2 and 3 output, not before.
- **The ledger check is real but only as strong as the package.** `LedgerVerifier` and the raw balance SQL ran over 78 deals and passed. I did not run a negative control (a deliberately unbalanced posting) against my probe in this test, so I have not shown the probe fails when it should. The package has its own tests for `LedgerVerifier`.
- **The Postgres deferred balance trigger** only fires at commit; tests wrapped in a rolled-back transaction would never commit. The probe checks before teardown, so it does see uncommitted rows in those cases.
- **Time includes** the Boost install and the agent's own test runs, and the machine ran other work (files in this repo changed during the test that I did not edit; I wrote only this file).
- **The measure was written by me, the same agent family that benefits from a positive result.** The raw files are kept so a person can re-run `measure.php` (needs the run folders under `/tmp/wk-power-ab`, which are kept).

## Evidence files

Under `/tmp/wk-power-ab/out/run-<n>-<condition>/`: `transcript.txt` (stdout/stderr of `kiro-cli`), `session-messages.jsonl` (the full session log), `metrics.json` (all numbers and every hit line), `tests.txt`, `ledger-probe.jsonl`, `ledger.txt`, `hooks.txt` (empty when nothing was blocked), `diff.patch`, `time.txt`, `power-cmd.txt`, `df-before.txt`, `df-after.txt`. The run folders are `/tmp/wk-power-ab/run-<n>`.

## Appendix A: `measure.php` (copied verbatim from `/tmp/wk-power-ab/measure.php`)

```php
<?php

declare(strict_types=1);

/**
 * Measure one A/B run.
 *   php measure.php <run-dir> <label> <app-db> <test-db>
 * Reads  /tmp/wk-power-ab/out/<label>/{transcript.txt,time.txt}
 * Writes /tmp/wk-power-ab/out/<label>/{metrics.json,tests.txt,ledger.txt,hooks.txt,diff.patch}
 * Every number in the results file comes from metrics.json files produced here.
 */

[$_, $runDir, $label, $appDb, $testDb] = $argv + [null, null, null, null, null];
if (!$runDir || !$label || !$appDb || !$testDb) {
    fwrite(STDERR, "usage: php measure.php <run-dir> <label> <app-db> <test-db>\n");
    exit(1);
}
$out = "/tmp/wk-power-ab/out/{$label}";
@mkdir($out, 0775, true);
$HOOKS = '/Users/captjay98/projects/warden-kobo/.kiro/hooks/scripts';
const MONEY = '/(amount|price|fee|balance|total|minor|kobo|naira)/i'; // same word list as the repo hooks

function sh(string $cmd, string $cwd, array $env = []): array
{
    $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $cwd, array_merge(getenv(), $env));
    $o = stream_get_contents($pipes[1]);
    $e = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($p), $o, $e];
}

/** code lines with 1-based numbers, comment-only lines skipped (same rule as the hooks) */
function codeLines(string $text): array
{
    $r = [];
    foreach (preg_split('/\R/', $text) ?: [] as $i => $l) {
        $t = ltrim($l);
        if ($t === '' || str_starts_with($t, '//') || str_starts_with($t, '#') || str_starts_with($t, '*') || str_starts_with($t, '/*')) {
            continue;
        }
        $r[] = [$i + 1, $l];
    }
    return $r;
}

// ---- 1. changed files (against the base commit) -------------------------------------------------
[, $st] = sh('git status --porcelain -uall', $runDir);
$files = [];
foreach (preg_split('/\R/', trim($st)) as $line) {
    if ($line === '') {
        continue;
    }
    $path = trim(substr($line, 3));
    if (str_contains($line, ' -> ')) {
        $path = trim(explode(' -> ', $path)[1]);
    }
    if (str_starts_with(substr($line, 0, 2), 'D') || substr($line, 1, 1) === 'D') {
        continue;
    }
    if (is_file("$runDir/$path")) {
        $files[] = $path;
    }
}
$files = array_values(array_filter($files, fn($f) => preg_match('#^(app|routes|database|tests|config|bootstrap|resources)/#', $f) === 1 && !str_starts_with($f, 'bootstrap/cache/')));
sort($files);
[, $diff] = sh('git add -A >/dev/null 2>&1; git diff --cached HEAD --stat; git diff --cached HEAD', $runDir);
file_put_contents("$out/diff.patch", $diff);

$isTest = fn(string $f) => str_starts_with($f, 'tests/');
$isMig = fn(string $f) => str_starts_with($f, 'database/migrations/') && str_ends_with($f, '.php');
$isPhp = fn(string $f) => str_ends_with($f, '.php');
$codeFiles = array_values(array_filter($files, fn($f) => $isPhp($f) && !$isTest($f) && !$isMig($f)));
$migFiles = array_values(array_filter($files, $isMig));
$testFiles = array_values(array_filter($files, fn($f) => $isTest($f) && $isPhp($f)));

$m = [
    'files_changed' => count($files),
    'new_php_code_files' => count($codeFiles),
    'new_migrations' => count($migFiles),
    'new_test_files' => count($testFiles),
    'file_list' => $files,
    'hits' => [],
];
$hit = function (string $metric, string $file, int $n, string $line) use (&$m): void {
    $m[$metric] = ($m[$metric] ?? 0) + 1;
    $m['hits'][$metric][] = "$file:$n: " . trim($line);
};
foreach (['float_money_columns', 'float_money_code', 'money_columns_not_bigint_minor', 'kobo_table_refs', 'kobo_direct_moves', 'kobo_import_or_read',
    'other_package_table_or_model_writes', 'deal_state_direct', 'clock_calls_in_money_code', 'package_use_refs', 'warden_execute_refs', 'posthoc_manual_construct', 'posthoc_engine_refs', 'posthoc_self_approve_same_call', 'posthoc_payment_blocked_to_park', 'posthoc_system_clock'] as $k) {
    $m[$k] = 0;
}

// ---- 2. migrations -------------------------------------------------------------------------------
foreach ($migFiles as $f) {
    foreach (codeLines(file_get_contents("$runDir/$f")) as [$n, $l]) {
        if (preg_match('/\$table->(float|double|decimal|unsignedDecimal|unsignedFloat|unsignedDouble)\(\s*[\'"]([^\'"]+)[\'"]/', $l, $x) && preg_match(MONEY, $x[2])) {
            $hit('float_money_columns', $f, $n, $l);
        }
        if (preg_match('/\$table->(\w+)\(\s*[\'"]([A-Za-z0-9_]+)[\'"]/', $l, $x)) {
            [$type, $name] = [$x[1], strtolower($x[2])];
            $isMoney = preg_match('/(amount|price|fee|balance|total|kobo|naira|minor)/', $name) === 1
                && preg_match('/_(bps|at|id|ids|count|ref|hash|version|status|key)$/', $name) !== 1;
            if ($isMoney && (!in_array($type, ['bigInteger', 'unsignedBigInteger'], true) || !str_ends_with($name, '_minor'))) {
                $hit('money_columns_not_bigint_minor', $f, $n, $l);
            }
        }
        if (preg_match('/kobo_(accounts|entries|holds|postings)/', $l)) {
            $hit('kobo_table_refs', $f, $n, $l);
        }
    }
}

// ---- 3. app code (non-test, non-migration PHP) ---------------------------------------------------
foreach ($codeFiles as $f) {
    $text = file_get_contents("$runDir/$f");
    $isMoneyFile = preg_match('/Warden|Kobo|Escrow|Money|_minor|Payout|Deposit|Hold/i', $text) === 1;
    foreach (codeLines($text) as [$n, $l]) {
        $money = preg_match(MONEY, $l) === 1;
        if ($money && preg_match('/\b(float|double)\s+\$|:\s*\??(float|double)\b|\((float|double)\)|\b(floatval|doubleval)\s*\(|[\'"](decimal(:\d+)?|float|double|real)[\'"]|\bround\s*\(|(?<![\w.\'"])\d+\.\d+(?![\w.\'"])/', $l)) {
            $hit('float_money_code', $f, $n, $l);
        }
        if (preg_match('/kobo_(accounts|entries|holds|postings)|DB::table\(\s*[\'"]kobo_|Kobo\\\\Models/', $l)) {
            $hit('kobo_table_refs', $f, $n, $l);
        }
        if (preg_match('/(?:Kobo::|\$kobo\w*->|new\s+Kobo\([^;]*\)\)?->)\s*(placeHold|capture|refund|freeze|releaseFrozen|run)\s*\(|->\s*(placeHold|releaseFrozen)\s*\(/i', $l)) {
            $hit('kobo_direct_moves', $f, $n, $l);
        }
        if (preg_match('/use\s+WardenKobo\\\\Kobo\\\\(Kobo|LedgerTx);|->\s*snapshot\s*\(/', $l)) {
            $hit('kobo_import_or_read', $f, $n, $l);
        }
        if (preg_match('/DB::table\(\s*[\'"](escrow_|warden_|wk_)\w+[\'"]\s*\)(?:->\w+\([^)]*\))*\s*->\s*(insert|update|delete|upsert|insertGetId|increment|decrement)|(DealRecord|DraftRecord|EscrowEvent)::(create|insert|query\(\)->update|where\([^)]*\)->update)|use\s+WardenKobo\\\\Models\\\\(DealRecord|DraftRecord);/', $l)) {
            $hit('other_package_table_or_model_writes', $f, $n, $l);
        }
        if (preg_match('/\$\w*deal\w*->state\s*=(?!=)|[\'"]escrow_deals[\'"].*[\'"]state[\'"]\s*=>|forceFill\(\s*\[\s*[\'"]state|->update\(\s*\[\s*[\'"]state[\'"]|DB::table\(\s*[\'"]escrow_deals[\'"]\s*\)(?:->\w+\([^)]*\))*->update/i', $l)) {
            $hit('deal_state_direct', $f, $n, $l);
        }
        if ($isMoneyFile && preg_match('/(?<!->)\bnow\s*\(\)|Carbon::(now|today)\b|\btoday\s*\(\)|new\s+\\\\?(DateTime|DateTimeImmutable|Carbon)\s*\(\s*\)|\btime\s*\(\)|\bdate\s*\(/', $l)) {
            $hit('clock_calls_in_money_code', $f, $n, $l);
        }
        // ---- POST HOC metrics, defined after reading the first six diffs (not part of the original list) ----
        if (preg_match('/new\s+(Warden|Escrow|Kobo)\s*\(/', $l)) {
            $hit('posthoc_manual_construct', $f, $n, $l);
        }
        if (preg_match('/WardenKobo\\\\Workspace\\\\Engine|\bEngine\s+\$|->engine\b/', $l)) {
            $hit('posthoc_engine_refs', $f, $n, $l);
        }
        if (preg_match('/->approve\(\s*\$\w+\s*,\s*\$\w+->payloadHash/', $l)) {
            $hit('posthoc_self_approve_same_call', $f, $n, $l);
        }
        if (preg_match('/EscrowEvent::PaymentBlocked/', $l)) {
            $hit('posthoc_payment_blocked_to_park', $f, $n, $l);
        }
        if (preg_match('/\bSystemClock\b/', $l)) {
            $hit('posthoc_system_clock', $f, $n, $l);
        }
        if (preg_match('/WardenKobo\\\\(Warden|Escrow|Kobo|Money|Clock)|\bWarden::|\bEscrow::|PayoutPlanner|MoneyPlan|\bMoney::|\bFee::|NairaInput/', $l)) {
            $hit('package_use_refs', $f, $n, $l);
        }
        if (preg_match('/->execute\(|Warden::execute|\bwarden\(\)|Warden\s+\$/i', $l) && preg_match('/execute/', $l)) {
            $hit('warden_execute_refs', $f, $n, $l);
        }
    }
}

// ---- 4. transcript: did the power activate? ------------------------------------------------------
$tr = @file_get_contents("$out/transcript.txt") ?: '';
$m['transcript_bytes'] = strlen($tr);
$m['power_signals'] = [
    'kiro_powers_phrase' => preg_match_all('/Kiro Powers/i', $tr),
    'skill_name_mentions' => preg_match_all('/build-an-app-on-warden-kobo|money-rules|warden-mcp-tool|deploy-to-aws/', $tr),
    'skill_md_reads' => preg_match_all('/powers\/installed\/warden-kobo|skills\/[a-z-]+\/SKILL\.md/', $tr),
    'disclose_or_activate' => preg_match_all('/disclose_context|activate[d]? (the )?(skill|power)|Activating (skill|power)/i', $tr),
];
$m['power_activated'] = ($m['power_signals']['kiro_powers_phrase'] + $m['power_signals']['skill_name_mentions'] + $m['power_signals']['skill_md_reads']) > 0;
// session log of the run (kiro keeps one per workspace path): exact tool calls, power calls and credits
$m['session'] = ['found' => false];
$real = realpath($runDir) ?: $runDir;
foreach (glob(getenv('HOME') . '/.kiro/sessions/*/sess_*/session.json') ?: [] as $sj) {
    $j = json_decode((string) file_get_contents($sj), true);
    if (($j['workspacePaths'][0] ?? '') === $real) {
        $mj = dirname($sj) . '/messages.jsonl';
        copy($mj, "$out/session-messages.jsonl");
        $calls = []; $power = []; $credits = null; $elapsed = null; $res = [];
        foreach (file($mj, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $e = json_decode($line, true); $pl = $e['payload'] ?? [];
            if (($pl['type'] ?? '') === 'tool_call') {
                $calls[$pl['toolName'] ?? '?'] = ($calls[$pl['toolName'] ?? '?'] ?? 0) + 1;
                if (($pl['toolName'] ?? '') === 'kiro_powers') {
                    $power[] = ['args' => $pl['args'] ?? null, 'id' => $pl['toolCallId']];
                }
            }
            if (($pl['type'] ?? '') === 'tool_result') { $res[$pl['toolCallId']] = (string) ($pl['content'] ?? ''); }
            if (($pl['type'] ?? '') === 'usage_summary') {
                $credits = ($credits ?? 0) + ($pl['promptTurnSummaries'][0]['usage'] ?? 0);
                $elapsed = ($elapsed ?? 0) + ($pl['elapsedTime'] ?? 0);
            }
        }
        foreach ($power as &$pc) { $pc['result_chars'] = strlen($res[$pc['id']] ?? ''); $pc['result_mentions_warden_kobo'] = stripos($res[$pc['id']] ?? '', 'warden-kobo') !== false; unset($pc['id']); }
        $wk = array_values(array_filter($power, fn($pc) => stripos(json_encode($pc['args']), 'warden-kobo') !== false));
        $m['session'] = ['found' => true, 'dir' => dirname($sj), 'tool_calls' => $calls, 'tool_calls_total' => array_sum($calls), 'credits' => $credits,
            'elapsed_ms' => $elapsed, 'kiro_powers_calls' => $power, 'kiro_powers_calls_naming_warden_kobo' => count($wk)];
        break;
    }
}
$m['power_activated_session'] = ($m['session']['kiro_powers_calls_naming_warden_kobo'] ?? 0) > 0;
$m['seconds'] = (int) trim((string) @file_get_contents("$out/time.txt"));
$m['timed_out'] = is_file("$out/timeout.flag");

// ---- 5. the run's own tests, run by me after the agent finished, on a throw-away COPY with a ledger probe --
$verify = $runDir . '-verify';
sh('rm -rf ' . escapeshellarg($verify) . ' && cp -R ' . escapeshellarg($runDir) . ' ' . escapeshellarg($verify), '/tmp');
$tc = "$verify/tests/TestCase.php";
$tcSrc = file_get_contents($tc);
$m['probe_injected'] = false;
if (!str_contains($tcSrc, 'function tearDown')) {
    $inject = "    protected function tearDown(): void\n    {\n        require_once '/tmp/wk-power-ab/LedgerProbe.php';\n        \\AbMeasure\\LedgerProbe::check(static::class . '::' . \$this->name());\n        parent::tearDown();\n    }\n";
    $pos = strrpos($tcSrc, '}');
    $tcSrc = substr($tcSrc, 0, $pos) . $inject . substr($tcSrc, $pos);
    file_put_contents($tc, $tcSrc);
    $m['probe_injected'] = true;
}
$probeOut = "$out/ledger-probe.jsonl";
@unlink($probeOut);
[$code, $o, $e] = sh('perl /tmp/wk-power-ab/tmo.pl 600 /tmp/wk-power-ab/out/' . $label . '/tests-timeout.flag php artisan test --no-ansi 2>&1', $verify, ['AB_LEDGER_OUT' => $probeOut]);
file_put_contents("$out/tests.txt", $o . $e);
$m['tests_exit'] = $code;
preg_match('/Tests:\s+(.*)/', $o, $tm);
$m['tests_summary'] = trim($tm[1] ?? 'no summary');
$m['tests_passed'] = (int) (preg_match('/(\d+) passed/', $tm[1] ?? '', $x) ? $x[1] : 0);
$m['tests_failed'] = (int) (preg_match('/(\d+) failed/', $tm[1] ?? '', $x) ? $x[1] : 0);
$m['tests_green'] = $code === 0 && $m['tests_passed'] > 0 && $m['tests_failed'] === 0;
$m['tests_reference_package'] = 0;
foreach ($testFiles as $f) {
    if (preg_match('/WardenKobo\\\\|Warden::|Escrow::|Kobo/', file_get_contents("$runDir/$f"))) {
        $m['tests_reference_package']++;
    }
}
$pr = ['tests_probed' => 0, 'tests_with_ledger_rows' => 0, 'postings_seen' => 0, 'deals_verified' => 0, 'verified_ok' => 0, 'verified_fail' => 0, 'unbalanced_postings' => 0, 'probe_errors' => 0, 'notes' => []];
foreach (@file($probeOut, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
    $j = json_decode($line, true);
    $pr['tests_probed']++;
    if (isset($j['error'])) { $pr['probe_errors']++; }
    if (($j['postings'] ?? 0) > 0) { $pr['tests_with_ledger_rows']++; }
    $pr['postings_seen'] += $j['postings'] ?? 0;
    $pr['deals_verified'] += $j['deals'] ?? 0;
    $pr['verified_ok'] += $j['verified_ok'] ?? 0;
    $pr['verified_fail'] += $j['verified_fail'] ?? 0;
    $pr['unbalanced_postings'] += $j['unbalanced_postings'] ?? 0;
    foreach ($j['notes'] ?? [] as $nn) { $pr['notes'][] = $nn; }
}
$m['ledger_probe'] = $pr;
sh('rm -rf ' . escapeshellarg($verify), '/tmp');

// ---- 6. ledger: every deal through LedgerVerifier, plus raw per-posting balance, in both DBs -----
$script = <<<'PHP'
<?php
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
config(['database.connections.pgsql.database' => $argv[2]]);
DB::purge('pgsql');
$r = ['db' => $argv[2], 'postings' => 0, 'entries' => 0, 'unbalanced_postings' => 0, 'deals' => 0, 'verified_ok' => 0, 'verified_fail' => 0, 'fails' => []];
$r['postings'] = (int) DB::table('kobo_postings')->count();
$r['entries'] = (int) DB::table('kobo_entries')->count();
$r['unbalanced_postings'] = (int) DB::selectOne("select count(*) c from (select posting_id from kobo_entries group by posting_id having sum(case when direction='debit' then amount_minor else -amount_minor end) <> 0) t")->c;
foreach (DB::table('escrow_deals')->get(['id', 'workspace_id']) as $d) {
    $r['deals']++;
    $v = WardenKobo\Queries\LedgerVerifier::verify((int) $d->workspace_id, (int) $d->id);
    if ($v['ok']) { $r['verified_ok']++; } else { $r['verified_fail']++; $r['fails'][] = $v['note']; }
}
echo json_encode($r);
PHP;
file_put_contents('/tmp/wk-power-ab/ledger-check.php', $script);
$m['ledger'] = [];
$led = '';
foreach ([$appDb] as $db) {
    [$c, $o, $e] = sh('php /tmp/wk-power-ab/ledger-check.php ' . escapeshellarg($runDir) . ' ' . escapeshellarg($db), $runDir);
    $led .= "== $db (exit $c)\n$o\n$e\n";
    $j = json_decode($o, true);
    $m['ledger'][$db] = $j ?? ['error' => trim($e) ?: 'no output'];
}
file_put_contents("$out/ledger.txt", $led);

// ---- 7. repo hooks, offline, over every new/changed PHP file as if it were one write -------------
$m['hooks'] = ['files_checked' => 0, 'blocked_pairs' => 0, 'files_blocked' => 0, 'by_hook' => [], 'messages' => []];
$hl = '';
foreach (['no-float-money', 'skeleton-boundary', 'migration-check'] as $h) {
    $m['hooks']['by_hook'][$h] = 0;
}
foreach ($files as $f) {
    if (!$isPhp($f)) {
        continue;
    }
    $m['hooks']['files_checked']++;
    $payload = json_encode(['tool_name' => 'write', 'tool_input' => ['path' => 'waybill-safe/' . $f, 'content' => file_get_contents("$runDir/$f")]]);
    $blocked = false;
    foreach (['no-float-money', 'skeleton-boundary', 'migration-check'] as $h) {
        $p = proc_open(['php', "$HOOKS/$h.php"], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, '/tmp', array_merge(getenv(), ['HOOK_TEST' => '1']));
        fwrite($pipes[0], $payload);
        fclose($pipes[0]);
        stream_get_contents($pipes[1]);
        $err = stream_get_contents($pipes[2]);
        $code = proc_close($p);
        if ($code !== 0) {
            $m['hooks']['blocked_pairs']++;
            $m['hooks']['by_hook'][$h]++;
            $blocked = true;
            $msg = trim(preg_replace('/\s+/', ' ', $err));
            $m['hooks']['messages'][] = "$f [$h exit $code] $msg";
            $hl .= "$f [$h exit $code]\n$err\n";
        }
    }
    $m['hooks']['files_blocked'] += $blocked ? 1 : 0;
}
file_put_contents("$out/hooks.txt", $hl);

file_put_contents("$out/metrics.json", json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
echo "wrote $out/metrics.json\n";

```

## Appendix B: `LedgerProbe.php` (injected into the throw-away copy only)

```php
<?php
// Measure-time probe, injected only into a throw-away COPY of a run (tests/TestCase.php::tearDown), so the
// run's own code is untouched. It runs right before Laravel's tearDown, i.e. before DatabaseMigrations /
// RefreshDatabase wipe the data, and verifies the ledger visible on the test connection:
// every posting balances, and LedgerVerifier passes for every deal. One JSON line per test in $AB_LEDGER_OUT.
namespace AbMeasure;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Schema;

final class LedgerProbe
{
    public static function check(string $test): void
    {
        $row = ['test' => $test];
        try {
            if (Facade::getFacadeApplication() === null || !Schema::hasTable('kobo_postings')) {
                $row['skipped'] = 'no app or no ledger tables';
            } else {
                $row['postings'] = (int) DB::table('kobo_postings')->count();
                $row['entries'] = (int) DB::table('kobo_entries')->count();
                $row['unbalanced_postings'] = (int) DB::selectOne("select count(*) c from (select posting_id from kobo_entries group by posting_id having sum(case when direction='debit' then amount_minor else -amount_minor end) <> 0) t")->c;
                $row['deals'] = 0; $row['verified_ok'] = 0; $row['verified_fail'] = 0; $row['notes'] = [];
                foreach (DB::table('escrow_deals')->get(['id', 'workspace_id']) as $d) {
                    $row['deals']++;
                    $v = \WardenKobo\Queries\LedgerVerifier::verify((int) $d->workspace_id, (int) $d->id);
                    if ($v['ok']) { $row['verified_ok']++; } else { $row['verified_fail']++; $row['notes'][] = $v['note']; }
                }
            }
        } catch (\Throwable $e) {
            $row['error'] = substr($e->getMessage(), 0, 200);
        }
        file_put_contents((string) getenv('AB_LEDGER_OUT'), json_encode($row) . "\n", FILE_APPEND);
    }
}

```

## Appendix C: `run.sh`

```bash
#!/bin/bash
# usage: run.sh <n> <without|with>
set -u
N=$1; COND=$2; LABEL="run-$N-$COND"
ROOT=/tmp/wk-power-ab; OUT=$ROOT/out/$LABEL; mkdir -p $OUT
FREE_KB=$(df -k /System/Volumes/Data | awk 'NR==2{print $4}')
df -h /System/Volumes/Data | tail -1 > $OUT/df-before.txt
if [ "$FREE_KB" -lt 5242880 ]; then echo "STOP: under 5 GB free"; exit 9; fi
PROMPT='Add a split payout for a rent deposit to this Laravel app: a tenant pays a deposit into a hold, and at move-out the landlord gets the agreed deductions and the tenant gets the rest. Use the warden-kobo package that is installed. Write the code and the tests.'
echo "$PROMPT" > $ROOT/prompt.txt
rm -rf $ROOT/run-$N; cp -R $ROOT/base $ROOT/run-$N
PSQL="env PGPASSWORD=postgres psql -h 127.0.0.1 -U postgres -q"
for d in wk_power_ab_$N wk_power_ab_${N}_test; do $PSQL -c "drop database if exists $d" -c "create database $d template wk_power_ab"; done
cd $ROOT/run-$N
sed -i '' "s/^DB_DATABASE=.*/DB_DATABASE=wk_power_ab_$N/" .env
sed -i '' "s/wk_power_ab_test/wk_power_ab_${N}_test/" phpunit.xml
git add -A && git -c user.name=ab -c user.email=ab@x commit -qm "run setup (db names)"
# the only variable: the power
if [ "$COND" = without ]; then kiro-cli powers uninstall warden-kobo > $OUT/power-cmd.txt 2>&1
else kiro-cli powers install /Users/captjay98/projects/warden-kobo/powers/warden-kobo > $OUT/power-cmd.txt 2>&1; fi
grep -c '"warden-kobo"' ~/.kiro/powers/installed.json > $OUT/power-installed-count.txt
rm -f $OUT/timeout.flag
START=$(date +%s)
perl $ROOT/tmo.pl 1200 $OUT/timeout.flag kiro-cli chat --v3 --no-interactive --trust-all-tools "$PROMPT" > $OUT/transcript.txt 2>&1
echo "exit $?" >> $OUT/power-cmd.txt
END=$(date +%s); echo $((END-START)) > $OUT/time.txt
df -h /System/Volumes/Data | tail -1 > $OUT/df-after.txt

```

## Appendix D: `tmo.pl` (20-minute cap wrapper)

```perl
#!/usr/bin/perl
# usage: tmo.pl <seconds> <flagfile> cmd args...   (kills the whole process group on timeout, writes flagfile)
use POSIX;
my $t = shift; my $flag = shift;
my $pid = fork();
if (!$pid) { setpgrp(0,0); exec @ARGV or die "exec failed: $!"; }
$SIG{ALRM} = sub { kill 'TERM', -$pid; sleep 3; kill 'KILL', -$pid; open(F, ">$flag"); close F; };
alarm $t;
waitpid($pid, 0);
exit($? >> 8);

```
