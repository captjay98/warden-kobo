# Devlog

Kiroween 2026, Skeleton Crew. Newest entries go at the bottom. Entries marked **[reconstructed]** were written afterwards from
`git log` and `kiro-usage-log.md`, not at the time. Entries marked **[live]** were written as the work happened.
Submission deadline: Friday 4 December 2026, 2:00 PM PT. Judging ends 29 January 2027.

## 14 Nov 2026

**[reconstructed] Spec first.** 23:27, first commit: the spec-builder input and the pitch. The idea is a Laravel skeleton for money
that moves only when the exact approved thing happens, shown by two apps: WaybillSafe (a motor-park delivery escrow) and
InputRun (an AI agent buys farm inputs, the farmer approves the exact order).

## 15 Nov 2026

**[reconstructed] 14:00 The spec lands.** Requirements, design, a 146-task plan, the final HTML mocks and four draft guard hooks
(no float money, skeleton boundary, migration check, MCP draft-only), each with a violating and a compliant fixture.
The hooks were drafted before any code existed so the first line of code was already guarded.

**[reconstructed] 15:08 to 15:22 Scaffold in fourteen minutes.** Steering docs, repo layout, two Laravel 13 apps and the package
wired by a Composer path repository, Postgres test config, Pest, CI, and the hooks adopted. Two things the spec did not predict,
recorded in `docs/spec-issues.md`: Pest 4.7.8 refuses PHPUnit above 12.5.33, so the apps pin 12.5.33; and the root `.gitignore`
ignored `.env.testing`, which the test setup needs.

**[reconstructed] 15:23 to 16:14 The money and the ledger.** `Money`, `Fee::bps` (half-up integer maths), `NairaFormatter`,
append-only Postgres triggers, `Kobo::run`, then `Warden::draft` and `Warden::approve` with a canonical payload hash.
Property tests P1 (conservation), P2 (idempotency) and P7 (fee) run with Eris, which prints its seed on failure.

**[reconstructed] 16:16 to 17:03 Tests ahead of code.** The build kept going and committed tests for the escrow engine, the planner,
judge sign-in, the UI scanners and the MCP transport, several without their implementation. Commit titles said "5.6 Resolver" while
the code for it did not exist. I did not notice until the package suite showed 61 red tests.

**[live] 18:38 Last step commit.** `NaiveWalletService`, the "naive" side of the hostile-agent demo.

**[live] 20:00 Auditing `.kiro` against Kiro CLI v3.** Findings: no custom agents, no task or Stop hooks, an empty block log, a
Laravel Boost entry that pointed at an `artisan` that is not at the repo root. Added a package-vocabulary guard hook, session and
task hooks, two agents, a skill, a `.kiro/README.md` and a readiness script (`.kiro/hooks/tests/ready.php`).

**[live] 21:00 What a live session taught us.** Ran real `kiro-cli` 3.3.0 sessions in a scratch copy of `.kiro`.
- All five guard hooks refused their violating fixtures. Six rows in `blocks.jsonl`.
- The agents written as Markdown were not discovered at all. `kiro-cli agent list` showed none, and `agent validate` read them as
  JSON. They are JSON now, and `builder` writes where `reviewer` is refused.
- `PreTaskExec` and `PostTaskExec` did not fire in two headless `/spec run` attempts, because the agent did each task inline.
  So `Stop` and `SessionStart` carry those checks, and the two task hooks are marked as not seen headless.
- Laravel Boost only registers its commands when the app runs as `local`. With no `.env`, `php artisan list` shows no `boost:`
  commands at all.

**[live] 21:20 Honest accounting.** An audit of the spec found 33 tasks genuinely done (7 more than were ticked) and nothing wrongly
ticked. My earlier estimate of about 40 done, taken from commit titles, was wrong. 113 tasks remain, 61 package tests are red.

**[live] 21:30 Reading the rules.** Submission closes 4 December, 19 days away, not 29 January. "Insufficient use of Kiro" is a
disqualification, so the evidence matters as much as the features. Added `docs/kiro-usage-tracker.md`, this devlog, and a `Stop`
hook that appends one line per agent turn to `.kiro/hooks/logs/sessions.jsonl`.

**[live] 21:45 First hooks-and-spec turn.** Resumed the spec at task 5.2 (`PayoutPlanner`) and had the `builder` agent do it red first:
23 new tests, every §6.3 row in exact kobo, failing with "class not found" before any code existed, then green. Both Stop hooks
fired in this real session without us asking: `sessions.jsonl` has the turn and `devlog.md` got its first `[auto]` entry.
The 11 old `PlannerProjectionTest` tests did not go green: they call `projectDraft` and `Warden::previewPayload`, which belong to
9A.6, so the test commit for "9A.6" really did run ahead of its implementation. The design's `plan()` signature also disagrees
with the tests; we followed the tests (see `docs/spec-issues.md`). 34 of 146 tasks ticked.

**[auto] 15 Nov 21:41 UTC.** 1 commit, tasks ticked 33 of 146.
- chore(kiro): Stop hook that appends commit facts to the devlog

**[auto] 15 Nov 22:08 UTC.** 2 commits, tasks ticked 34 of 146 (+1).
- feat(escrow): PayoutPlanner for every 6.3 row; tick 5.2
- docs: devlog entry for 5.2; session and devlog hooks seen firing live

**[live] 15 Nov.** 5.3 to 5.8: `Escrow::apply` (lock, role check, replay by key, table lookup, plan through `Warden::execute`, state and deadline, event row), `DeadlineRules` with config durations, blocked payment recorded after the rollback, and the resolver path with exact-sum and per-payee confirmation. The red tests written ahead of the code mostly passed untouched. Surprises: two of those tests were wrong, not the code. `toThrow(Class, "WK_SEED=..")` makes the second argument a required message substring, and `toBe` on a jsonb-decoded array depends on key order (jsonb sorts `new` before `old`), so I changed them to a plain class check and `toEqual`. Also `execute` now re-checks only the payees a plan actually pays, otherwise a cancel refund would be blocked by an unrelated swapped account. The P1 sequences use minimal payloads, so `Escrow` fills missing amounts and parties with documented defaults and always refunds the buyer to the charge's payer reference.

**[live] 15 Nov.** 6.2 to 6.7 and 8.1, 8.2: `Workspace` (advance 24/48/72, owner, scoped read models), `CodeIssuer`/`CodeEntry` (HMAC at rest, five-strikes lockout, entry runs through `Escrow::apply`), `SimulatedSmsGateway` (delivery at `queued_at + 60s`, pickup clock from delivery), `DeadlineSweeper` with `warden:sweep` every minute, and a real multi-process race harness (`tests/Support/Workers.php` plus `tests/Concurrency/worker.php`) for P5 and P6. Surprises: a Testbench app cannot be configured in `resolvingCallback` (the config repository does not exist yet), so the worker sets config after `create()`. And a global Pest helper named `wkWs` collided with one in another test file, which only shows in a full-suite run; I had only run single files, so that commit had a broken suite for a few minutes.

**[live] 15 Nov.** 9A.1, 9A.2, 9A.6, 9A.7: the no-look scanner, theme contract, role-view lint, `forRole`/`forLedger`, `previewPayload` and the planner projections, then `PlainWords`, `Breakdown` and `<x-wk::breakdown>` with a reusable `WardenKobo\Testing\PlainWordsConsistency::violations($namespace)` that each app runs against its own `lang/en/outcomes.php`. Mutation proof recorded: adding 1 kobo to the planner's carrier fee turned 7 tests red, and an off-by-one in the formatter turned 5 red; both restored. What surprised me: my first consistency check could not catch a planner mutation at all, because sentences and rows were derived from the same plan they were checked against. It needed an independent invariant (plan legs plus freeze equal the hold), so I added that.

**[live] 15 Nov.** 8.3 to 8.5, 9B.1 to 9B.3: judge sign-up and sign-in (hash_equals code, real-clock close, cap, case-insensitive names, throttles, own workspace and seeded sample deal), `warden:owner`, an arch test that apps define no auth of their own, Sanctum 4.4.0 and php-parser 5.9.0 pinned, `mcp_calls` append-only, the AST draft-only scan with a violating fixture and a mutation proof, `RegisteredToolsCheck` with the deliberately bad `approve_order` server, and `Warden::cancelDraft` with a real approve-versus-cancel race. A failure worth recording: I first wrote the gateway implementation as `src/Mcp/WardenDraftGateway.php` through a shell heredoc, which skips the write hooks. Feeding that file to `mcp-draft-only` by hand showed it would have been blocked: the hook lets only a file named `DraftGateway.php` reference Warden. I moved it to `src/Mcp/Gateway/DraftGateway.php` rather than touching the hook, and checked the hook allows it and blocks the same file with `execute` added. Also: the approve-versus-cancel race passed alone and failed in the full run because the test counted holds across workspaces; scoped it.

**[live] 16 Nov.** 9B.4 to 9B.6: the open-draft cap moved into `Warden::draft` so every door meets it; `GuardedServer` that lists only GuardedTools and describes them for the registered-tools check; the MCP pipeline (`NoCors`, `RequireHttps`, `LimitBodySize`, `BearerOnly`, `auth:sanctum`, `RequireAbility`, `throttle:wk-mcp`, `WorkspaceFromToken`), Sanctum connection tokens and `McpHttpClient`, tested in-process and over real HTTP through `testbench serve` with workers. Two honest notes. First, the `mcp-draft-only` hook blocked my first `ConnectionTokens` in `src/Mcp/Auth` because it calls a method named `issue`; it is in `src/Auth` now and the hook is untouched (`docs/spec-issues.md`). Second, I broke red-first on the pipeline: I wrote the middleware before the test. To make the test earn its keep I removed five stages from `Pipeline::for` and watched four tests go red, then restored. Also learned: `testbench serve` leaves its PHP workers running after `proc_terminate`; they fork with the same command line, so the test kills by port. And `testbench.yaml` is read by the in-process TestCase too, which switched the cache to the database store and broke 27 tests until the TestCase pinned `cache.default` to `array`.

**[live] 16 Nov.** 9B.7 to 9B.10: the audit row in a `finally` for every tool call with redaction and canary tests, `LedgerVerifier` and `verify_ledger` against a raw-SQL oracle (also asserted at every step of P1), the `not_returned` outcome, "nothing" sentences, `OutcomeExplainer` as the third surface of the consistency check, `DealStatusQuery`, and the generated deal-rules resource. The `mcp-draft-only` hook blocked twice more, both fair: `DealRules` in `src/Mcp/Resources` imported `WardenKobo\Escrow\*`, so the text builder moved to `src/Queries` (where design 19.2 puts read-only queries) and only the thin resource stays in `src/Mcp`. Then I ran the hook over every file under `src/Mcp` by hand, because some had been written through shell heredocs that skip PreToolUse, and it flagged `RegisteredToolsCheck` (its denied-word list looks like input fields). That one moved to `src/Testing`. Lesson: write MCP files through the editor so the hook sees them.

**[live] 16 Nov.** WaybillSafe 10.1 to 10.5 and 10.7 to 10.9, with 10A.1 and 10A.2: roles, escrow config, the payout-account resolver, the waybill theme with self-hosted fonts and the `font-src 'self'` header, language files checked against the planner, and the screens CreateDeal, DealApproval, DispatchProof, ArrivalPanel, ParcelArrived (with the package CodeReveal), CodeEntryPanel, OriginReturn, SellerCollection, ResolverPanel and DealTracking (B2/B5). An end-to-end test walks all 13 paths of R6.1 through the screens with the reference amounts, including the auto-release outcome sentence and a payout-account swap that ends in dispute with nothing paid. Things that bit: the package `BoundaryTest` forbids apps from even reading `escrow_deals` or `warden_drafts`, so the resolver reads through a new `DealPayload` query; the `skeleton-boundary` hook's `Kobo\Models` rule also matches `WardenKobo\Models`, so the app uses `Draft->originLabel` instead of the package model. And a real bug the tests found: Livewire update requests do not run route middleware, so a component action had no workspace. `WorkspaceFromSession` is now Livewire persistent middleware, and `Engine` falls back to the signed-in user's own workspace. Also, the scaffolded app shipped a bunny.net font through Vite; Vite and Tailwind are gone and the CSS is plain files served from `public/css`. 10.6 (deploy) is not done: it needs hosting credentials.

## Next

- Turn the 61 red tests green, starting with `Escrow` (tasks 5.2 to 5.6).
- A cut list against 4 December, then the two apps, Break It, the judge console, deployment and the video.
- A public blog post for the bonus prize, built from this file.
