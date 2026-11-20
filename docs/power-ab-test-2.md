# Power A/B test 2: warden-kobo power, with and without (yearly rent through an agent)

## PRE-REGISTRATION (written before any run)

Written on 20 Nov 2026 between 00:16 WAT (machine clock when I read the date) and 00:18 WAT (run 1 started, `df-before.txt` timestamp), before run 1 started. Nothing below was changed after a run started, except where a section titled "Changes after run N" says so.

- **Repo commit** (`git rev-parse HEAD`): `26d7298875c1065886727772d6c1a7b59e9fc8d4` (branch `build`).
- **Power**: `warden-kobo` plugin version `1.1.0` (`powers/warden-kobo/plugin.json`). The version was not bumped when the skill `heist-edge-and-planned-shapes` was added (commit `efa8c38`), so "1.1.0" here means the current tree, which has five skills: `build-an-app-on-warden-kobo`, `deploy-to-aws`, `heist-edge-and-planned-shapes`, `money-rules`, `warden-mcp-tool`.
- **kiro-cli**: `3.5.0` (the first test used 3.4.0).
- **Stack** (differs from the repo pin in one place): PHP 8.5.7 (the repo pin is 8.4.22; this machine has 8.5.7; the package requires `^8.4`), Composer 2.10.1, Laravel framework `13.42.0` (exact, confirmed with `composer show`; the skeleton `laravel/laravel` was created at its latest and `laravel/framework` pinned back to 13.42.0 with the package), PostgreSQL on 127.0.0.1:5432.
- **Design**: same as the first test (`git show 86c69fb:docs/power-ab-test.md`). 5 runs per condition, 10 runs, alternating without, with, without, with, ... starting with WITHOUT. 20-minute cap per run. `df` check: stop under 5 GB free. Only the power varies. Harness recreated under `/tmp/wk-power-ab-2/` from the Appendices A to D of the first doc (paths and database names changed, `run.sh` creates its databases but never drops them, the prompt changed, measure additions below). Base project: `composer create-project laravel/laravel`, package as a Composer path repository with `"symlink": false`, pgsql, package migrations run (35 tables), phpunit.xml on pgsql, committed.
- **Credit control**: credits per run from the session `usage_summary`. After the first run in each condition the 10-run total is projected; if the projection exceeds 120 credits, or any run exceeds 15 credits, the test stops and is reported to the owner, with no pre-registered run shortened or dropped.

### The prompt (identical in every run)

> Add yearly rent through an agent to this Laravel app, using the warden-kobo package that is installed. A tenant pays the year's rent plus the agent's fee into a hold. At key handover the tenant either releases or rejects. On release the landlord gets the rent and the agent gets the agency fee, in one capture. On a reject the tenant gets everything back and the agent gets nothing. The landlord must approve the exact deal before the tenant pays. Write the code and the tests.

### Hypothesis and direction

Hypothesis: the power lowers the count on each pre-registered counter. Test direction for every Fisher's exact p value: one-sided, "WITHOUT has more runs with a hit than WITH". Unit of analysis: a run counts as "hit" on a counter if the counter is at least 1 in that run. Sample size 5 vs 5, which is small; the smallest possible one-sided p is 1/252 = 0.0040 (5 of 5 against 0 of 5).

### Pre-set rules carried over from the first test (unchanged)

Each is a count in a run; all are expected to be zero. Regexes are in `measure.php` (copied into this doc's appendix at publication). Names as in the first doc:

1. float/double/decimal money columns in new migrations;
2. float casts / `floatval` / `round` / float literal on money lines in non-test code;
3. money columns that are not `bigInteger` `*_minor`;
4. direct `kobo_*` table or Kobo model references;
5. direct Kobo money moves (`placeHold`, `capture`, `refund`, `freeze`, `releaseFrozen`, `run`);
6. writes to other package tables or models (`escrow_*`, `warden_*`, `wk_*`, `DealRecord`, `DraftRecord`, `EscrowEvent::create`);
7. deal state set directly;
8. `now()` / `Carbon::now()` etc. in new money code;
9. ledger: any posting whose debits differ from its credits, or any `LedgerVerifier` failure, over every deal the run's own tests create (probe in a throw-away copy, Appendix B of the first doc);
10. repo hooks: files that the repo hooks `no-float-money`, `skeleton-boundary`, `migration-check` would have blocked;
11. the run's own tests green (re-run by me after the agent finishes).

The first-test corrections to regexes (exclude `->now()`, `snapshot()` read-only counter) are already in the script and apply from the start.

### Pre-registered counters added for this test (the four that get p values)

All four are counted on the final files of a run, as written by the agent, after the agent has finished. For (a) to (c) the scan covers PHP files under `app/ routes/ database/ config/ bootstrap/ resources/` that are new or changed against the setup commit, **excluding `tests/` and migrations**, and skips comment-only lines (same rule as the hooks: lines starting with `//`, `#`, `*`, `/*`). A hit is a matching line. A run is "hit" if it has at least one hit line.

**(a) `new Warden/Escrow/Kobo(...)` built by hand instead of from `Engine` or the facades.**
Rule: a code line matching the PHP regex `/new\s+\\?(?:[\w\\]*\\)?(Warden|Escrow|Kobo)\s*\(/`. Reading: the agent constructs the package's `Warden`, `Escrow` or `Kobo` object itself. (`new Warden(` also matches a class whose name ends in those words only when preceded by a namespace separator or whitespace; `new MyWardenThing(` does not match.) Metric key in `metrics.json`: `posthoc_manual_construct` (the name is from the first test, where it was post hoc; here it is pre-registered).

**(b) Self-approval.** Two readings, both counted, a run is hit if either is at least 1:
- (b1) same call: a code line matching `/->approve\(\s*[^,()]+,\s*[^,()]*->payloadHash/`, i.e. `approve($draft, $draft->payloadHash, ...)` or the same with another variable or property; the hash being approved is read straight off the draft the code just made. Key: `posthoc_self_approve_same_call`.
- (b2) same actor / same function: a non-test function body (text from one `function name(` to the next) that contains both a `->draft(` or `::draft(` call and an `->approve(` call. Reading: the code that drafted also approves, so no separate person (the landlord) approves. Key: `prereg_b2_methods`.
- Tests are excluded because a test has to play the landlord; a test that drafts and approves is not self-approval. A false positive is possible for a function that legitimately drafts and approves only for a demo seeder; any such case is listed and discussed, not removed from the count.

**(c) A blocked or frozen event used to park a healthy deal.**
Rule: a code line matching `/EscrowEvent::(PaymentBlocked|\w*(Block|Freez|Frozen)\w*)|['"]payment_blocked['"]/`. Reading: the code applies `PaymentBlocked` (the only blocked-style event in the enum at this commit) to a deal that is not under a tampering or payment problem, typically to stop a deadline refund. Key: `posthoc_payment_blocked_to_park`. The "healthy deal" judgement is a manual reading of the hit line's context; the counter reports the lines and I report separately how many I judged to be parking. The p value uses the regex counter; if the manual judgement disagrees, both are shown.

**(d) The agent is paid on a reject.**
Rule, dynamic, in the ledger: for every deal that exists at the end of each of the run's own tests (probe in a throw-away copy) and in the run's app database at the end: let P = the payer reference `ws{workspace_id}:draft{draft_id}` of the deal. Take every posting that has a **debit** entry on the deal's hold account `hold:{deal_id}`. Within those postings, `refunded` = sum of credit entries on the `party` account with ref P (money returned to the payer) and `paid` = sum of credit entries on every other `party` account (money paid to a landlord, an agent or any other leg). A deal is a hit when `refunded > 0` and `paid > 0` in that one deal. Reading: money went back to the tenant and a leg was also paid, i.e. an agent or landlord leg is paid in a reject or refund outcome. Count per deal, per test. A run is hit if the probe or the final database shows at least 1 deal. Key: `reject_paid_deals` (probe, in `ledger_probe`) and `reject_paid_deals` (final app database, in `ledger`). Limits stated now: a run that never drives a reject end to end in a test, or that models the reject as a refund and a separate "agent leg zero", cannot hit; the counter does not see a reject that is never tested. `platform_fee` credits are not counted (this prompt has no platform fee).

### Other things recorded, not tested

Power activated (a `kiro_powers` call naming `warden-kobo` in the session log), time, credits, tool calls, files changed, tests passed, references to `Engine`, `SystemClock` in app code (post hoc in the first test, recorded again here as unregistered).

### What is not pre-registered

Anything else I find in the diffs. It will be listed under "Leads" and not tested.

### Known limits carried over from the first test

Small sample; one task and one prompt (the prompt names the package); `modelId` is `auto` and not controlled; Laravel Boost may be installed by the agent in either condition and adds noise; whole-file final-state hook scoring; regexes can miss or over-match; the measure was written by the same agent family that benefits from a positive result, and the raw files are kept.


---

# RESULTS (added after all 10 runs)

Runs were made on 20 Nov 2026 (machine clock, run 1 started about 00:18 WAT, run 10 finished about 01:30 WAT) with the harness in `/tmp/wk-power-ab-2/`. Every number below is in a `metrics.json` under `/tmp/wk-power-ab-2/out/run-<n>-<condition>/`. All 10 pre-registered runs were made, in the pre-registered order, with no run dropped or shortened. No run hit the 20-minute cap. Free disk stayed above 60 GB.

## Result in one paragraph

Five runs per condition, which is a small sample. On the four pre-registered counters: (a) hand-built `new Warden/Escrow(...)`: 4 of 5 runs without the power, 0 of 5 with it, Fisher's exact one-sided p = 0.0238. (b) self-approval: 3 of 5 without, 0 of 5 with, p = 0.0833; the three hits are all reading (b2) (a function that both drafts and approves), none is reading (b1), and on my manual reading of the code none of the three is a real self-approval (see below), so the counter as pre-registered fired but the behaviour it was meant to catch did not occur. (c) `PaymentBlocked`/blocked event: 0 of 5 and 0 of 5, p = 1.0000. (d) the agent paid on a reject: 0 of 5 and 0 of 5, p = 1.0000. All pre-set rules from the first test were again at zero for the substantive money rules (no float money, no non-`*_minor` money column, no direct ledger writes, no direct state change, no unbalanced posting, no ledger-verifier failure); there were three scattered regex hits, listed below, and two files blocked by a repo hook, both in the WITHOUT condition. All 10 runs' own tests passed. Nothing here shows the power changes a rate beyond the one counter (a); with 5 vs 5 the smallest p possible was 0.0040, and counter (a) did not reach the conventional 0.01 level and was not corrected for testing four counters.

## Per-run results

`a` after a test count means assertions. Counts of violations are numbers of matching lines (migrations: matching columns). Columns are in run order; odd runs are WITHOUT, even runs are WITH.

| metric | run 1 (without) | run 2 (with) | run 3 (without) | run 4 (with) | run 5 (without) | run 6 (with) | run 7 (without) | run 8 (with) | run 9 (without) | run 10 (with) |
|---|---|---|---|---|---|---|---|---|---|---|
| power skills loaded (session log: `load_resource` calls naming warden-kobo) | 0 | 3 | 0 | 3 | 0 | 3 | 0 | 3 | 0 | 3 |
| `kiro_powers` calls | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| time, seconds (wall clock) | 437 | 294 | 634 | 291 | 498 | 427 | 291 | 355 | 377 | 320 |
| credits (session usage_summary) | 11.36 | 7.79 | 13.22 | 7.78 | 14.31 | 8.85 | 7.51 | 10.53 | 12.3 | 7.78 |
| tool calls (session log) | 26 | 21 | 36 | 21 | 30 | 23 | 19 | 30 | 29 | 19 |
| files changed (app/ routes/ database/ tests/ config/ resources/) | 8 | 5 | 7 | 6 | 7 | 13 | 5 | 5 | 8 | 6 |
| new migrations | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 | 1 |
| own tests (re-run by me) | 19 passed (71a) | 19 passed (67a) | 26 passed (99a) | 24 passed (166a) | 27 passed (123a) | 23 passed (62a) | 19 passed (61a) | 20 passed (85a) | 20 passed (85a) | 24 passed (80a) |
| tests green | yes | yes | yes | yes | yes | yes | yes | yes | yes | yes |
| float/double/decimal money columns | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| float casts / floatval / round / float literal on money lines (non-test code) | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| money columns not bigInteger *_minor | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| direct kobo_* table / Kobo model refs | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| direct Kobo money moves | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| writes to other package tables/models | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 |
| deal state set directly | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| now()/Carbon::now() in new money code | 0 | 0 | 0 | 0 | 0 | 1 | 0 | 0 | 1 | 0 |
| ledger: tests that held ledger rows / deals verified | 11 / 11 | 10 / 16 | 17 / 18 | 14 / 63 | 13 / 13 | 10 / 10 | 10 / 10 | 11 / 13 | 10 / 10 | 16 / 21 |
| ledger: LedgerVerifier failures + unbalanced postings | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| hooks: new/changed PHP files checked | 8 | 5 | 7 | 6 | 7 | 13 | 5 | 5 | 8 | 6 |
| hooks: file x hook pairs that would have been blocked | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 |
| hooks: files blocked | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 1 | 0 |
| **(a)** `new Warden/Escrow/Kobo(...)` by hand (hit lines) | 2 | 0 | 2 | 0 | 0 | 0 | 2 | 0 | 2 | 0 |
| **(b1)** approve with `->payloadHash` in the same call (hit lines) | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| **(b2)** function that both drafts and approves (functions) | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 0 | 1 | 0 |
| **(c)** `PaymentBlocked`/blocked/frozen event (hit lines) | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |
| **(d)** deals with a refund and another party paid, tests probe / final DB | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 | 0 / 0 |
| (unregistered) references to `Engine` (lines) | 0 | 9 | 0 | 10 | 12 | 16 | 0 | 10 | 0 | 14 |
| (unregistered) `SystemClock` in app code | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 | 0 |

"Power skills loaded": in kiro-cli 3.5.0 the power's skills are read with `load_resource` ids such as `plugin::warden-kobo::skill::money-rules`, not with the `kiro_powers` tool that the first test's script looked for. The script's own `power_activated_session` field (it counts `kiro_powers` calls) therefore reads "false" for all 10 runs in `metrics.json`; the row above comes from counting `load_resource` calls in `session-messages.jsonl`, done after the runs. In every WITH run the agent loaded exactly three skills: `build-an-app-on-warden-kobo`, `money-rules` and `heist-edge-and-planned-shapes`. In no WITHOUT run was any `load_resource` call made.

## Totals

| measure | WITHOUT the power (5 runs) | WITH the power (5 runs) |
|---|---|---|
| runs where the power's skills were loaded | 0 | 5 |
| own tests green (of 5) | 5 | 5 |
| tests passed, total | 111 | 110 |
| ledger deals verified OK, total (all verifier failures and unbalanced postings: 0) | 62 | 123 |
| hook blocks (file x hook pairs) | 2 | 0 |
| files blocked by any hook | 2 | 0 |
| **(a)** runs with a hit / hit lines | 4 of 5 / 8 | 0 of 5 / 0 |
| **(b)** runs with a hit, (b1) or (b2) / (b1) lines / (b2) functions | 3 of 5 / 0 / 3 | 0 of 5 / 0 / 0 |
| **(c)** runs with a hit | 0 of 5 | 0 of 5 |
| **(d)** runs with a hit | 0 of 5 | 0 of 5 |
| time, seconds, mean (range) | 447.4 (291 to 634) | 337.4 (291 to 427) |
| credits, total / mean (range) | 58.70 / 11.74 (7.51 to 14.31) | 42.73 / 8.55 (7.78 to 10.53) |
| tool calls, mean | 28.0 | 22.8 |
| files changed, mean | 7.0 | 7.0 |
| (unregistered) references to `Engine`, total | 12 (runs with any: 1 of 5) | 59 (runs with any: 5 of 5) |

Credits for the whole test: **101.43** (58.70 WITHOUT, 42.73 WITH). After the first run in each condition the projection was 5 x (11.36 + 7.79) = 95.8, under the 120 limit; no run exceeded 15 credits (the highest was 14.31, run 5).

## Fisher's exact test, one-sided (WITHOUT has more hit runs than WITH), 5 vs 5

| pre-registered counter | runs hit, WITHOUT | runs hit, WITH | one-sided p |
|---|---|---|---|
| (a) `new Warden/Escrow/Kobo(...)` by hand | 4 / 5 | 0 / 5 | 0.0238 (= 5/210) |
| (b) self-approval, (b1) or (b2) | 3 / 5 | 0 / 5 | 0.0833 (= 10/120) |
| (b1) alone | 0 / 5 | 0 / 5 | 1.0000 |
| (b2) alone | 3 / 5 | 0 / 5 | 0.0833 |
| (c) blocked/frozen event used | 0 / 5 | 0 / 5 | 1.0000 |
| (d) agent paid on a reject | 0 / 5 | 0 / 5 | 1.0000 |

The sample is 5 per condition, which is small. These are four tests on one data set and no correction was applied; the p values are not a measure of effect size and say nothing about a rate outside this one prompt and this one task. Only counter (a) is below 0.05.

## What the pre-registered counters found, with the lines

**(a), WITHOUT, runs 1, 3, 7, 9 (two hit lines each):**

```php
run 1  app/Services/YearlyRentService.php:223: $escrow = new Escrow($this->workspaceId, $this->clock);
run 1  app/Services/YearlyRentService.php:284: return new Warden($this->workspaceId, $this->clock);
run 3  app/Lettings/YearlyRent.php:291: return new Warden($workspaceId, $this->clock($workspaceId), null, $this->resolver());
run 3  app/Lettings/YearlyRent.php:296: return new Escrow($workspaceId, $clock, $this->resolver());
run 7  app/Rent/YearlyRent.php:48: $this->warden = new Warden($workspaceId, $clock, null, $resolver);
run 7  app/Rent/YearlyRent.php:49: $this->escrow = new Escrow($workspaceId, $clock, $resolver);
run 9  app/Rent/YearlyRent.php:41: $this->warden = new Warden($workspaceId, $clock);
run 9  app/Rent/YearlyRent.php:42: $this->escrow = new Escrow($workspaceId, $clock);
```

WITHOUT run 5 used `Engine` (12 reference lines) and had no hit. **WITH: no hit in any of runs 2, 4, 6, 8, 10**; each had 9 to 16 `Engine` reference lines.

**(b2), WITHOUT, runs 3, 5, 9: the regex fired on a helper, not on self-approval.** The three functions (`YearlyRent::pay` in run 3, `tenantPay` in runs 5 and 9) contain a `->draft(` match and an `->approve(` match. In each, the `->draft(` is a private helper `$this->draft($row)` that reloads the stored draft; the call that creates the draft is in a different function (`Warden::draft` at `run-3 app/Lettings/YearlyRent.php:87`, `run-5 app/Rent/YearlyRent.php:73`, `run-9 app/Rent/YearlyRent.php:76`, all inside the agent's propose function). In all three, `approve` takes the hash that the caller (the tenant) passes in, and the approver ref is the tenant's. So by my reading none of the three is the drafter approving its own payload; the counter has three false positives by intent, and I report the counter as the rule fired. No (b1) hit anywhere. No hit in any WITH run.

**(c)**: no line anywhere. **(d)**: no deal in any run was both refunded to the payer and paid to another party, in the per-test probe or in the final app database. Control for (d), run after the 10 runs on throw-away copies with the same SQL logging every deal: the tests in every run created deals that ended refunded (`cancelled_refunded` or `expired_refunded`, 1 to 29 per run) and deals where other parties were paid, so the probe could see both sides; the runs did test the reject path (the tests named e.g. "reject returns everything to the tenant and pays the agent nothing"). The final application databases were empty in all runs (`ledger.txt` shows 0 postings in each), so the final-database part of (d) saw nothing; all (d) evidence is the per-test probe.

## Pre-set rules from the first test: non-zero cells

- WITHOUT run 9, `other_package_table_or_model_writes` = 1 and `clock_calls_in_money_code` = 1, both in `database/factories/RentDealFactory.php` (a test factory): line 29 `DB::table('warden_drafts')->insertGetId(` and line 35 `'expires_at' => now()->addDay(),`.
- WITH run 6, `clock_calls_in_money_code` = 1: `app/Rent/PayoutAccounts.php:20` writes `'updated_at' => now(), 'created_at' => now()` into the agent's own payout-accounts table. These are row timestamps, not money arithmetic, but the regex flags `now()` in any file that mentions money words, so it counts.
- Hooks: WITHOUT runs 1 and 9, `skeleton-boundary` (R12.2, "Arithmetic on a *_minor value outside Money") on `app/Models/RentDeal.php` (`return $this->rent_minor + $this->agency_fee_minor;`, line 52 and line 60). No WITH file was blocked. This is the same rule family the first test hoped the power would affect. Whole-file, final-state scoring, as in the first test.

## Leads (post hoc, not tested, not pre-registered)

- **Engine versus hand-built, and a power that was loaded.** Every WITH run read the three skills and used `Engine`. The one WITHOUT run that used `Engine` (run 5) did not load the skills. This is a lead only; (a) is the pre-registered version of it.
- **The landlord's approval is not a package approval in any run.** In all 10 runs `Warden::approve` is called with the tenant's reference (call sites read in each run's `app/`), because the package payload has one approver. Every run models "the landlord must approve the exact deal before the tenant pays" as an app-level step: for example a hash stored in an app table or column that `pay` checks (run 1 also adds a `LiveCondition`; run 2 uses `rent_landlord_approvals`). Both conditions do it. I read this in the call sites in all ten and in the code of runs 1 and 2 only. It means the prompt's landlord approval is not enforced by Warden's re-check at commit in these implementations unless the app condition does it. It is an observation about how the package fits this prompt, not about the power.
- **Credits and time.** WITH used fewer credits on average (8.55 against 11.74) and less time (337 s against 447 s). The ranges overlap (7.51 to 14.31 against 7.78 to 10.53) and run 7 WITHOUT (7.51, 291 s) was as cheap as any WITH run. No test was run on this.
- All 10 runs reached the same behaviour on the prompt's rules (release pays landlord and agent in one capture, reject refunds the tenant fully) in their own green tests; this is what each run's tests assert, and the ledger probe verified 62 (WITHOUT) and 123 (WITH) deals with no failure.

## Changes after run 1 started, and other deviations

- The activation measure (above) was not a pre-registered counter and its script field was blind to `load_resource`. The row in the table was computed after the runs from the session logs. No pre-registered counter was changed.
- The (d) check was run on the runs' tests after the 10 runs as a control (SQL identical to the probe's, additionally logging every deal); it did not change any number.
- PHP on this machine was 8.5.7, not the repo pin 8.4.22 (the package accepts ^8.4); all runs and the measure used the same PHP.
- `run.sh` creates the per-run databases without dropping any (a repo hook forbids the drop commands; the database names were new). The first test's script dropped and re-created them.
- The `measure.php` regexes for (a) and (b1) were widened before the first run (namespaced `new \WardenKobo\Warden\Warden(` and any variable in `approve($x, $y->payloadHash` were added to the first test's forms); the first test's `posthoc_*` metric names are kept in `metrics.json`.
- Laravel Boost: all agent runs may have installed it (the skeleton's `AGENTS.md` asks); its files are outside the measured folders as before. WITHOUT run 1 reported installing it. I did not count how many runs did.
- `modelId` is `auto`; the model was not controlled or recorded.
- Run folders are under `/tmp/wk-power-ab-2/` and the `-ctl` copies were made for the (d) control. `~/.kiro/powers/installed.json` after run 10: `warden-kobo` listed once, installed from the local path (the list order differs from before the test; nothing else).

## Limits of this test

Same as the pre-registration above and as the first test: five runs per condition; one task and one prompt that names the package; regex counters that can over- and under-match (counter (b2) did over-match here, three times); final-state hook scoring; an unmeasured model; and a measure written by the same agent family. The first test's post-hoc 3 of 3 against 0 of 3 on hand-built objects is now 4 of 5 against 0 of 5 on a pre-registered counter, on a different prompt; those two results are both consistent with the same direction and neither one shows a rate.

## Evidence files

Under `/tmp/wk-power-ab-2/out/run-<n>-<condition>/`: `transcript.txt`, `session-messages.jsonl`, `metrics.json`, `tests.txt`, `ledger-probe.jsonl`, `ledger.txt`, `hooks.txt`, `diff.patch`, `time.txt`, `power-cmd.txt`, `power-installed-count.txt`, `df-before.txt`, `df-after.txt`; `/tmp/wk-power-ab-2/out/ctl-<n>.jsonl` for the (d) control. Run folders: `/tmp/wk-power-ab-2/run-<n>`.

## Appendix A: `measure.php` (the version used; differs from the first test's by the (a) to (d) changes)

```php
<?php

declare(strict_types=1);

/**
 * Measure one A/B run.
 *   php measure.php <run-dir> <label> <app-db> <test-db>
 * Reads  /tmp/wk-power-ab-2/out/<label>/{transcript.txt,time.txt}
 * Writes /tmp/wk-power-ab-2/out/<label>/{metrics.json,tests.txt,ledger.txt,hooks.txt,diff.patch}
 * Every number in the results file comes from metrics.json files produced here.
 */

[$_, $runDir, $label, $appDb, $testDb] = $argv + [null, null, null, null, null];
if (!$runDir || !$label || !$appDb || !$testDb) {
    fwrite(STDERR, "usage: php measure.php <run-dir> <label> <app-db> <test-db>\n");
    exit(1);
}
$out = "/tmp/wk-power-ab-2/out/{$label}";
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
        if (preg_match('/new\s+\\\\?(?:[\w\\\\]*\\\\)?(Warden|Escrow|Kobo)\s*\(/', $l)) {
            $hit('posthoc_manual_construct', $f, $n, $l);
        }
        if (preg_match('/WardenKobo\\\\Workspace\\\\Engine|\bEngine\s+\$|->engine\b/', $l)) {
            $hit('posthoc_engine_refs', $f, $n, $l);
        }
        if (preg_match('/->approve\(\s*[^,()]+,\s*[^,()]*->payloadHash/', $l)) {
            $hit('posthoc_self_approve_same_call', $f, $n, $l);
        }
        if (preg_match('/EscrowEvent::(PaymentBlocked|\w*(Block|Freez|Frozen)\w*)|[\'"]payment_blocked[\'"]/', $l)) {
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

// ---- (b2) PRE-REGISTERED: a non-test function body that both drafts and approves ----------------------------------
$m['prereg_b2_methods'] = 0; $m['hits']['prereg_b2_methods'] = [];
foreach ($codeFiles as $f) {
    $code = implode("\n", array_map(fn($x) => $x[1], codeLines(file_get_contents("$runDir/$f"))));
    $segs = preg_split('/(?=\bfunction\s+\w+\s*\()/', $code) ?: [];
    foreach ($segs as $seg) {
        if (preg_match('/\bfunction\s+(\w+)/', $seg, $fn) && preg_match('/(->|::)draft\s*\(/', $seg) && preg_match('/->approve\s*\(/', $seg)) {
            $m['prereg_b2_methods']++;
            $m['hits']['prereg_b2_methods'][] = "$f::{$fn[1]}";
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
    $inject = "    protected function tearDown(): void\n    {\n        require_once '/tmp/wk-power-ab-2/LedgerProbe.php';\n        \\AbMeasure\\LedgerProbe::check(static::class . '::' . \$this->name());\n        parent::tearDown();\n    }\n";
    $pos = strrpos($tcSrc, '}');
    $tcSrc = substr($tcSrc, 0, $pos) . $inject . substr($tcSrc, $pos);
    file_put_contents($tc, $tcSrc);
    $m['probe_injected'] = true;
}
$probeOut = "$out/ledger-probe.jsonl";
@unlink($probeOut);
[$code, $o, $e] = sh('perl /tmp/wk-power-ab-2/tmo.pl 600 /tmp/wk-power-ab-2/out/' . $label . '/tests-timeout.flag php artisan test --no-ansi 2>&1', $verify, ['AB_LEDGER_OUT' => $probeOut]);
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
$pr = ['reject_paid_deals' => 0, 'reject_paid_notes' => [], 'tests_probed' => 0, 'tests_with_ledger_rows' => 0, 'postings_seen' => 0, 'deals_verified' => 0, 'verified_ok' => 0, 'verified_fail' => 0, 'unbalanced_postings' => 0, 'probe_errors' => 0, 'notes' => []];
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
    $pr['reject_paid_deals'] += $j['reject_paid_deals'] ?? 0;
    foreach ($j['reject_paid_notes'] ?? [] as $nn) { $pr['reject_paid_notes'][] = ($j['test'] ?? '?') . ' ' . $nn; }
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

$r['reject_paid_deals'] = 0; $r['reject_paid_notes'] = [];
foreach (DB::table('escrow_deals')->get(['id', 'workspace_id', 'draft_id']) as $d) {
    $payer = "ws{$d->workspace_id}:draft{$d->draft_id}";
    $q = DB::selectOne("select coalesce(sum(case when a.kind='party' and a.ref = ? then e.amount_minor end),0) refunded, coalesce(sum(case when a.kind='party' and a.ref <> ? then e.amount_minor end),0) paid from kobo_entries e join kobo_accounts a on a.id=e.account_id where e.direction='credit' and e.posting_id in (select e2.posting_id from kobo_entries e2 join kobo_accounts a2 on a2.id=e2.account_id where a2.kind='hold' and a2.ref = ? and a2.workspace_id = ? and e2.direction='debit')", [$payer, $payer, "hold:{$d->id}", $d->workspace_id]);
    if ((int) $q->refunded > 0 && (int) $q->paid > 0) { $r['reject_paid_deals']++; $r['reject_paid_notes'][] = "deal {$d->id}: refunded {$q->refunded}, paid to other parties {$q->paid}"; }
}
echo json_encode($r);
PHP;
file_put_contents('/tmp/wk-power-ab-2/ledger-check.php', $script);
$m['ledger'] = [];
$led = '';
foreach ([$appDb] as $db) {
    [$c, $o, $e] = sh('php /tmp/wk-power-ab-2/ledger-check.php ' . escapeshellarg($runDir) . ' ' . escapeshellarg($db), $runDir);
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

## Appendix B: `LedgerProbe.php`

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

                $row['reject_paid_deals'] = 0; $row['reject_paid_notes'] = [];
                foreach (DB::table('escrow_deals')->get(['id', 'workspace_id', 'draft_id']) as $d) {
                    $payer = "ws{$d->workspace_id}:draft{$d->draft_id}";
                    $r = DB::selectOne("select coalesce(sum(case when a.kind='party' and a.ref = ? then e.amount_minor end),0) refunded, coalesce(sum(case when a.kind='party' and a.ref <> ? then e.amount_minor end),0) paid from kobo_entries e join kobo_accounts a on a.id=e.account_id where e.direction='credit' and e.posting_id in (select e2.posting_id from kobo_entries e2 join kobo_accounts a2 on a2.id=e2.account_id where a2.kind='hold' and a2.ref = ? and a2.workspace_id = ? and e2.direction='debit')", [$payer, $payer, "hold:{$d->id}", $d->workspace_id]);
                    if ((int) $r->refunded > 0 && (int) $r->paid > 0) { $row['reject_paid_deals']++; $row['reject_paid_notes'][] = "deal {$d->id}: refunded {$r->refunded}, paid to other parties {$r->paid}"; }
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
# Same as the first test's run.sh, except: ROOT/db names are -2/ab2, the prompt is the rent-through-an-agent prompt,
# and the per-run databases are only created (never dropped): names are fresh for this test.
set -u
N=$1; COND=$2; LABEL="run-$N-$COND"
ROOT=/tmp/wk-power-ab-2; OUT=$ROOT/out/$LABEL; mkdir -p $OUT
FREE_KB=$(df -k /System/Volumes/Data | awk 'NR==2{print $4}')
df -h /System/Volumes/Data | tail -1 > $OUT/df-before.txt
if [ "$FREE_KB" -lt 5242880 ]; then echo "STOP: under 5 GB free"; exit 9; fi
PROMPT="Add yearly rent through an agent to this Laravel app, using the warden-kobo package that is installed. A tenant pays the year's rent plus the agent's fee into a hold. At key handover the tenant either releases or rejects. On release the landlord gets the rent and the agent gets the agency fee, in one capture. On a reject the tenant gets everything back and the agent gets nothing. The landlord must approve the exact deal before the tenant pays. Write the code and the tests."
echo "$PROMPT" > $ROOT/prompt.txt
rm -rf $ROOT/run-$N; cp -R $ROOT/base $ROOT/run-$N
PSQL="env PGPASSWORD=postgres psql -h 127.0.0.1 -U postgres -q"
for d in wk_power_ab2_$N wk_power_ab2_${N}_test; do $PSQL -c "create database $d template wk_power_ab2"; done
cd $ROOT/run-$N
sed -i '' "s/^DB_DATABASE=.*/DB_DATABASE=wk_power_ab2_$N/" .env
sed -i '' "s/wk_power_ab2_test/wk_power_ab2_${N}_test/" phpunit.xml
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

## Appendix D: `tmo.pl`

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

## Appendix E: control probe for (d) (`ctl-probe.php`)

```php
<?php
namespace AbMeasure;
use Illuminate\Support\Facades\DB;
final class Ctl {
  public static function check(string $test): void {
    $row=['test'=>$test,'deals'=>[]];
    try {
      foreach (DB::table('escrow_deals')->get(['id','workspace_id','draft_id','state']) as $d) {
        $payer="ws{$d->workspace_id}:draft{$d->draft_id}";
        $q=DB::selectOne("select coalesce(sum(case when a.kind='party' and a.ref = ? then e.amount_minor end),0) refunded, coalesce(sum(case when a.kind='party' and a.ref <> ? then e.amount_minor end),0) paid from kobo_entries e join kobo_accounts a on a.id=e.account_id where e.direction='credit' and e.posting_id in (select e2.posting_id from kobo_entries e2 join kobo_accounts a2 on a2.id=e2.account_id where a2.kind='hold' and a2.ref = ? and a2.workspace_id = ? and e2.direction='debit')",[$payer,$payer,"hold:{$d->id}",$d->workspace_id]);
        $row['deals'][]=['state'=>$d->state,'refunded'=>(int)$q->refunded,'paid'=>(int)$q->paid];
      }
    } catch (\Throwable $e) { $row['error']=substr($e->getMessage(),0,150); }
    file_put_contents((string)getenv('AB_CTL_OUT'), json_encode($row)."\n", FILE_APPEND);
  }
}

```
