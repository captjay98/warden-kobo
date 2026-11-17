# How Warden + Kobo was built with Kiro

Skeleton Crew entry, Kiroween 2026. Every claim below points at a file, a log line, a commit or a command you can run.
Numbers were read on 16 Nov 2026. The per-feature table is `docs/kiro-usage-tracker.md`; the day-by-day record, failures included, is `docs/devlog.md`.

## The skeleton and its two apps

One package (`packages/warden-kobo/`: Kobo ledger, Warden approval gate, Escrow state machine) and two Laravel apps that share nothing else: WaybillSafe and InputRun. The spec kept the package neutral: it names eight roles (proposer, approver, buyer, seller, carrier, origin, destination, resolver) and each app labels them in its own `config/roles.php` (`.kiro/steering/roles.md`). A hook and an arch test enforce it (below).

## Spec

- `.kiro/specs/warden-kobo/` holds `requirements.md` (R1 to R29), `design.md` and `tasks.md`. On 18 Nov 2026 `tasks.md` has 181 task lines (counted with `grep -cE '^\s*- \[[x ]\]'`): 173 ticked and 8 open (10A.7, 11A.7, 12A.4, 14.3, 15.1, 15.2, 15.4, 15.5). R29 (members connect their own AI, draft-only) was re-included in the first release on 17 Nov and is built (19.1 and 19.2 ticked). Every open task needs the owner, a host or AWS credentials: the screenshot gates, the hand-run walkthrough, the final redeploy, the production-config check (not done: no AWS login in the last session), the public push and the video.
- A task is ticked only after its tests are green. Commit subjects carry the check that was run, for example `feat(demo): hostile-agent scenario engine ... Ran: package pest 595 passed, waybill-safe pest 132, input-run pest 128, playwright 21 passed`.
- Errors found while building are in `docs/spec-issues.md` (14 entries), for example a Pest 4.7.8 and PHPUnit pin conflict and an `.env.testing` file the root `.gitignore` would have hidden. Where tests and spec disagreed, the devlog records that we followed the tests.

## Steering

Eight files in `.kiro/steering/`, four inclusion modes in use:

| file | inclusion |
|---|---|
| `product.md`, `tech.md`, `structure.md`, `boundary.md` | always |
| `money.md`, `roles.md`, `ui.md` | fileMatch (package and app code, migrations, lang and views; UI rules for views, CSS and e2e) |
| `mcp.md` | auto, described as "Use when creating or changing MCP tools, resources, prompts or servers" |

The tracker records the fileMatch and auto behaviour as seen in a live `kiro-cli` 3.3.0 session. The money rule is the one that shaped the most output: every amount is an integer `*_minor` bigint, and the `no-float-money` and `migration-check` hooks refuse the alternative.

## Hooks

Thirteen hook definitions in `.kiro/hooks/*.json`, scripts in `.kiro/hooks/scripts/`, and a test runner (`php .kiro/hooks/tests/run.php` prints "All hook checks passed."; `php .kiro/hooks/tests/ready.php` ends `PASS 152 FAIL 0 MANUAL 1`).

Guards (PreToolUse, fail closed): `no-float-money`, `skeleton-boundary`, `migration-check`, `mcp-draft-only`, `package-vocabulary`.
Lifecycle: `stop-gate`, `session-log`, `devlog-auto` (Stop), `session-rules` (SessionStart), `red-first-reminder` (PostFileCreate), `pint-on-save` (PostFileSave), `pre-task-reminder` and `post-task-verify` (task boundaries).

Real blocks are in `.kiro/hooks/logs/blocks.jsonl`: 22 lines, 16 of them from `mcp-draft-only`, 2 from `migration-check`, 2 from `skeleton-boundary`, 1 from `no-float-money`, 1 from `package-vocabulary`. Two examples, verbatim:

```
{"hook":"mcp-draft-only","rule":"R20.4","file":"waybill-safe/app/Mcp/Tools/ApproveOrderTool.php:5","message":"MCP code must not reference Warden, Escrow, Kobo, CodeIssuer, CodeEntry or Workspace::advance. Use DraftGateway."}
{"hook":"mcp-draft-only","rule":"R20.5","file":"input-run/app/Mcp/Tools/CompareOffers.php:42","message":"InputRun tool field 'supplier' would let the agent set a price. Prices come from the catalog."}
```

The second one is a block I hit while writing InputRun's `compare_offers` tool; the fix was to rename the field, not the hook. The rule in `.kiro/steering/boundary.md` is that a hook is never edited to get past a block. One more consequence is visible in the code: the hook also blocks the word "naive" in a class name under `src/Mcp`, so the deliberately wrong MCP server of Break It lives in `packages/warden-kobo/src/Demo/Hostile/`, outside the draft-only kit.

## Agents and skills

- Agents (`.kiro/agents/`): `builder` (red first, read/write/shell/spec and the workspace MCP servers), `reviewer` (read and shell only), `auditor` (read and shell only; checks ticks and claims against test runs). The tracker records that the builder wrote a file and the reviewer refused the same write.
- Skills (`.kiro/skills/`): `warden-mcp-tool` (add an MCP tool without breaking draft-only), `kiro-writeup` (this document is built from its source list), `submission-checklist`.

## MCP, two ways

Build time (`.kiro/settings/mcp.json`): `laravel-boost` (schema and framework questions), `postgres-readonly` (through the read-only `wk_mcp` role, version pinned), `playwright` (pinned), and `warden` (`php waybill-safe/artisan warden:mcp`, a stdio server with `get_deal_state` and `get_ledger_tape`). `McpSettingsTest` fails on any literal credential in that file.

The product's own MCP: "Your AI can draft. Only you can approve. Only Warden can pay." Each app exposes a server at `/mcp/waybill-safe` or `/mcp/input-run`. A tool may read, explain, preview, or create, revise and cancel an open draft. Enforcement is three layers:

1. the `mcp-draft-only` hook on every write (the 16 blocks above);
2. `packages/warden-kobo/tests/Arch/McpDraftOnlyTest.php`, an AST scan with a mutation proof (adding `Warden::execute` to a real tool turns it red);
3. the registered-tools test against the reviewed list (`McpRegistry`).

Beyond that: strict input (unknown fields are refused by name, money is sent as text), a token pipeline (bearer only, ability, rate limit, workspace from the token), an append-only `mcp_calls` audit with redaction, and the "Connect your own AI" and "AI activity" drawers on each console (`e2e/support/connect.ts`, `e2e/support/activity.ts` run them against the real HTTP door).

The hostile agent (`packages/warden-kobo/src/Demo/Hostile/`) is the demonstration: a real MCP client with an ephemeral token named "Hostile agent (Break It)" tries to approve and pay, smuggles a `payout_account` field, changes an approved order and swaps the payee's account, then sends the same calls to a naive MCP server wired only to `NaiveWalletService`. `waybill-safe/tests/Feature/HostileAgentTest.php` and `input-run/tests/Feature/HostileAgentTest.php` assert each step against real responses and rows, and `packages/warden-kobo/tests/Arch/NaiveMcpTest.php` asserts the naive server references no Warden, Escrow or Kobo class. The first run passed, so I mutated the scenario (skip revoking the tokens) and the test went red; the file was restored and the test went green again (recorded in the commit message and the devlog).

## Property tests

`giorgiosironi/eris` 1.3.0 under Pest 4.7.8, with `tests/Support/Gen.php` for seeded generators; the seed is printed on failure and set with `WK_SEED`. The files are `EscrowPropertiesTest.php`, `LedgerPropertiesTest.php` and `WardenTamperPropertyTest.php`; they cover P1 (ledger and escrow invariants after random sequences, with clock advances), P2 (idempotency: the same key N times writes once), P4 (the resolver's allocation must sum to the remaining hold) and P9 (a changed payee is refused). On 16 Nov 2026 the whole package suite ran with `WK_SEED` set to 1, 424242 and 1999999999: 595 passed and 1 todo each time (7,725, 7,654 and 7,901 assertions).

## What was not done in Kiro, and what did not work

- Writes through the shell skip every PreToolUse hook. The Pest arch tests are the second gate. Several early files were written through the shell for that reason (noted in `docs/kiro-usage-log.md`).
- `pre-task-reminder` and `post-task-verify` were not seen firing under headless `/spec run`; the agent ran the tasks inline. The Stop and SessionStart hooks carry the same checks (tracker, "Hooks: PreTaskExec, PostTaskExec").
- The SessionStart hook output in this session reported `Module not found ".agents/scripts/kiro-hook-adapter.mjs"`: a hook adapter path from a different tool configuration. It did not affect the work.
- The power (`powers/warden-kobo/`) was installed and activated live from its local path, and its three skills were listed; its `warden` MCP server showed no tools in the scratch directory (no Laravel project there), so that part is not verified live (`docs/kiro-usage-tracker.md`, "Power").
- Both apps are deployed (16 Nov) and the live MCP and order checks are recorded (`docs/spec-issues.md`, 11.7). Still open: the owner's UI review (10A.7, 11A.7, 12A.4), the hand-run walkthrough (14.3), the final redeploy and production-config check (15.1, 15.2), the public push (15.4) and the demo video (15.5).
- Power A/B (`docs/power-ab-test.md`, 17 Nov, six runs): both conditions scored zero on every pre-set rule and all six runs' tests passed, so the test does not show that the power prevents the violations the hooks look for. What differed was how the package was used (the runs without the power hand-built Warden/Escrow/Kobo); that was found after the runs and is a lead, not a pre-registered result.
- The workflow `deploy-and-verify` has a first run recorded under `docs/workflow-runs/2026-11-17-deploy-and-verify/`; its auditor's open point on 11.7 is answered in `docs/spec-issues.md` (a live order is recorded; the Bedrock-denied path is pinned by a test, not re-run live).
