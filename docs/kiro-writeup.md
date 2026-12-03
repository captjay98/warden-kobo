# How Warden + Kobo was built with Kiro

Skeleton Crew entry, Kiroween 2026. Every claim below points at a file, a log line, a commit or a command you can run.
Numbers were synced on 1 Dec 2026: task ticks and hook blocks were re-counted from the files that day; Playwright figures are the 21 Nov runs on private databases. Pest figures were re-run on 3 Dec 2026, each suite on its own database: 2,188 Pest tests (package 1,109, WaybillSafe 368, InputRun 387, MaiGida 324; 3 Dec) plus 473 Flutter widget tests (the Flutter figure is from 1 Dec). The per-feature table is `docs/kiro-usage-tracker.md`; the day-by-day record, failures included, is `docs/devlog.md`.

## The skeleton and its apps

One package (`packages/warden-kobo/`: Kobo ledger, Warden approval gate, Escrow state machine) and three Laravel apps that share nothing else: WaybillSafe, InputRun and MaiGida (rent handover, with a Flutter client), all three deployed on AWS. The spec kept the package neutral: it names eight roles (proposer, approver, buyer, seller, carrier, origin, destination, resolver) and each app labels them in its own `config/roles.php` (`.kiro/steering/roles.md`). A hook and an arch test enforce it (below). MaiGida added one package transition, Row 18 (`reject_no_return`, refund everything, pay the carrier nothing), written in neutral words.

On 3 Dec a shared ops control panel (`WardenKobo\Ops`, `/ops`) was added to the package without a new spec, on a branch, through Kiro workflows with builder and reviewer agents. Each app registers an `OpsProfile` and one `OpsModule` tab and copies no core code. The hooks shaped the design: `skeleton-boundary` kept the app tabs off the party and ledger tables, so the package gained a read-only `CarrierLinkRows` for the WaybillSafe tab, and the party boundary test's word scan led to the desk access routes being named permit and withdraw. With the owner's approval, `roles.md` and that test now say that desk access changes by the owner command or by this one desk action. Two workflow runs died on an expired login, and the reviewer agent could not write its verdict files, so the orchestrator saved each verdict and made the commits. It is live in all three apps (3 Dec).

## Spec

- Five specs under `.kiro/specs/`: `warden-kobo` (`requirements.md` R1 to R29, `design.md`, `tasks.md`), `heist`, `edge-landing`, `deal-deadlines` and `mai-gida` (MG-R1 to MG-R13). **245 task lines are ticked**: main 181 of 181, heist 16 of 16, edge landing 11 of 11, deal deadlines 14 of 14, MaiGida 23 of 23 (counted with `grep -cE '^\s*- \[x\]'` on each `tasks.md`). 15.4 (make the repository public) and 15.5 (record the demo video) were done by Jamal outside the repository, and M4.3 (MaiGida deploy) was done on 2 Dec. R29 (members connect their own AI, draft-only) is built.
- A task is ticked only after its tests are green. Commit subjects carry the check that was run, for example `feat(demo): hostile-agent scenario engine ... Ran: package pest 595 passed, waybill-safe pest 132, input-run pest 128, playwright 21 passed`.
- Errors found while building were logged as spec issues (`git show 86c69fb:docs/spec-issues.md`), for example a Pest 4.7.8 and PHPUnit pin conflict and an `.env.testing` file the root `.gitignore` would have hidden. Where tests and spec disagreed, the devlog records that we followed the tests.

## Steering

Eight files in `.kiro/steering/`, four inclusion modes in use:

| file | inclusion |
|---|---|
| `product.md`, `tech.md`, `structure.md`, `boundary.md` | always |
| `money.md`, `roles.md`, `ui.md` | fileMatch (package and app code, migrations, lang and views; UI rules for views, CSS and e2e) |
| `mcp.md` | auto, described as "Use when creating or changing MCP tools, resources, prompts or servers" |

The tracker records the fileMatch and auto behaviour as seen in a live `kiro-cli` 3.3.0 session. The money rule is the one that shaped the most output: every amount is an integer `*_minor` bigint, and the `no-float-money` and `migration-check` hooks refuse the alternative.

## Hooks

Seventeen hook definitions in `.kiro/hooks/*.json`, scripts in `.kiro/hooks/scripts/`, and a test runner (`php .kiro/hooks/tests/run.php` prints "All hook checks passed."; the hook suite was green on the 21 Nov tree; on 1 Dec it reports two failures, both `build-state` checks on other kiro-cli sessions that need `ps`, which the sandbox blocks, and the hooks were not edited).

All 17, by the `trigger` field of each definition:
- PreToolUse guards, fail closed (8): `no-float-money`, `skeleton-boundary`, `migration-check`, `mcp-draft-only`, `package-vocabulary`, `protect-kiro` (agents cannot edit hooks, their scripts or tests, `.kiroignore`, or a spec's `tasks.md` through the shell), `guard-shell` (force pushes, pushes to main, `--no-verify`, `reset --hard`, `rm -rf`, SQL DROP/TRUNCATE, destructive AWS commands) and `tick-gate` (a task is ticked only when the tests were green on this exact tree).
- Stop (3): `stop-gate`, `session-log`, `devlog-auto`.
- SessionStart (2): `session-rules`, `build-state`.
- File and task events (4): `red-first-reminder` (PostFileCreate), `pint-on-save` (PostFileSave), `pre-task-reminder` (PreTaskExec) and `post-task-verify` (PostTaskExec).

Refused writes are in `.kiro/hooks/logs/blocks.jsonl` (a local file; since the MaiGida closing commit only the two live-session transcripts in that folder are tracked): **170** on 1 Dec (`protect-kiro` 106, `guard-shell` 36, `mcp-draft-only` 16, `skeleton-boundary` 5, `migration-check` 2, `no-float-money` 2, `package-vocabulary` 2, `tick-gate` 1). Six are deliberate checks of the hooks themselves, and most `protect-kiro` blocks are the guard working, not 106 coding mistakes. The log grows as hooks fire, so recount before quoting. Two examples, verbatim:

```
{"hook":"mcp-draft-only","rule":"R20.4","file":"waybill-safe/app/Mcp/Tools/ApproveOrderTool.php:5","message":"MCP code must not reference Warden, Escrow, Kobo, CodeIssuer, CodeEntry or Workspace::advance. Use DraftGateway."}
{"hook":"mcp-draft-only","rule":"R20.5","file":"input-run/app/Mcp/Tools/CompareOffers.php:42","message":"InputRun tool field 'supplier' would let the agent set a price. Prices come from the catalog."}
```

The second one is a block I hit while writing InputRun's `compare_offers` tool; the fix was to rename the field, not the hook. The rule in `.kiro/steering/boundary.md` is that a hook is never edited to get past a block. One more consequence is visible in the code: the hook also blocks the word "naive" in a class name under `src/Mcp`, so the deliberately wrong MCP server of Break It lives in `packages/warden-kobo/src/Demo/Hostile/`, outside the draft-only kit.

## Agents and skills

- Agents (`.kiro/agents/`, seven): `builder` (red first, read/write/shell/spec and the workspace MCP servers), `reviewer` (read and shell only), `auditor` (read and shell only; checks ticks and claims against test runs), `security-auditor`, `ui-qa`, `deployer` and `spec-keeper`. The tracker records that the builder wrote a file and the reviewer refused the same write.
- Project skills (`.kiro/skills/`, four): `warden-mcp-tool` (add an MCP tool without breaking draft-only), `kiro-writeup` (this document is built from its source list), `submission-checklist`, `browser-qa-matrix` (the browser UI gate).
- The power (`powers/warden-kobo/skills/`) ships five more, for a developer's own project: `build-an-app-on-warden-kobo`, `money-rules`, `warden-mcp-tool`, `deploy-to-aws`, `heist-edge-and-planned-shapes`.

## MCP, two ways

Build time (`.kiro/settings/mcp.json`): `laravel-boost` (schema and framework questions), `postgres-readonly` (through the read-only `wk_mcp` role, version pinned), `playwright` (pinned), and `warden` (`php waybill-safe/artisan warden:mcp`, a stdio server with `get_deal_state` and `get_ledger_tape`). `McpSettingsTest` fails on any literal credential in that file.

The product's own MCP: "Your AI can draft. Only you can approve. Only Warden can pay." Each app exposes a server at `/mcp/waybill-safe` or `/mcp/input-run`. A tool may read, explain, preview, or create, revise and cancel an open draft. Enforcement is three layers:

1. the `mcp-draft-only` hook on every write (the 16 blocks above);
2. `packages/warden-kobo/tests/Arch/McpDraftOnlyTest.php`, an AST scan with a mutation proof (adding `Warden::execute` to a real tool turns it red);
3. the registered-tools test against the reviewed list (`McpRegistry`).

Beyond that: strict input (unknown fields are refused by name, money is sent as text), a token pipeline (bearer only, ability, rate limit, workspace from the token), an append-only `mcp_calls` audit with redaction, and the "Connect your own AI" and "AI activity" drawers on each console (`e2e/support/connect.ts`, `e2e/support/activity.ts` run them against the real HTTP door).

The hostile agent (`packages/warden-kobo/src/Demo/Hostile/`) is the demonstration: a real MCP client with an ephemeral token named "Hostile agent (Break It)" tries to approve and pay, smuggles a `payout_account` field, changes an approved order and swaps the payee's account, then sends the same calls to a naive MCP server wired only to `NaiveWalletService`. `waybill-safe/tests/Feature/HostileAgentTest.php` and `input-run/tests/Feature/HostileAgentTest.php` assert each step against real responses and rows, and `packages/warden-kobo/tests/Arch/NaiveMcpTest.php` asserts the naive server references no Warden, Escrow or Kobo class. The first run passed, so I mutated the scenario (skip revoking the tokens) and the test went red; the file was restored and the test went green again (recorded in the commit message and the devlog).

## Property tests

`giorgiosironi/eris` 1.3.0 under Pest 4.7.8, with `tests/Support/Gen.php` for seeded generators; the seed is printed on failure and set with `WK_SEED`. The files are `EscrowPropertiesTest.php`, `LedgerPropertiesTest.php` and `WardenTamperPropertyTest.php`; they cover P1 (ledger and escrow invariants after random sequences, with clock advances), P2 (idempotency: the same key N times writes once), P4 (the resolver's allocation must sum to the remaining hold) and P9 (a changed payee is refused). On 16 Nov 2026 the then-595-test package suite ran with `WK_SEED` set to 1, 424242 and 1999999999 and passed each time. On 21 Nov, on private databases, the suites read: package **1,042** passed, WaybillSafe **363** passed (1 skipped), InputRun **381** passed (1 skipped), hook suite green; local Playwright **114 of 114** passed in one full run. Live checks on the deployed apps: WaybillSafe 12 passed, InputRun 11 passed, 0 failed (the skipped ones belong to the other app or are opt-in).

## What was not done in Kiro, and what did not work

- Writes through the shell skip every PreToolUse hook. The Pest arch tests are the second gate. Several early files were written through the shell for that reason (noted in the build's usage log, `git show 86c69fb:docs/kiro-usage-log.md`).
- `pre-task-reminder` and `post-task-verify` were not seen firing under headless `/spec run`; the agent ran the tasks inline. The Stop and SessionStart hooks carry the same checks (tracker, "Hooks: PreTaskExec, PostTaskExec").
- The SessionStart hook output in this session reported `Module not found ".agents/scripts/kiro-hook-adapter.mjs"`: a hook adapter path from a different tool configuration. It did not affect the work.
- The power (`powers/warden-kobo/`) was installed and activated live from its local path, and its skills were listed (the tracker records three in that session; the directory now holds five, named above, and the five were not re-listed live); its `warden` MCP server showed no tools in the scratch directory (no Laravel project there), so that part is not verified live (`docs/kiro-usage-tracker.md`, "Power").
- Both WaybillSafe and InputRun are deployed and the live MCP and order checks were recorded under task 11.7 (`git show 86c69fb:docs/spec-issues.md`); the 21 Nov live checks are in the test line above. MaiGida was deployed on 2 Dec (https://d1ss7755fxbn4f.cloudfront.net/app/, M4.3). The first deploy found three faults the local suites missed (no `cache` table, an untrusted `X-Forwarded-Host` that broke signed photo links, and Bref refusing binary bodies without `BREF_BINARY_RESPONSES`); each was fixed red first and redeployed, and the live checks are in `docs/devlog.md`, 2 Dec. `/app` without a trailing slash is still not rewritten. The public push (15.4) and the demo video (15.5) were done by Jamal.
- MaiGida, what the reports say and what they leave out. Its Pest suite read 316 passed (324 on 3 Dec, after the deploy fixes and the ops tab) and the Flutter suite 473 passed on 1 Dec, after the last fixes. The 20 phone screens were compared with the mocks in light and dark in rounds 8 and 9. Round 9 found no A items; subsequent closing fixes (`a88b272`, `c647792`, `06b0b31`, `df3ae66`) added optional `arrival_video` evidence (no location required), restored the MaiGida header on the dispute thread screen (`B3`), surfaced rate-limit wait times and resolver reasons (`B6`, `B7`), and fixed Inbox UTC time zones and legacy copy. The iOS build has run only in the simulator, signed in against the live API on 2 Dec, and desktop uses a top bar and bottom dock rather than the mock's left rail. Its first domain batches were run as Hermes board cards outside Kiro and then reviewed and merged here (`docs/devlog.md`, 26 Nov).
- Power A/B, twice. Test 1 (17 Nov, 3 runs each): zero on every rule in both conditions, so no prevention shown; that all 3 runs without the power hand-built Warden, Escrow and Kobo was a lead found after the runs. Test 2 (pre-registered before run 1, 5 runs each, yearly rent through an agent): hand-built `new Warden/Escrow(...)` in **4 of 5** runs without the power and **0 of 5** with it, one-sided Fisher **p = 0.024**. Self-approval hit 3 runs without the power and none with it, but all three hits matched a helper that reloads a saved draft (0 real cases); the other two counters were 0 vs 0. Five per condition is small, four counters were tested with no correction, and it was one prompt.
- The workflow `deploy-and-verify` completed its first headless run on 17 Nov; its auditor's open point on 11.7 was resolved (a live order is recorded; the Bedrock-denied path is pinned by a test, not re-run live).
- Three workflows sit in `.kiro/workflows/`: `deploy-and-verify` (above), `deliver-spec-tasks` (ran the 19 Nov finish tasks) and `mai-gida-watch`, a read-only poller for the MaiGida worker board that `docs/mai-gida/REMAINING.md` calls idle. I did not check the run history of the last two.
