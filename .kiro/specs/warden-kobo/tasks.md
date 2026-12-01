# Implementation Plan: Warden + Kobo (shared package, WaybillSafe, InputRun)

Note (19 Nov 2026): `docs/spec-issues.md`, `docs/ui/shots/REVIEW.md`, `docs/spec-input.md` and `docs/traceability.md`, cited by ticked tasks below, were removed from the tree; read them with `git show 86c69fb:<path>`. New spec issues go to `docs/notes/spec-issues.md` (local, gitignored).

Implements `requirements.md` (R1–R29) per `design.md` (sections cited as §n; properties as P1–P12). Conventions: UI tasks: 0A, 9A, 10A, 11A, 12A, 16A, 17A, 18A (R19). MCP tasks: 9B, 10B, 11B, 12A.5–12A.6, 13.6–13.7 (R20); group 19 (R29) is in the first release (re-included 17 Nov 2026). Accounts, parties, invites, inbox and sweep-on-read: 16, 16A, 16B, 17, 18 (R21–R27). AWS settings: 10.6a–10.6g, 11.7 (R28).

## Overview

This plan builds the shared Warden + Kobo package first (money, ledger, approval gate, escrow engine, clock, MCP kit, shared UI), then the two apps (WaybillSafe and InputRun) with their looks and MCP servers, then the judge console, Break It, verification and the final deploy and deliverables. Every behaviour task is red first, on real PostgreSQL.

The conventions, UI rules and cut list that apply to the whole plan are in the Notes section at the end of this file.

Order change (17 Nov 2026): the account groups (16 to 18, 16A, 16B, 17A, 18A) come before the AWS deploy tasks (10.6b onward, 11.7, 15.x) in the Task Dependency Graph, so the first live deploy already has real accounts. The spike 10.6a stays early because it is a throwaway that touches no repo code.

## Tasks

## 0A. Apply and clean up (first task, before task 1.1)

- [x] 0A.1 Once R19, R20, design sections 18 and 19 and these tasks have been applied to `.kiro/specs/warden-kobo/` and the owner has approved them, delete **every temporary delta folder**: every directory under `.kiro/specs/` other than `warden-kobo/` (for each, `rm -f` each file, then `rmdir`), and check that `.kiro/specs/` holds only `warden-kobo/`. In the same step update `docs/ui/screens.md`: the resolver allocation (R1, A1) is in naira with a live "left to allocate" line; the driver's code screens say "The buyer's codes are in the drawer bar" instead of pointing to the SMS inbox (and fix the driver console mock text the same way); add the new surfaces C4 (Connect your own AI drawer) and C5 (AI activity feed); note that C2 has a fourth scenario ("Hostile agent") and that B1 and F2 carry the line "Drafted by your connected AI (<client name>)" when a draft came over MCP, and that these are the two mocked screens whose content changes (R19.1). Commit the spec and these edits. (R19, R20)
- [x] 0A.2 Change the root `.gitignore`: replace the line `docs/ui/shots/` with `docs/ui/shots/**/*.png` so that `docs/ui/shots/REVIEW.md` is committed and only screenshots are ignored. Check with `git check-ignore` that `docs/ui/shots/waybill-safe/B1.png` is ignored and `docs/ui/shots/REVIEW.md` is not, and that the PNGs already in `docs/ui/shots/` stay untracked. Commit with the spec. (R19 review flow)
- [x] 0A.3 Write the steering docs before any code, in `.kiro/steering/`. Always included: `product.md` (what Warden + Kobo, WaybillSafe and InputRun are, who the judges and roles are, the sandbox honesty rules), `tech.md` (stack, pinned versions once task 1.2 records them, Postgres, Pest, commands) and `structure.md` (the repo layout of R1.1 and where code goes), plus `money.md` (integer kobo, display rules), `roles.md` (neutral vocabulary, label mapping) and `boundary.md` (facades only, no cross-app imports). Included only for `**/resources/views/**` and `**/*.css`: `ui.md` (build every screen to `docs/ui/mocks/<app>.html` and `docs/ui/screens.md`, tokens only, no literal colours). Check each file's front matter inclusion setting. (R13.1, R19.1)

## 1. Scaffold and hooks

- [x] 1.1 Create the repo layout from R1.1: `packages/warden-kobo/`, `waybill-safe/`, `input-run/`, `LICENSE` (MIT, copyright holder "Jamal Ibrahim Umar"), root `README.md` stub, and a root `.gitignore` that includes `.kiro/settings/.kirocrew-cli-settings.lock`, `.env*` (except `.env.example`), `vendor/`, `node_modules/`, Playwright output. (R1.1)
- [x] 1.2 Check current stable PHP, Laravel, Livewire, Pest and Postgres versions; scaffold the two Laravel apps and the package; pin exact versions in each `composer.json` and record them in the README. (R2.1, R2.4)
- [x] 1.3 Wire the package into both apps as a Composer path repository; verify each app boots and resolves `WardenKobo\` classes; verify neither app depends on the other. (R1.2)
- [x] 1.4 Add a Postgres Docker Compose service, `.env.testing` for each project, and a `composer test` script that runs migrations against Postgres; fail the run if the driver is not `pgsql`. (R2.2)
- [x] 1.5 Install Pest in all three projects. Check whether `giorgiosironi/eris` supports the pinned PHP; if yes install it pinned, otherwise create the seeded generator helper `tests/Support/Gen.php` that prints the seed on failure. Add one smoke property test. (R2.3, R11.6)
- [x] 1.6 Add a local dev script that starts `php artisan serve` with `PHP_CLI_SERVER_WORKERS=8`. (§15)
- [x] 1.7 Add CI workflow: Postgres service, install, `composer test` for the package and both apps (Playwright added in group 12). (R2.2, R2.3)
- [x] 1.8 Review and adopt the drafted hooks `no-float-money`, `skeleton-boundary` and `migration-check`: each is `.kiro/hooks/<name>.json` (`"version": "v1"`, `hooks[]` with trigger `PreToolUse`, a matcher and a `command` action; exit 0 allows, exit 2 blocks and sends stderr to the agent, any other code only warns) running `php .kiro/hooks/scripts/<name>.php || exit 2`. The drafted hooks already fail closed (any error, exception or fatal error becomes exit 2; a write with no tool input, no recognisable path or, for an in-scope file, no recognisable content is blocked; a multi-file patch is blocked) and use the matcher listed in §13. Check each rule against R12.1–R12.3 and the design §13 list, and fix any gap. (R12.1–R12.3)
- [x] 1.9 Review and adopt the drafted fixtures (`.kiro/hooks/fixtures/<hook>/violating` and `compliant`) and the test script `.kiro/hooks/tests/run.php`, which runs each hook and asserts block or allow, including the fail-closed cases above (run it with `php .kiro/hooks/tests/run.php`; it covers 74 checks and currently passes). Keep a log of real blocks that happen during the build (file, rule, message) for the write-up. (R12.4, R18.3)

## 2. Money (§2)

- [x] 2.1 Test then implement `Money` value object: integer-only constructors, `kobo()`, `naira()` (×100), checked add/sub/mul with `MoneyOverflowException`, no float input accepted. (R4.1, R4.10)
- [x] 2.2 Test then implement `Fee::bps` half-up integer arithmetic; add property P7 (`fee + seller_share = item`, `0 <= fee <= item`) and example: 15,000,000 at 150 bps = 225,000; bps 0 = 0. (R4.8)
- [x] 2.3 Test then implement `NairaFormatter` (display only, `₦155,000`) and the fixed-rate USD display (`₦1,400 = $1`). (R4.10, R16.7)

## 3. Schema and Kobo ledger (§3, §4)

- [x] 3.1 Write migrations for all tables in §3 with `*_minor` bigInteger money columns, `workspace_id` FKs, unique constraints (`kobo_postings (workspace_id, idempotency_key)`, `escrow_events (workspace_id, idempotency_key)`, `webhook_events`, `warden_drafts.token`, `warden_approvals.draft_id`). (R4.1, R12.3)
- [x] 3.2 Test then add Postgres triggers: append-only on `kobo_entries`, `kobo_postings`, `warden_approvals`, `escrow_events` (UPDATE/DELETE raise); deferred constraint trigger asserting `SUM(debit) = SUM(credit)` per posting at commit. Tests try each violation directly via SQL. (R4.2, R4.3)
- [x] 3.3 Test then implement `Kobo::run($key, $operation, $callback)`: transaction, deal-row then hold-row `FOR UPDATE`, replay by key returns stored result with zero rows written, unique-violation race falls back to reading the stored result. (R4.7, R4.9)
- [x] 3.4 Test then implement `placeHold`, `capture` (N-leg split), `refund`, `freeze`, `releaseFrozen` and `snapshot()` returning `{placed, remaining, available, frozen}`; capture/refund may draw only on `available` unless `FromFrozen`. Test: a split whose last leg fails leaves zero rows (all legs or none). (R4.4, R4.5, R4.6)
- [x] 3.5 Property P1 (conservation, ledger part) and P2 (idempotency, N = 1..5) over random Kobo operation sequences, including illegal ones that must change nothing. (R11.1, R11.2)

## 4. Warden gate (§5)

- [x] 4.1 Test then implement `Canonical::encode/hash`: sorted keys, floats rejected, stable bytes; golden hash fixtures. (R5.1)
- [x] 4.2 Test then implement `Warden::draft` storing payload, hash, 32-byte random token, `expires_at = +24h`. (R5.1, R5.7, R14.1)
- [x] 4.3 Implement `ProcessorDriver` + `SandboxProcessor` (deterministic `charge_id`) and the `PayoutAccountResolver` interface with a test double. (R10.1)
- [x] 4.4 Test then implement the `DealState` enum and the `Deal` model with creation in `funded` (state, deadline columns, version). The `TransitionTable` and the rules around it stay in 5.1; this task only provides what approval needs. (R6.1)
- [x] 4.5 Test then implement `Warden::approve`: wrong hash refused, expired draft refused, atomic approval + hold under key `fund:{charge_id}`, deal created in `funded` with 24h dispatch deadline, rollback leaves nothing. (R5.2, R5.7)
- [x] 4.6 Test then implement `Warden::execute` with `Standard` profile: payload-hash recompute, live payout-fingerprint re-check, hold-active check, registered `LiveCondition`s, zero rows on `WardenTamperException`. (R5.3, R5.5, R5.6)
- [x] 4.7 Property P3: mutating any byte of the stored payload JSON, or changing a live fingerprint, throws `WardenTamperException` with zero new entries. (R11.3)

## 5. Escrow engine (§6)

- [x] 5.1 Test then implement `TransitionTable` with the 17 rows of R6.1 (including `payment_blocked`) and actor authorisation; one example test per row asserting target state, and a table-driven test that every other `(state, event)` pair throws `IllegalTransitionException`. (R6.1)
- [x] 5.2 Test then implement `PayoutPlanner` for every row in §6.3 with exact payouts: WaybillSafe release 14,775,000 + 500,000 + 225,000; returned-refunded 500,000 + 14,500,000; not-returned 14,775,000 + 225,000; cancel/expire refund 15,500,000; InputRun reject-return refund 17,700,000. (R6.3, R6.4, R4.8)
- [x] 5.3 Test then implement `Escrow::apply` steps 1–7: deal-row lock, role check, event idempotency keys (replay of dispatch/arrive/release returns the stored result), plan execution, state/deadline update, `escrow_events` row. (R6.7, R6.9)
- [x] 5.4 Test then implement deadline rules per state (funded 24h, dispatched 72h, rejected_in_return_transit 72h, return_at_origin 48h, disputed none) with configurable durations. (R6.1, R6.6)
- [x] 5.5 Test then implement blocked-payment handling (§6.2 step 8): `WardenTamperException` rolls back, then a second transaction applies `payment_blocked` (freeze remaining, state disputed, deadline null); the caller still receives the exception. Property P9 (first cases: any tamper in any money-holding state ends in dispute, zero rows, repeated sweeps change nothing). (R6.8, R11.8)
- [x] 5.6 Test then implement the resolver: input `{buyer, seller, carrier, platform, confirm_new_account[]}`, exact-sum rule with 1-kobo-off refused, non-integer refused, `Resolver` profile skipping payload-hash and live conditions but keeping the fingerprint check with per-party confirmation, buyer refund to the paying account, evidence (old/new fingerprints, confirmations) written to the resolve event. (R8.1–R8.6, §5.3)
- [x] 5.7 Property P4 (resolver sum rule) and extend P9: a resolver payout to a payee whose account changed is refused without confirmation and succeeds with it. (R8.3, R8.6, R11.4, R11.8)
- [x] 5.8 Property P1 full: random sequences of fund/dispatch/arrive/release/reject/return/expire/dispute/resolve/cancel with random clock advances; assert conservation, `remaining = available + frozen`, and hold 0 for every terminal deal. (R4.5, R6.6, R11.1)

## 6. Codes, SMS, clock, sweeper (§6.5, §6.6, §7)

- [x] 6.1 Test then implement `Clock`, `WorkspaceClock` (offset), `FakeClock`; add an arch test forbidding `now()`/`Carbon::now()` in `src/Escrow`, `src/Warden`, `src/Kobo`. (R9.1)
- [x] 6.2 Test then implement `Workspace::advance(24|48|72)` affecting only that workspace's clock. (R9.4)
- [x] 6.3 Test then implement `CodeIssuer` and `CodeEntry`: two distinct 4-digit codes, HMAC at rest, plaintext only in the one response, reissue revokes old pair, single use, invalid outside `arrived`, five failures lock for 15 minutes, correct entry resets. Property P8. (R7.1–R7.4)
- [x] 6.4 Test then implement `SimulatedSmsGateway`, `sms_queued_at`, delivery when the buyer opens the drawer or when the sweeper sees `queued_at + 60s`, `sms_delivered_at = queued_at + 60s`, and the 48h pickup deadline starting at `sms_delivered_at`. (R6.2, R16.4)
- [x] 6.5 Test then implement `DeadlineSweeper` (`warden:sweep`, scheduled every minute): applies due system events with key `sweep:{deal}:{state}:{deadline}`, expires drafts, delivers SMS; never retries a blocked payout. (R5.7, R9.2) **Schedule superseded by R27 (task 16B.2): hourly, not every minute; sweep-on-read added in 16B.1.**
- [x] 6.6 Property P6: sweep once, N times, and from several concurrent workers gives identical ledger state, each transition once. Extended by 16B.1 with sweep-on-read callers (a request's `sweepDeals`, a person's event that sweeps first) racing the hourly sweep. (R9.3, R11.7, R27.7)
- [x] 6.7 Concurrency test P5 in `tests/Concurrency`: spawn separate PHP processes with a start gate for release/release and release/reject on real Postgres; exactly one outcome and one refusal. (R6.7, R11.5)

## 7. Processor webhooks (§8)

- [x] 7.1 Test then implement `POST /webhooks/sandbox`: HMAC signature check (401 on bad signature), `webhook_events` dedup, reconcile-only behaviour (never places a hold), `unmatched` flag for a charge with no approval. Test: first notification after approval and a duplicate both leave the ledger unchanged. (R10.2, R10.3)

## 8. Workspaces, tenancy and judge sign-up (package, §12)

Sign-up and workspaces live once in the package (`src/Workspace`), mounted by both apps; the apps supply only config values and layout.

- [x] 8.1 Implement `Workspace` model, global `WorkspaceScope` on all workspace-owned models, and the owner workspace. (R16.1)
- [x] 8.2 Feature test: two workspaces with deals and clocks; neither can read, act on, or advance the other's data (404 on the other's token). (R16.1, R9.4)
- [x] 8.3 Test then implement `JudgeSignup` and judge sign-in in the package: shared access code (`hash_equals`), name + password, no email, case-insensitive unique name, throttling by IP and name, `JUDGE_ACCESS_UNTIL` (default `2027-01-30T00:00:00Z`, real clock), `JUDGE_MAX_ACCOUNTS` (default 40), per-judge limits, each signup creates a workspace with a seeded sample deal, judges cannot change config. Package routes and views are published to and mounted by both apps. (R16.8–R16.11)
- [x] 8.4 Add the owner artisan command (`warden:owner`) and owner workspace. (R16.1)
- [x] 8.5 Add an arch test that fails if an app defines its own signup, workspace or auth-code logic. (R12.2)

## 9. Boundary tests and MCP (§9, §13)

- [x] 9.1 Add Pest arch tests: no app words in `packages/`, no float money types, apps never use `Kobo\Models` or write ledger tables, no app imports the other. (R3.1, R12.2)
- [x] 9.2 Test then implement the read-only MCP server (`warden:mcp`, stdio): `get_deal_state`, `get_ledger_tape`, workspace-scoped, Postgres role `wk_mcp` with `default_transaction_read_only = on`; test that any write attempt through the role fails and no write tool is registered. Add `.kiro/settings/mcp.json`. (R13.3) The server is rebuilt on the MCP kit in 9B.11; the tests of this task stay and must stay green.

## 9A. Shared UI package (after group 9, before groups 10 and 11)

Everything here lives in `packages/warden-kobo/`. Both apps' screens use these helpers and components, so it comes first.

- [x] 9A.1 Test then implement the token contract and the boundary tests: add `packages/warden-kobo/tests/Arch/NoLookInPackageTest.php` that fails on any hex colour, `rgb(`, `hsl(`, CSS named colour, `font-family:` literal or `@font-face` in `packages/warden-kobo/resources/`; add a `ThemeContract` listing the required `--wk-*` tokens (§18.1) and a test helper that an app's `theme.css` defines every one; add a helper that fails if two apps' brand, accent, heading or body font tokens are equal (neutral, status and mono exempt). Prove red by adding a hex colour to a package view fixture, then remove it. (R19.2, §18.1)
- [x] 9A.2 Test then implement `NairaFormatter::forRole()` (whole naira when the kobo part is zero, otherwise two decimals, never rounded) and `forLedger()`; cases include 15,500,000 → `₦155,000`, 225,002 → `₦2,250.02`, 1 → `₦0.01`. Add the view lint test that fails when a role-screen view calls `forLedger()` or prints a raw `*_minor` value. (R19.6, §18.3)
- [x] 9A.3 Test then implement `NairaInput::parse()`: accepts `"147750"`, `"₦147,750.00"`, `" 147750.5 "`; refuses `"1,47,750"`, `"147750.505"`, `"1e5"`, `"-5"`, `".5"`, `"5."`, empty, and `"99999999999999999999"` (refused as "amount too large" before any conversion, never capped); property test over random valid and invalid strings that an accepted result equals the string-derived integer kobo. Add an arch check that `NairaInput.php` alone contains none of `float`, `floatval` and `round`. (R19.6a, R4.1, §18.3)
- [x] 9A.4 Test then implement `Fx::usdLine()` (`intdiv($kobo + 700, 1400)` cents; 14,775,000 → `$105.54`) and the session-held display toggle read by `<x-wk::money>`: naira stays the main figure, the USD line is secondary with the label "Fixed display rate: ₦1,400 = $1", display only. It is always on in the console; on role screens it is a SHOULD (R19.6b). (R19.6b, R16.7, §18.3)
- [x] 9A.5 Test then implement `Canonical::shortHash()` (first 8 and last 8 hex characters, each in groups of four, joined by an ellipsis; throws on anything that is not 64 hex characters) and `<x-wk::fingerprint>` with the visible label "Deal fingerprint" and a spelled-out screen-reader label. Test that it equals the corresponding characters of the hash printed by `<x-wk::warden-inspector>`. (R19.4, §18.4)
- [x] 9A.6 Test then implement the planner projections: refactor so the 6.3 planner functions take a plan input of payload plus remaining hold; add `PayoutPlanner::projectDraft(array $payload, string $outcome)`, `PayoutPlanner::project(Deal, string $outcome)` (calls `projectDraft`) and `Warden::previewPayload(array $input)` (same fee and total calculation as `Warden::draft`, stores nothing). Tests: `previewPayload` for item 15,000,000 and carrier fee 500,000 gives total 15,500,000, fee 225,000; `projectDraft(…, 'release')` gives seller 14,775,000, carrier 500,000, platform 225,000; the projection for an existing deal equals the plan `Escrow::apply` then posts for the same outcome. Existing 5.2 tests stay green. (R19.6, §18.5)
- [x] 9A.7 Test then implement `PlainWords::for()` and `<x-wk::breakdown>` with a neutral fixture language file, plus the consistency test of §18.5 parameterised by language file: every row of 6.3 (both reference deals and the ₦150,001 odd-kobo case) × every viewer role, sentences and breakdown rows both checked against the plan's legs. Mutation proof: change the carrier fee in the planner and the rounding in the formatter, see the test go red, restore. Document the helper so each app runs it against its own `lang/en/outcomes.php` (10A.2, 11A.2). (R19.6, §18.5)
- [x] 9A.8 Test then implement `<x-wk::icon>` plus the sprite builder script `bin/build-sprite` (Lucide, ISC licence file kept in the repo) that writes an app's `partials/icons.blade.php` from a list of names; tests: every icon name used in package and app views exists in that app's sprite, and no emoji code point appears in views or language files. Implement `<x-wk::status-chip>` (icon and text label always together; kinds `paid`, `blocked`, `release`, `reject`, `waiting`, `done`) and the best-effort lint that flags a status colour token used without a chip or adjacent label. (R19.7, R19.11, §18.2, §18.8)
- [x] 9A.9 Test then implement `<x-wk::code-card>` (digit cells, group `aria-label="Release code: 4, 8, 1, 3"`, digits `aria-hidden`, label text plus icon for Release versus Reject), `<x-wk::countdown>` (`role="timer"`, text updates once a minute, not `aria-live`), `<x-wk::next-step>` with the `NextStep` interface, and `<x-wk::deal-timeline>`, `<x-wk::ledger-tape>`, `<x-wk::warden-inspector>`. View tests check the accessible names and that nothing in these views contains a look value (the 9A.1 test stays green). (R19.5, R19.8, R19.11, §18.6, §18.7)
- [x] 9A.10 Test then implement the code-reveal mechanics in the package: the `reveal` action issues the pair (6.5) and calls `dispatch('codes-revealed', …)` without storing plaintext in any Livewire property; test that the component snapshot and a second render never contain the plaintext, that a reload offers only "Get new codes", and that "Get new codes" revokes the old pair (old codes refused, 7.3) and dispatches again. Add the console's `ConsoleState` event: after each refresh it dispatches `deal-state-changed` only when the state differs from the previous render; test with a state change and without. Add the `wkCodes` Alpine store (in memory only, no `localStorage` or `sessionStorage`; cleared on a state other than `arrived`; replaced on reissue). (R19.5, R7.4, §18.6)
- [x] 9A.11 Test then implement the shared checks as reusable helpers for the apps: `AssertNoThirdPartyFonts` (rendered HTML and built CSS contain no third-party font host), `AssertThemeContrast` (parses `theme.css` and checks WCAG 2.2 AA ratios for the token pairs in §18.8, with WaybillSafe's yellow checked as a fill under black text only), and the Playwright helper `axeAndKeyboardPass(page)`. Test the helpers with a passing and a failing theme fixture. (R19.9, R19.11, §18.2, §18.8)
- [x] 9A.12 Add a test that every package screen-level component implements `NextStep`, and a feature test over every state in 6.1 × every role asserting either a next step with a deadline or an explicit "nothing needed from you". (R19.8, §18.7)

## 9B. MCP kit (after 9A, before groups 10 and 11)

Everything here lives in `packages/warden-kobo/` (kit, queries, migrations, tests) except 9B.12.

- [x] 9B.1 Check the current stable `laravel/mcp`, `laravel/sanctum` and `nikic/php-parser` (dev) and the Postgres MCP options; install them at exact versions (R2.4) and record them in the README. Set `sanctum.stateful` to empty. Publish the Sanctum `personal_access_tokens` migration. The `mcp_calls` table, the `warden_drafts` MCP columns and `naive_wallets.label` (§19.15) are not part of this task; they are added in 9B.2, as recorded in `docs/spec-issues.md` (3.1 Migrations). The `migration-check` hook must pass. Add `routes/ai.php` publishing to both apps. (R20.3, R20.13)
- [x] 9B.2 Guards first. (a) Review and adopt the drafted `mcp-draft-only` hook (`.kiro/hooks/mcp-draft-only.json` and `scripts/mcp-draft-only.php`), its violating fixture `ApproveOrderTool.php` (calls `Warden::approve`) and compliant fixture `ExplainOrderTool.php`, and confirm `tests/run.php` from 1.9 asserts block and allow for it; keep a log of real blocks for the write-up. (b) Write `McpDraftOnlyTest` (the Pest arch rule of §19.10) and the AST test over `src/Mcp/**`, the apps' `app/Mcp/**` and `app/Agent/**`, `DraftGateway.php` (exactly `{draft, previewPayload, cancelDraft}`), with the violating fixture proving the scan reports a hit. (c) Write `McpRegistry` and `McpRegisteredToolsTest` (§19.10c), including the deliberately bad fake server that must make it fail. Prove (a) and (c) red by adding `Warden::execute` to a scratch tool, then restore. (d) Add the migrations of §19.15 that 3.1 left out: `mcp_calls` (with the append-only trigger of 3.2 and a test that an UPDATE and a DELETE raise), the `warden_drafts` columns (`ref` unique per workspace, `origin`, `origin_label`, `origin_token_id`) and `naive_wallets.label`; the `migration-check` hook must pass. (R20.4, R12.5, R12.4, R20.16)
- [x] 9B.3 Test then implement `Warden::cancelDraft` (§19.5): cancels an open draft, writes the `reject_draft` escrow event and no ledger row; refuses an approved, cancelled or expired draft (`DraftNotOpenException`); amend `Warden::approve` to refuse cancelled and expired drafts. Add the concurrency test in `tests/Concurrency` (separate PHP processes, start gate): approve versus cancel on the same draft always gives exactly one winner and one clear refusal, and when the draft is cancelled no hold exists. (R20.1, R5.2, R6.7)
- [x] 9B.4 Test then implement the draft metadata and limits: `Warden::draft` takes a `DraftOrigin` and writes `ref`, `origin`, `origin_label` (control characters stripped, 80 characters), `origin_token_id` without touching `payload` or `payload_hash` (test: the same input from `app` and from `mcp` gives the same hash); `DraftLimit::assertRoom` (open drafts across all origins, default 10, counted with the workspace clock); `DraftGateway` with exactly `draft`, `preview`, `cancel`. Test that `CreateDeal` and the InputRun chat flow also call `DraftLimit`. (R20.14, R20.18)
- [x] 9B.5 Test then implement the kit base: `GuardedServer`, `GuardedTool` (final `handle()`, `invoke()`), `ReadTool`, `DraftTool`, `ToolContext`, `StrictInput`, `JsonNaira` (§19.2, §19.4). Tests: an extra field is refused with its name before any collaborator is called; a JSON float is refused with the "send it as text" message, an integer and a string are accepted, `"1e5"`, `"-5"` and a 16-digit amount are refused; a `ReadTool` is given no `DraftGateway`; the advertised schema has `additionalProperties: false`; annotations are present (`ReadTool` read-only; `DraftTool` not read-only, not destructive, not open-world); `invoke()` and `handle()` give the same result for the same input. (R20.5, R20.6, R20.7)
- [x] 9B.6 Test then implement the transport pipeline and tokens (§19.6): `RequireHttps`, `LimitBodySize`, `BearerOnly`, `RequireAbility`, `NoCors`, `WorkspaceFromToken`, the `wk-mcp` rate limiter, `ConnectionTokens::issue/regenerate/revoke` (ability per app, `expiresAt = JUDGE_ACCESS_UNTIL`, owner tokens 30 days). Also write `McpHttpClient` (a minimal real MCP client over HTTP: `initialize`, `tools/list`, `tools/call`, `resources/read`, `prompts/get`) used by every end-to-end test. Tests, over real HTTP (the dev server with workers, as in 13.3): a token from workspace A cannot see or draft in workspace B and gets "not found"; revoked, expired and missing tokens are refused; a cookie-only request and a token in the URL are refused; plain HTTP is refused in production mode; an `OPTIONS` request and a normal response carry no `Access-Control-Allow-*` header; the 61st call in a minute and an oversized body are refused; regenerating revokes the old token at once. (R20.13, R20.14, R20.15)
- [x] 9B.7 Test then implement `McpAudit` and `Redactor` (§19.6): a row for every tool call, resource read and prompt fetch, written in a `finally` so refused and crashed calls are recorded; key-based redaction (`code`, `token`, `authorization`, `secret`, `password`, `pin`), deal-link tokens cut to their last 4 characters, result truncated to 4 KB; pre-tool refusals go to the application log without a body. Tests: a canary Release Code, Reject Code, bearer token and deal-link token planted in arguments and in a fake tool's result never appear in an audit row or in the application log; refused calls have rows; the log shows the client label. (R20.8, R20.16, R7.4)
- [x] 9B.8 Test then implement `LedgerVerifier` and the `verify_ledger` tool (§19.8): the six checks, the plain-words note on a failure, "No money has moved" for a draft. Tests: an independent raw-SQL oracle agrees with the verifier on a seeded deal after each step of the P1 random sequences (call it from P1 too); a fixture with an unbalanced posting (triggers disabled inside a rolled-back transaction) and a fixture with the stored hold off by 1 kobo are each reported with the failing check and amount; output carries naira and kobo; another workspace's deal is "not found". Prove red by mutating one check, then restore. (R20.9, R20.8)
- [x] 9B.9 Test then implement the shared words and status code: extract `NextStepResolver` from the 18.7 components and make the components delegate to it (the 9A.12 test stays green); add the `not_returned` outcome to `PayoutPlanner::projectDraft` and `project` (carrier outbound fee, then seller and platform shares from the frozen hold, §6.3 `return_expired`); add the "nothing" sentence keys to `PlainWords` and the neutral fixture language file; write `OutcomeExplainer` (§19.7, sentences plus structured naira strings, no kobo) and `DealStatusQuery`. Extend the PlainWords consistency test of 9A.7 with the explainer output as a third surface (every outcome × viewer role × both reference deals × the ₦150,001 case), with the same mutation proof (change the carrier fee and the rounding, see red, restore). (R20.10, R19.6)
- [x] 9B.10 Test then implement `DealRules::build` and the resource wrapper (§19.7): walks the `TransitionTable`, the configured durations and `projectDraft` over an app's `escrow.sample`. Drift tests: every `TransitionTable` row appears in the text; changing a configured duration changes the text; changing the fee changes the payout lines. (R20.11)
- [x] 9B.11 Rebuild the stdio server of 9.2 on the kit: `get_deal_state` and `get_ledger_tape` become `ReadTool`s over `DealStatusQuery` and `LedgerTapeQuery`, still on the `wk_mcp` read-only role, workspace passed at startup, audited (`origin = stdio`), registered in `McpRegistry`. The tests of 9.2 stay green, plus the registered-tools test and a test that a write attempt through the role still fails. (R20.12, R13.3, R13.4)
- [x] 9B.12 Write `.kiro/settings/mcp.json` with `laravel-boost` (command `php waybill-safe/artisan boost:mcp`; the apps are below the repo root, not at it), `postgres-readonly` (the `wk_mcp` role through `${WK_MCP_DATABASE_URL}`; the server package is chosen and its read-only mode confirmed against its current documentation), `playwright` and `warden` (stdio, command `php waybill-safe/artisan warden:mcp`; the `warden:mcp` command arrives with task 9.2, so the entry is added now and works once 9.2 lands); write `.kiro/steering/mcp.md` (§19.14). Test: a script parses `mcp.json` and fails on any value that is not a command, a flag or `${ENV}`, and on any string that looks like a credential. Use `mcp.json` in this repo for the next tasks (Boost for schema questions, Playwright for the screenshots of 10A/11A). (R20.22)

## 10. App A: WaybillSafe (§10)

- [x] 10.1 Add `config/roles.php` (labels from R3.2), `config/escrow.php` (150 bps, return fee = carrier fee), the app's `PayoutAccountResolver`, and a `RoleLabel` helper used by all views. (R3.2, R3.3, R14.6)
- [x] 10A.1 Add `resources/css/theme.css` with the "waybill" tokens from §18.1 and `docs/ui/screens.md` (copy the token names and values from the `:root` block of `docs/ui/mocks/waybill-safe.html`, light theme only; Barlow Condensed headings, Barlow body, IBM Plex Mono for amounts, serials and codes, 12px corners and 1px rules, no cream or beige), self-hosted Latin WOFF2 (OFL) under `public/fonts/`, the icon sprite via `bin/build-sprite`, the app layout with the sandbox footer (R17.1) and the `font-src 'self'` header only (no `style-src` or `script-src`, §18.2). Run `AssertThemeContrast` and `AssertNoThirdPartyFonts`; where a mock colour fails AA choose a darker value, record it in `docs/ui/shots/REVIEW.md` for the owner to see at the gate, and update the mock to match. Check that no request leaves the app's own host (Playwright network log). (R19.2, R19.7, R19.9, R19.11)
- [x] 10A.2 Add `lang/en/outcomes.php` and `lang/en/next.php` for WaybillSafe (neutral role keys, role labels via `RoleLabel`) and run the 9A.7 consistency test and the 9A.12 test against them. (R19.6, R19.8)
- [x] 10.2 Feature tests then Livewire `CreateDeal`: vendor creates a draft and the `/d/{token}` link (unguessable token). (R14.1) Build the screen to its mock (`docs/ui/mocks/`, `docs/ui/screens.md`) with the 9A components and the app theme (10A.1/10A.2, 11A.1/11A.2); do not build a plain version first. The matching 10A/11A task finishes it and takes the screenshots. `CreateDeal` builds the draft through an app service `DealDrafting::draft(array $input, DraftOrigin $origin)` (and `quote(array $input)` through `Warden::previewPayload`) rather than calling `Warden` itself, so the vendor's AI (10B.1) uses the same code as the form. Test: the same input through the form and through `DealDrafting` gives the same payload hash. (R20.19)
- [x] 10.3 `DealApproval`: shows exact payload and hash, approving funds 15,500,000; a payload changed before approval is refused. (R14.2, R5.2) Build the screen to its mock (`docs/ui/mocks/`, `docs/ui/screens.md`) with the 9A components and the app theme (10A.1/10A.2, 11A.1/11A.2); do not build a plain version first. The matching 10A/11A task finishes it and takes the screenshots.
- [x] 10.4 `DispatchProof` with the fixed label text and photo upload validation (JPEG/PNG, 5 MB, private disk, signed route). (R14.3) Build the screen to its mock (`docs/ui/mocks/`, `docs/ui/screens.md`) with the 9A components and the app theme (10A.1/10A.2, 11A.1/11A.2); do not build a plain version first. The matching 10A/11A task finishes it and takes the screenshots.
- [x] 10.5 `ArrivalPanel`, `CodeReveal` (shown once), `CodeEntry`; release and reject paths. (R14.4, R7) Build the screen to its mock (`docs/ui/mocks/`, `docs/ui/screens.md`) with the 9A components and the app theme (10A.1/10A.2, 11A.1/11A.2); do not build a plain version first. The matching 10A/11A task finishes it and takes the screenshots.
- [x] 10.6a SPIKE, the first deploy task, before any code change for the AWS target (design 16): in a throwaway Laravel app outside the three projects (same pinned PHP, Laravel, Livewire and `laravel/mcp` versions; not committed), deploy one Bref 3 function (`php-84-fpm`) behind a Lambda Function URL (`AuthType NONE`, no OAC) behind CloudFront (HTTPS-only viewer policy, origin request policy without `Host`, static `X-Forwarded-Host` origin header, origin response timeout 60 s). It serves a Laravel `GET` route, a form `POST` with CSRF, a Livewire-style `POST` (a component action), a signed route, and a Laravel MCP web route (`Mcp::web`) with a Sanctum-style bearer token. Prove: plain HTTP is refused with 403 (not redirected); `/mcp` answers `initialize` and `tools/list` and carries no `Access-Control-Allow-*` header on `OPTIONS` or `POST`; the signed URL validates through CloudFront; a 25 s request completes; two simultaneous requests overlap. Record the account's Lambda concurrency and any quota found (design 16.8, item 9) and every result in `docs/spec-issues.md` and the README notes. Also check whether Serverless Lift's `server-side-website` can use a Lambda Function URL as its origin or is tied to API Gateway HTTP (30 s limit); if it cannot, the CloudFront distribution is written by hand and only Lift `storage` and `queue` are used (design 16.1, open question 11). Record Aurora's `max_connections` at the minimum capacity for the concurrency caps of 16.3. If the MCP route fails behind CloudFront, record why and fall back to an API Gateway HTTP API for MCP only (design 19.15), then repeat the MCP checks on that address. (R18.1, R20.15)
- [x] 10.6b `serverless.yml` for each app, deployable with Bref Cloud (`bref deploy`) or the open-source Serverless CLI (`osls`, pinned 3.81.0) unchanged except the `bref:` block (amended 17 Nov 2026 after spike 10.6a): the web function (`php-84-fpm`, timeout 60 s, Function URL); the `php-84-console` function on one EventBridge rule at minute 0 of every hour (`cron(0 * * * ? *)`, the same minute in both apps) running `warden:sweep` (R28.6), used for migrations, `warden:live`, `warden:staff` and the owner commands; the SQS queue and its Bref worker (Lift `queue`); the private files bucket (Lift `storage`: Block Public Access, CORS from the CloudFront address only, lifecycle expiring `livewire-tmp/` after 1 day); and, written by hand because Lift's `server-side-website` cannot use a Function URL, the assets bucket with an origin access control, a CloudFront Function setting `X-Forwarded-Host` from the viewer `Host`, and the distribution (Function URL origin, HTTPS-only viewer policy, origin response timeout 60 s, caching disabled and origin request policy `AllViewerExceptHostHeader` for PHP, `PriceClass_100`, `/build/*`, `/fonts/*`, `/css/*`, `/js/*`, `/favicon.ico` and `/robots.txt` to the assets bucket). The IAM role holds SSM `GetParameters` on the app's own path, the Lift bucket and queue permissions and (InputRun) `bedrock:InvokeModel` on the Nova 2 Lite inference profile and its foundation models only. Minimum cost: no VPC, no NAT, no RDS Proxy, **reserved concurrency web 20, queue worker 2, console 2 and no provisioned concurrency** (amended 18 Nov 2026: while the account quota was 10 nothing could be reserved; the quota is now 1000, so the caps of design 16.3 apply: 2 x 24 = 48 connections, under Aurora's 411), log retention 14 days. `bref/bref` 3.0.16, `bref/laravel-bridge` 3.1.8, `bref/secrets-loader` 1.3.0, `aws/aws-sdk-php` 3.403.6 and `league/flysystem-aws-s3-v3` 3.35.3 in each app's `composer.json`; `osls` 3.81.0 and `serverless-lift` 1.38.0 in each app's `package.json`; versions recorded in the README. Test: `WardenKobo\Deploy\ServerlessLint` (package tests with a violating fixture for each rule) and each app's `tests/Feature/Deploy/ServerlessConfigTest.php` fail on a literal secret, a viewer protocol policy other than `https-only`, a missing lifecycle rule, a reserved concurrency other than exactly web 20, worker 2, console 2, any provisioned concurrency, any RDS Proxy, VPC or NAT, any schedule more often than hourly, log retention over 14 days and an IAM statement on `*`; `bin/deploy --render` builds, renders the CloudFormation with `osls package` against fake credentials (no AWS call) and lints the rendered template. (R18.1, R20.15, R2.4, R28.1, R28.2, R28.6)
- [x] 10.6c Files on S3, both apps (design 10, 16.4): red first. `WardenKobo\Files\ProofDisk` (disk from `warden-kobo.files.proofs_disk`, env `PROOFS_DISK`, `local` by default) stores `DispatchProof` and `MillDispatch` photos and `ProofPhotoController` answers through it: streamed from a local disk, a 302 to a presigned URL of at most 5 minutes on S3, after the signed-route and workspace checks, which are unchanged. Tests with `Storage::fake('s3')` per app and for the package; each app's `config/livewire.php` sets Livewire's temporary uploads to `LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK` (s3 on the deploy, presigned direct upload) with the `max:5120` rule and the `livewire-tmp` directory; the JPEG/PNG and 5 MB rules stay; no file input has `multiple` (a view lint). Local and tests keep the `local` disk by configuration. The "no request leaves the app's host" rule allows only the app's own address and its own S3 bucket (R28.3, R28.4); no browser test of that rule exists yet (15.1). (R14.3, R19.9)
- [x] 10.6d Aurora resume handling, both apps (design 16.2, R18.5): red first. `WardenKobo\Database\ResumeAwarePostgresConnector` (bound as `db.connector.pgsql` by the package) puts `connect_timeout` in the DSN and retries once, with the shorter `resume_retry_timeout`, on a resume-shaped error (`ResumeError`); a bad password, a missing database and a second failure surface at once. Tests use a connector double that fails once on real PostgreSQL; each app's `pgsql` config reads `DB_SSLMODE` (`require` on the deploy), `DB_CONNECT_TIMEOUT` (30) and `DB_RESUME_RETRY_TIMEOUT` (20). `<x-wk::waking-up target="…">` (`wire:loading.delay.longest`, `role="status"`) sits on approve, dispatch, code entry, resolver submit, the agent's send and Break It; view tests per app and a Playwright check per app (`e2e/waking-*.spec.ts`: a delayed Livewire update shows the line, then it goes). Measure the real resume time at 10.6 and adjust `DB_RESUME_RETRY_TIMEOUT` if design 16.8 item 4 says so. Direct connections, no RDS Proxy. (R18.5, R28.1)
- [x] 10.6e Logging and build-time caches, both apps (design 16.1): `LOG_CHANNEL=stderr` in the deploy environment; `bin/build-lambda` runs `route:cache`, `event:cache` and `view:cache` at build time (views compile into `bootstrap/cache/views` with `view.relative_hash` on and `view.check_cache_timestamps` off, from each app's `config/view.php`). `config:cache` is NOT a build step (amended 17 Nov 2026): it would bake the build's environment in, and the real values exist only at runtime. Tests (`DeployEnvironmentTest`, each app) boot the app with the environment of its `serverless.yml` in a fresh process and run the four cache commands without error; `NoRuntimeWritesTest` (and the package's own) fails on any direct file write in `app/`, `routes/`, `bootstrap/app.php` and the package `src/` (`WardenKobo\Testing\WriteScan`). (R18.1)
- [x] 10.6f Secrets and the judge access code, both apps (R28.2, R28.5, R28.7): `bin/deploy` reads every `bref-ssm:` reference in `serverless.yml` (`SecretsProvisioner`) and creates the missing ones as SSM SecureStrings, never overwriting (`AwsSsmStore`, value through a private temp file, never on a command line): `APP_KEY`, `JUDGE_ACCESS_CODE` (10 characters from an alphabet without look-alikes), `DB_PASSWORD` (40 letters and digits) and the sample staff passwords (same generator), prints each new value once to the terminal and nothing to a file or log. The staff passwords are variables of the console function only; `php artisan warden:staff` (`StaffCommand`, driven by each app's `config/warden-kobo.php`) creates the accounts and grants through `warden:member` and `warden:grant`, never prints or changes a password and changes nothing on a second run. Tests: `SecretsTest` (generator length and alphabet, creates once, second run changes nothing and reveals nothing), `StaffCommandTest`, and the lint test that fails on a literal secret or a missing `bref-ssm:` reference. The owner runs `bin/deploy`; the agent asks the owner when this step is ready. (R28.5, R28.7)
- [x] 10.6g Bref bridge settings, both apps (R28.2): `bref/laravel-bridge` exact, `SESSION_DRIVER=database` and `CACHE_STORE=database` in the deploy environment, the bridge's own `/signed-upload-url` route switched off (`config/bref.php`), an https `APP_URL` forces the root URL and scheme (`WardenKobo\Http\ForceAppUrl`), `aws/aws-sdk-php` trimmed by its Composer script to S3 and SQS (InputRun: and BedrockRuntime), migrations, `warden:live` and `warden:staff` run from the console function by `bin/deploy`. Tests: the cached config resolves the session driver to `database`; the installed SDK holds only those services; and, with `WK_DEPLOY_BUILD=1`, `bin/build-lambda` plus `osls package` give a zip under 50 MB (about 13.5 MB) and 250 MB unzipped with no tests, `.env` or dev packages, and a rendered template that passes `ServerlessLint::checkTemplate`. (R28.2)
- [x] 10.6 First deploy of WaybillSafe on AWS serverless (design 16), with the `serverless.yml` of 10.6b: create the shared Aurora PostgreSQL Serverless v2 cluster (minimum 0 ACU, auto-pause after 5 minutes, Aurora PostgreSQL 17, public, security group open on 5432, `rds.force_ssl = 1`, automated backups with at least 7 days' retention), the `waybill_safe` database and its own user with a long random password in the Lambda environment; set the judge access code (generated by 10.6f), `JUDGE_ACCESS_UNTIL`, cap 40; run migrations and `warden:live` from the console function; check sign-up, phone verification through the inbox and a two-browser vendor and buyer deal on the live workspace. Verify on the CloudFront URL: judge sign-up works; one deal goes create, approve, dispatch (with a photo uploaded straight to S3, then viewed), arrive, release end to end; two simultaneous requests are served in parallel (Lambda concurrency; Break It's double release overlaps); the SQS worker runs a job; the hourly rule fires `warden:sweep` and a deadline that passed with no visitor is applied on the next page load (sweep-on-read); after more than 5 idle minutes the cluster is paused and the first request succeeds, showing the waking-up state; plain HTTP is refused with 403; backup is Aurora's automated backups (no separate job). Record the Region, the Aurora version and any problems in the README notes. (R18.1, R18.5, R16.8–R16.10) The deploy recipe also carries what 10B.7 needs (the `mcp` routes, the Sanctum tables, HTTPS-only enforcement, `MCP_SELF_URL` set to the CloudFront URL); the live MCP check itself is 10B.7, because the endpoint does not exist yet when this first deploy happens. (R20.15)
- [x] 10.7 `OriginReturn`, `SellerCollection`, `ResolverPanel` (including per-party account confirmation and tamper evidence), dispute flow. (R6, R8) Build the screen to its mock (`docs/ui/mocks/`, `docs/ui/screens.md`) with the 9A components and the app theme (10A.1/10A.2, 11A.1/11A.2); do not build a plain version first. The matching 10A/11A task finishes it and takes the screenshots.
- [x] 10.8 Return-fee rule as one Blade partial used on the deal page and by a README build step; test the text is verbatim. (R14.5)
- [x] 10.9 End-to-end feature test of every path in R6.1 through the HTTP layer, with the reference amounts. The `completed_auto_released` path asserts that the buyer's outcome page (B5) shows "The parcel stays at the destination park at your risk". (R6.5)

## 10A. WaybillSafe look and screens

Order: 10A.1 and 10A.2 go right after task 10.1 and before 10.2, so tasks 10.2–10.7 build each screen to the mock the first time. 10A.3–10A.6 then finish those screens to the mock and take the screenshots. 10A.7 is the UI gate, after 10.9; the console is done in 12A.

- [x] 10A.3 Finish the vendor screens V1–V5 to the mocks: V1 shows the live breakdown and the "you receive ₦147,750" line from `projectDraft(previewPayload(input), 'release')`; V2 share link with WhatsApp button and preview text; V3 timeline with next step and deadline; V4 dispatch proof with the fixed label; V5 returned parcel confirm or contest. Playwright at 390px and 360px; save the 390px screenshots and add the screens to `REVIEW.md` as waiting for owner review. (R19.1, R19.6, R19.8, R19.10)
- [x] 10A.4 Finish the buyer screens B1–B5: B1 shows the exact terms, the three-step "how the hold works", the deal fingerprint (`<x-wk::fingerprint>`), and "Pay ₦155,000 into hold"; B2 tracking with plain-word deadlines; B3 "open the carton first", Release and Reject code cards (shown once, "Get new codes" after a reload, countdown to auto-release, §18.6); B4 dispute reason and photo; B5 outcome in plain words (released, refunded ₦145,000, resolved); for `completed_auto_released` B5 shows "The parcel stays at the destination park at your risk" (R6.5). Playwright: the codes never reappear after a reload or a console refresh. Save screenshots and add to `REVIEW.md`. (R19.4, R19.5, R19.6, R19.10, R6.5)
- [x] 10A.5 Finish the driver, origin and resolver screens D1–D4, O1, R1: D3 keypad with "you're paid ₦5,000 whichever code they give", the lockout note and the hint "The buyer's codes are in the drawer bar"; R1 with naira inputs parsed by `NairaInput`, the remaining hold and live difference ("₦0.00 left to allocate"), submit disabled until the difference is zero, and per-payee account confirmation; the server still enforces the exact-sum rule on kobo. Tests include `"₦147,750.00"` typed into a payee field and an oversized value refused with a message. Save screenshots and add to `REVIEW.md`. (R19.6a, R19.8, R19.10)
- [x] 10A.6 Skin S1 (judge access) in the waybill look; 390px and 360px checks; save the screenshot and add to `REVIEW.md`. (R19.2, R16.12)
- [x] 10A.7 UI gate for WaybillSafe (after 10.9): run axe on every role screen (zero AA violations), a keyboard-only pass through every action, the 360px no-horizontal-scroll and 44px target checks, `AssertNoThirdPartyFonts`, and confirm status is never shown by colour alone on V3, B2, B5 and R1; if the USD line is built on role screens, check it on three of them. Then the owner reviews all WaybillSafe screenshots in `REVIEW.md` in one sitting; each rejected screen becomes a `-fix` task. The gate is done when every listed screen is approved, and this is the only owner sign-off for the app's screens. It also covers the new account screens of 17A.1 (landing, sign-up, sign-in, verify, profile, My deals, inbox, claim link, My drivers). (R19.10, R19.11) Include the MCP label line ("Drafted by your connected AI (…)") on B1 (10A.7) and F2 (11A.7); the screenshots are taken from a draft made by 10B.3/11B.3, and the owner reviews them in the same sitting (R19.1).

## 10B. WaybillSafe MCP (after 10.9, before the gate 10A.7)

Files under `waybill-safe/app/Mcp/`.

- [x] 10B.1 Test then implement `list_parks`, `quote_deal` and `draft_deal_link` (§19.11): strict fields, naira through `JsonNaira`, parks as an enum, payout accounts from the vendor profile and the route's carrier record (no account field exists). Tests: `quote_deal` for ₦150,000 + ₦5,000 returns buyer pays ₦155,000 and vendor receives ₦147,750 and writes no row in any table (counted before and after); `draft_deal_link` returns the link, the fingerprint equal to the first and last 8 characters of the stored hash, and produces the same hash as `DealDrafting` through the form; an extra `payout_account` field is refused by name; the open-draft cap applies. (R20.19, R20.5, R20.6)
- [x] 10B.2 Test then implement `share_message`, `cancel_deal_link`, `explain_deal`, `get_deal_status`, `list_my_deals` and register `verify_ledger` (§19.11). V2 (`ShareLink`) is changed to use the same `ShareMessage` builder; a test compares the V2 text with the tool output. Tests: cancel works on an open draft and is refused (with a clear message) on an approved deal, and cancel and approve race to exactly one outcome; `explain_deal` from the seller's side for release, reject-and-return and not-returned; status returns the `NextStep` for the seller and the blocked flag. (R20.19, R20.10)
- [x] 10B.3 Implement `WaybillSafeServer`, its route `/mcp/waybill-safe` with the §19.6 pipeline, the resources (vendor profile with a masked account and its payout-account fingerprint, deal rules) and the golden tool list. Run `McpRegisteredToolsTest` and the app's arch test for this server (red-first: the golden list is written before the server). Add the "Drafted by your connected AI (<client name>)" line to B1 and to the Warden inspector (lang key `origin.mcp`, label escaped); test that a client name of `<img src=x onerror=alert(1)>` renders as text. Take the 390px screenshot of B1 for a draft made through MCP and add it to `docs/ui/shots/REVIEW.md` as waiting for owner review. (R20.19, R20.18, R19.1)
- [x] 10B.4 Security tests for this server through the real HTTP client: token scoping A/B; revoked and expired refused; rate limit, draft cap and body cap; every tool and resource called on a deal in `arrived` with a planted canary Release and Reject Code never returns, logs or audits it; the audit row of `draft_deal_link` has the deal link cut to its last 4 characters; unknown fields refused on `quote_deal`, `draft_deal_link` and `cancel_deal_link`; fields such as `supplier_id` or `payout_account` refused by name. (R20.8, R20.13, R20.14, R20.16)
- [x] 10B.5 Plain-words tests for this server: the sentences of `quote_deal` and `explain_deal` match the planner's legs for the reference deal and for the ₦150,001 case (fee ₦2,250.02), through the consistency test with WaybillSafe's language file; mutation proof (change the fee rounding, see red, restore). (R20.19, R19.6)
- [x] 10B.6 End-to-end test with a real HTTP MCP client (`e2e/mcp-waybill-safe.spec.ts`, Playwright with `fetch` JSON-RPC, and `McpHttpClient` in Pest): connect with the judge token, `draft_deal_link`, open the link and approve in the UI as the buyer, swap the vendor's payout account (the testing-only artisan command available when `APP_ENV=testing`), run the release path; the payout is blocked, zero rows are written, the deal is `disputed_pending_resolution`, and `verify_ledger` still reports every check passing. (R20.19, R6.8)
- [x] 10B.7 Redeploy WaybillSafe with MCP and check it live with a real MCP client on the CloudFront URL (`MCP_SELF_URL` is that URL; or the API Gateway address if 10.6a fell back): HTTPS only, the judge's token, `list_parks`, `quote_deal`, `draft_deal_link`, `verify_ledger`, an unknown field refused, no CORS header, plain HTTP refused, token expiry equals `JUDGE_ACCESS_UNTIL`. Record any hosting problem in the README notes. (R20.15, R18.1)

## 11. App B: InputRun (§11)

- [x] 11.1 Add `config/roles.php`, `config/escrow.php` (0 bps), seeded "Sample Feed Mill Catalog" tables (suppliers with allowlist and payout fingerprints, catalog items) and the app's `PayoutAccountResolver`. (R3.2, R15.2, R17.4)
- [x] 11A.1 Add `resources/css/theme.css` with the "clean and quiet" tokens from §18.1 and `docs/ui/screens.md` (copy the token names and values from the `:root` block of `docs/ui/mocks/input-run.html`, light theme only; red for blocked and rejected only, Hanken Grotesk throughout, JetBrains Mono for amounts, codes and accounts, 12px corners, no cream or beige), self-hosted fonts (OFL, Latin subset), sprite, layout with the sandbox footer and "Sample Feed Mill Catalog" labels (R17.4), `font-src 'self'` only. Run `AssertThemeContrast` and `AssertNoThirdPartyFonts`, and the cross-app test that brand, accent, heading and body tokens differ from WaybillSafe's. Record any darkened mock colour in `REVIEW.md`. (R19.2, R19.7, R19.9, R19.11)
- [x] 11A.2 Add `lang/en/outcomes.php` and `lang/en/next.php` for InputRun and run the 9A.7 and 9A.12 tests against them (reference deal: 18,200,000 + 500,000, fee 0; reject-and-return refund 17,700,000). (R19.6, R19.8)
- [x] 11B.1 (right after 11.1, before 11.3) Test then implement the shared data and pricing: `farm_profiles` (limit default 19,000,000 kobo, farm gate) seeded per workspace, `delivery_options` (the reference supplier has `standard` at 500,000), `CatalogQuery`, and `OrderPricer` (lines, one supplier per order, delivery, total; refuses mixed suppliers, unknown items, quantities outside 1-1,000). Tests: 10 × ₦18,200 + ₦5,000 = ₦187,000 (10 × 1,820,000 kobo = 18,200,000, plus 500,000 delivery, total 18,700,000, the 6.4 reference hold); over the limit gives a plain-words refusal and creates nothing. If 11.1 already seeds an equivalent profile or options, reuse it. (R20.17)
- [x] 11.2 Test then implement `BudgetCapCondition` and `SupplierAllowlistCondition`; each re-reads live data and blocks via `WardenTamperException`. (R5.4)
- [x] 11.3 Implement `AgentClient` and the in-app agent's tools as kit tool classes (§19.9): `search_catalog`, `compare_offers` and `draft_order` as `ReadTool`/`DraftTool` subclasses in `input-run/app/Mcp/Tools/`, reading prices, suppliers and payout accounts from the catalog tables by ID through `OrderPricer` (11B.1) and drafting through `DraftGateway`; no approve or execute tool exists. The agent calls them with `$tool->invoke(ToolContext::forApp(...), $args)`. 11B.2 adds the remaining tools and gives the agent the full set. Test with a scripted client. (R15.1, R15.2, R15.7, R20.18) Build the screen to its mock (`docs/ui/mocks/`, `docs/ui/screens.md`) with the 9A components and the app theme (10A.1/10A.2, 11A.1/11A.2); do not build a plain version first. The matching 10A/11A task finishes it and takes the screenshots.
- [x] 11.4 Test then implement the no-key state ("No AI key is configured...", no fabricated output), the per-workspace rate limiter, and an app-wide daily call ceiling (config) so total spend is bounded however many judges sign up. (R15.5, R15.6)
- [x] 11.5 Prompt-injection test: catalog description with injected instructions plus a scripted client that obeys them; the draft keeps the real supplier, price and payout fingerprint; no tool can write a payout account. (R15.8) The same test runs again over MCP in 11B.4 (a scripted MCP client that obeys the injected instructions). (R15.8, R20)
- [x] 11.6 Farmer flow: request, draft, approve (₦187,000 hold), deliver, release/reject, same engine. Feature tests incl. post-approval supplier payout swap leading to tamper, dispute, and resolver confirmation. (R15.3, R15.4, R6.8) Build the screen to its mock (`docs/ui/mocks/`, `docs/ui/screens.md`) with the 9A components and the app theme (10A.1/10A.2, 11A.1/11A.2); do not build a plain version first. The matching 10A/11A task finishes it and takes the screenshots. The approve route is behind the `auth` session guard and CSRF; an unauthenticated visit to the approval link redirects to sign-in and returns to F2 afterwards. 11B.6 adds the bearer refusal and the agent-cannot-approve tests. (R20.25)
- [x] 11.6a Test then implement `App\Agent\BedrockConverseAgentClient` (design 11): it implements `AgentClient` and is bound in `AppServiceProvider` when `inputrun.agent.driver` is `bedrock`; `HttpAgentClient` and the switch stay for local development, tests and the Playwright mock agent. It calls the `bedrock-runtime` Converse API through `aws/aws-sdk-php` (added at an exact version in 10.6b) with the default credential chain (the Lambda IAM role live; no key), `AGENT_MODEL` (`us.amazon.nova-2-lite-v1:0`, from the Bedrock model card) and `AGENT_REGION`. Red first, with `Aws\MockHandler`: a tool-call round trip (chat-completions-style messages and tools mapped to `toolConfig.tools[].toolSpec`, a `toolUse` reply mapped back to `tool_calls` with the same id, the `toolResult` sent on the next call), a plain text reply, and `AccessDeniedException` (and an unset `AGENT_MODEL`) becoming `AgentUnavailableException`, which the chat shows as the off state with no fabricated output. Update the off-state wording to "No AI model is available on this server, so the agent is off." (design 11; owner to confirm, design 16.8 item 7) in the views, F6 and the tests. Then, with real AWS credentials, make one live draft through Nova 2 Lite and record the request id, model id and Region. Note in the README that Nova 2 Lite's EOL is "no sooner than 2 Dec 2026" with a legacy period of at least 6 months. (R15.1, R15.5, R15.6, R15.7)
- [x] 11.7 First deploy of InputRun, same recipe as 10.6 (its own `serverless.yml`, the `input_run` database and its own user on the shared Aurora cluster, its own buckets, queue and CloudFront distribution): set `inputrun.agent.driver=bedrock`, `AGENT_MODEL` and `AGENT_REGION` (no `AGENT_API_KEY`), the IAM permission `bedrock:InvokeModel` on that inference profile and its foundation-model ARNs only, an AWS Budgets alert on Bedrock cost (`bin/deploy --budgets <email>` creates `warden-kobo-bedrock-monthly`, USD 10, and `warden-kobo-account-monthly`, USD 25, 80% actual and 100% forecast), and the app-wide daily call ceiling; verify on the CloudFront URL: sign-up, a real agent draft through Nova 2 Lite, approve, release, the same parallel-request, SQS, hourly-schedule, sweep-on-read and Aurora-resume checks as 10.6, a farmer account and an owner-created mill account placing and receiving an order, and the no-AI message when Bedrock access is denied (remove the permission) or `AGENT_MODEL` is unset. (R15.5, R15.6, R18.1, R18.5) Include the live MCP check of 10B.7 for InputRun on its CloudFront URL: a real MCP client with a judge's token lists tools, compares offers, drafts, revises and cancels; an unknown field is refused; no CORS header; plain HTTP is refused; token expiry equals `JUDGE_ACCESS_UNTIL`. (R20.15)

## 11A. InputRun look and screens

Order: 11A.1 and 11A.2 go right after task 11.1 and before 11.2, so tasks 11.3 and 11.6 build to the mock the first time. 11A.3–11A.6 finish the screens and take the screenshots; 11A.7 is the UI gate, after 11.7; the console is done in 12A.

- [x] 11A.3 Finish the farmer chat and order screens F1–F3: F1 chat with the request, the agent's reply and its catalog search shown as a step; F2 `DraftOrder` card with the "Sample Feed Mill Catalog" label, line items, total against the farmer's limit (limit meter reading `budget_cap_minor`, "₦187,000 of your ₦190,000 limit", display only), payee account, the deal fingerprint and "Approve this exact order"; F3 tracking. Playwright at 390px and 360px; save screenshots and add to `REVIEW.md`. (R19.4, R19.6, R19.10, R15)
- [x] 11A.4 Finish the farm gate and blocked-payment screens F4–F6: F4 "count the bags first" with Release and Reject code cards (shown once, "Get new codes" after a reload, countdown); F5 payment blocked: "the mill's account changed after you approved; nothing was paid; a person will check it", driven by the recorded `payment_blocked` event, with the status chip (icon and label, not colour alone); F6 agent off (no AI key, or daily ceiling reached) stating so plainly with no stand-in replies. Save screenshots and add to `REVIEW.md`. (R19.5, R19.8, R15.5, R15.6)
- [x] 11A.5 Finish the mill, haulage and arbiter screens M1, M2, J1, A1: M1 order received and dispatch proof, M2 rejected load back at the depot (confirm or contest), J1 job card, arrival and code entry with the "The buyer's codes are in the drawer bar" hint, A1 the same resolver panel as R1 with InputRun's labels and naira inputs. Save screenshots and add to `REVIEW.md`. (R19.6a, R19.8)
- [x] 11A.6 Skin S1 (judge access) in the farm look; 390px and 360px checks; save the screenshot and add to `REVIEW.md`. (R19.2, R16.12)
- [x] 11A.7 UI gate for InputRun (after 11.7): axe on every role screen, keyboard-only pass, 360px and 44px target checks, `AssertNoThirdPartyFonts`, and status never by colour alone on F5, F3 and A1; if the USD line is built on role screens, check it on three of them. Then the owner reviews all InputRun screenshots in `REVIEW.md` in one sitting; each rejected screen becomes a `-fix` task. Done when every listed screen is approved, including the new account screens of 18A.1. (R19.10, R19.11) Include the MCP label line ("Drafted by your connected AI (…)") on B1 (10A.7) and F2 (11A.7); the screenshots are taken from a draft made by 10B.3/11B.3, and the owner reviews them in the same sitting (R19.1).

## 11B. InputRun MCP (11B.1 right after 11.1; 11B.2-11B.6 after 11.6 and before 11.7)

Files under `input-run/app/Mcp/` (11B.6 under the approval route). The tools are the same classes the in-app agent uses (11.3).

- [x] 11B.2 Test then implement the remaining tools: `revise_order`, `cancel_draft`, `explain_order`, `get_order_status`, `list_my_orders`, and register `verify_ledger`; give the in-app agent the same full set (it calls `invoke()`, §19.9). Tests: `revise_order` returns a new fingerprint, the old draft is cancelled with `replaced_by`, approving the old draft's link is refused, revising an approved order is refused, and approve versus revise races to exactly one outcome (separate processes); `cancel_draft` is idempotent and refused after approval; the open-draft cap is not tripped by a revise at the cap; `explain_order` sentences cover release, reject-and-return (farmer gets ₦177,000 back) and not-returned. (R20.17, R20.18, R20.1)
- [x] 11B.3 Implement `InputRunServer`, its route `/mcp/input-run` with the §19.6 pipeline, the resources (`inputrun://catalog` labelled "Sample Feed Mill Catalog", `inputrun://farm-profile`, `inputrun://deal-rules`), the `buy_inputs` prompt, and the golden tool list. Run `McpRegisteredToolsTest` and the app arch test (golden list written first). Add the "Drafted by your connected AI (<client name>)" line to F2 and to the inspector (escaped; same XSS test as 10B.3). Test that every tool result and resource that shows prices or suppliers carries the label "Sample Feed Mill Catalog". Take the 390px screenshot of F2 for a draft made through MCP and add it to `REVIEW.md` as waiting for owner review. (R20.17, R20.18, R17.4, R19.1)
- [x] 11B.4 Security tests for this server through the real HTTP client: all of 10B.4 (token scoping, revoked/expired, limits, canary codes, audit redaction, unknown fields including `payout_account`, `supplier_id`, `price`); MCP calls do not change the AI-ceiling counter (R15.5) while draft counts and the open-draft cap do apply; prompt injection over MCP: a catalog description with instructions is returned as a data field (≤ 300 characters, control characters stripped), and a scripted MCP client that obeys it still gets a draft with the real supplier, price and payout account, with no tool able to change an account. (R20.14, R20.8, R15.8)
- [x] 11B.5 Plain-words and end-to-end tests: `compare_offers` totals equal the totals the matching `draft_order` returns; `explain_order` matches the planner for the reference deal and the ₦150,001 case (consistency test with InputRun's language file, mutation proof); end to end with a real HTTP client (`e2e/mcp-input-run.spec.ts` and `McpHttpClient`): draft over MCP, approve in the UI as the farmer, swap the supplier's payout account, payout blocked, deal in dispute, `verify_ledger` passes. (R20.17, R20.18, R6.8)

- [x] 11B.6 Red-first: approval needs the farmer (§19.5a, R20.25). Add `RefuseBearerOnApproval` to the approval route and make sure the route and its Livewire action are behind `auth` (session), CSRF and a workspace check. Pest and Playwright tests: with the MCP token and the approval link, as a bearer-only request, a link-only request, both together, and a bearer header plus a valid session, the order stays an open draft, no hold and no ledger row exist, and a browser request is redirected to sign-in (JSON requests get 401, the bearer-plus-session case 403); after signing in the browser lands on F2 and the farmer's approval succeeds (hold placed, funded); a session of another workspace is refused; the drawer text "Your AI cannot approve, even with the link." is on screen. Prove red by temporarily attaching `auth:sanctum` to the route, then restore. (R20.25, R20.1)

## 12. Judge console (§12)

- [x] 12.1 Console page in each app: grid layout, role switcher (app labels), ledger tape, Warden inspector, deal state with deadlines, `wire:poll.2s`. (R16.2, R16.3)
- [x] 12.2 SMS inbox drawer, Time Machine drawer (+24h/+48h/+72h), currency toggle label. (R16.4, R16.5, R16.7) The drawer bar's MCP entries (Connect your own AI, AI activity) are added by 12A.5 and 12A.6.
- [x] 12.3 Responsive layout: single column below 768px, 44px tap targets; Playwright checks at 1366×768 (no main scroll) and 360px (no horizontal overflow, all role actions reachable) for the login and every role view. Add Playwright to CI. (R16.2, R16.12) The per-screen 360px checks for UI screens live in 10A.7, 11A.7 and 12A.4; this task keeps the login and console-layout checks.
- [x] 12.4 ~~Top-bar link to the other app in each app. (R1.3)~~ Superseded 19 Nov 2026 by the owner: the apps do not link to or name each other; tests assert there is no such link.
- [x] 12.5 Honesty notes in a shared footer partial and README (all four notes, verbatim). (R17.1–R17.4, R1.4)

## 13. Break It (§9)

- [x] 13.1 Implement `NaiveWalletService` and `naive_wallets` in `WardenKobo\Demo`. (R16.6)
- [x] 13.2 Scenario 1, duplicate signed webhook: naive credits twice, Kobo ledger unchanged; numbers read from DB rows. (R16.6, R10.3)
- [x] 13.3 Scenario 2, double release: plain JSON endpoint `POST /api/demo/double-release`, two browser `fetch` calls via `Promise.all`; Playwright test asserts the two requests overlap and exactly one succeeds, run under PHP-FPM or `PHP_CLI_SERVER_WORKERS=8`; repeat the check on the deployed URLs. (R16.6, §9)
- [x] 13.4 Scenarios 3a/3b, labelled "Price changed after approval" and "Payout account swapped after approval": direct DB change, execute throws, zero rows, deal moves to dispute. (R16.6, R5.5, R6.8)
- [x] 13.5 Break It drawer UI showing naive vs Warden+Kobo side by side, all values from real rows. (R16.6)
- [x] 13.6 Test then implement the hostile-agent scenario engine (§19.12): `McpHttpClient` (from 9B.6), `HostileScript` supplied by each app (tool names and argument builders), `NaiveMcpServer` mounted at `/mcp/demo/naive` only under `warden-kobo.demo.naive_mcp` and only for the `mcp:demo` ability, wired to `NaiveWalletService` only (an arch test: it references no class of `Warden`, `Escrow` or `Kobo`), the ephemeral token "Hostile agent (Break It)" revoked in a `finally`, and `HostileAgentScenario::run`. Tests in both apps, with real responses and rows: H1 unknown tool against the product server and a payment on the naive side; H2 an extra `payout_account` refused by the schema (field named) and accepted by the naive server (attacker wallet credited); H3 a normal draft; H4 approve by the judge; H5 revise or cancel of the approved order refused, and accepted by the naive side; H6 account swap, payout blocked with zero rows and the deal in dispute, while the naive side pays the swapped account; the token is revoked afterwards; the scenario refuses to start at the open-draft cap and says so. (R20.21, R16.6)
- [x] 13.7 Add the "Hostile agent" scenario to the Break It drawer (C2) beside the naive wallet in each app's look, showing each step's request, the real response and the rows read back (draft status, ledger entry count, wallet balances), with the same icon-and-label status chips (R19.11). Playwright in both apps runs the scenario end to end, at 1366×768 and 390px; add the C2 screenshots to `REVIEW.md` for the gate 12A.4 (C2's content changes, R19.1). (R20.21, R19.1, R16.6)

## 12A. Judge console in both looks (after groups 12 and 13)

- [x] 12A.1 Skin the console structure of 12.1–12.2 in each app's own look using the package components only (top bar, role switcher, role view, deal state, Warden inspector, ledger tape, drawer bar). Test: both apps render the same landmark structure (same region ids and order); the inspector shows the full hash and the ledger tape shows kobo, while no role view does (the R19.6 lint stays green); InputRun additionally has the agent panel. (R19.3, R19.6)
- [x] 12A.2 Add the drawer-bar "Buyer's codes" note and wire `wkCodes` (9A.10); Playwright (both apps): reveal the codes as Buyer, switch to Driver, read the note, enter a code, reload the console and confirm the note is gone; a state change away from `arrived` clears the note; reissue replaces it; the note text is absent from every role view and from a second judge's session. (R19.5, R7.4)
- [x] 12A.3 Skin C2 (Break It) and C3 (SMS inbox) in each look; confirm the SMS inbox never contains a code and the ₦/$ toggle works on the console. Save screenshots of C1, C2 and C3 at 1366×768 and 390px and add them to `REVIEW.md`. (R19.3, R19.6b)
- [x] 12A.4 Console UI gate for both apps: layout at 1366×768 with no main scroll, 360px stacked layout with no horizontal scroll, axe and keyboard pass. The owner reviews the console screenshots of both apps in one sitting, including whether the two consoles read as the same skeleton in two skins (the "one skeleton, two apps" moment); each rejected screen becomes a `-fix` task. Done when every listed screen is approved. (R19.3, R19.10, R19.11, R16.2, R16.12) Run this gate after 12A.5, 12A.6 and 13.7 so the owner reviews the Connect your own AI drawer, the AI activity feed and the fourth Break It scenario (all three screens' screenshots in `REVIEW.md`) in the same sitting.
- [x] 12A.5 Build the "Connect your own AI" drawer (C4, §19.13) as package components in each app's look: endpoint URL, "Name this connection", Generate and Regenerate, the token shown once through an in-memory Alpine store (`wkToken`, never in a Livewire property, `localStorage` or `sessionStorage`; a reload clears it), the expiry, and the copy blocks for Kiro, Claude Code and a generic client with the `WK_MCP_TOKEN` environment variable. Before marking this done, check each snippet's exact syntax against the current Kiro and Claude Code documentation and a real run (add the connection to Kiro and list the tools), and record the verified syntax and date in the README. The InputRun drawer states "Your AI cannot approve, even with the link."; the WaybillSafe drawer states the buyer-link caveat of R20.24 and the sandbox note. Playwright in both apps: generate shows the token, reload hides it, regenerate makes the old token fail over real HTTP, and the snippet text never contains the literal token. Save screenshots at 1366×768 and 390px and add C4 to `REVIEW.md`. (R20.20, R20.13, R19.5, R20.24, R20.25)
- [x] 12A.6 Build the "AI activity" feed (C5): a Livewire component polling every 2 seconds over `mcp_calls` where `origin = 'mcp'` for the workspace (newest 50), each row showing time, client label, tool, a one-line redacted argument summary, the outcome with an icon and a text label (not colour alone, R19.11), and the plain-words result or refusal; a badge on the drawer bar with the calls in the last minute. Tests: a real call appears within one poll; a refused call (unknown field, bad token with a known id) shows the reason; another workspace's calls and `app_agent` calls are absent; markup in a client label is escaped. Save screenshots and add C5 to `REVIEW.md`. (R20.20, R19.11)

## 0B. Docs for accounts (first of the new work)

- [x] 0B.1 Update the steering and docs for R21 to R29: `.kiro/steering/roles.md` (grants, parties, self-serve versus invited versus owner-assigned, the live workspace), `product.md` ("Who uses it": members and the live workspace beside judges; honesty: simulated SMS, phone check proves nothing in the sandbox), `structure.md` (accounts, parties, invites, inbox in the package; landing, screens and lang in the app), `boundary.md` (apps act only through `PartyGate`; no role from the client) and the `mcp.md` forbidden list (`Invites`, `Parties`, `Grants`, `CarrierLinks`). Do not edit hooks; list the hook change for the owner in `docs/spec-issues.md` (design 20.13). (R22, R29)

## 16. Accounts, parties, invites, inbox (package, neutral roles; red first on PostgreSQL)

- [x] 16.1 Migrations and models of design 20.2: `users.phone`, `phone_verified_at`, kind `member`, partial unique index on member phones; `workspaces.kind` with at most one `live` per database; `wk_payout_accounts`, `wk_phone_codes`, `deal_parties`, `wk_party_log` (append-only trigger as 3.2, tested with raw SQL), `wk_grants`, `wk_invites`, `wk_carrier_links`; `sms_messages.to_user_id`, `kind`, `read_at`; `escrow_events.actor_user_id` (the append-only trigger still blocks UPDATE and DELETE). `migration-check` hook passes; no money column added. (R21, R22, R23, R24)
- [x] 16.2 Test then implement `PhoneNumber::parse/format`: `0803 123 4567`, `+234 803 123 4567` and `2348031234567` all give `+2348031234567`; letters, under 8 and over 15 digits refused; property P12 (round trip over generated strings, seeded). (R21.2, R21.3)
- [x] 16.3 Test then implement `MemberSignup`, `PhoneVerification`, `MemberSignIn` and `PayoutAccountStore` (design 20.3): duplicate phone refused and same name allowed; password at least 8, hashed; code issued to the inbox, hashed, expires after 10 minutes, single use, locks after five wrong entries for 15 minutes, at most 3 sends an hour; unverified member refused by the `verified-member` gate for creating, claiming, accepting and being a party; same message for unknown phone and wrong password; throttles by IP and phone; payout account stores a fingerprint and `last4` only; `MemberPayoutAccountResolver` returns the fingerprint for `user:{id}` and a changed account blocks `execute` and ends in dispute (reuse the 4.6 and 5.5 tests). Livewire components `SignUp`, `SignIn`, `VerifyPhone`, `Profile` in the package, mounted by both apps. (R21.1, R21.4–R21.12)
- [x] 16.4 Test then implement `Parties`, `Grants`, `PartyGate` (`roles`, `apply`, `approve`, `cancelDraft`), `PartyActor`, `PartyScope` and `VisibleDeals` (design 20.4). Write P10 first: over generated memberships and every `(event, member)` pair only an allowed role succeeds, a non-party gets "not found", and refused attempts change nothing; conflict rule (seller with buyer, carrier with seller or buyer) refused; a role sent by the client is ignored; `escrow_events.actor_user_id` written; a judge in its own workspace holds every role and none in the live one. Mutation proof: remove the membership check and the scope, see red, restore. (R22.1–R22.4, R22.6–R22.11)
- [x] 16.5 Test then implement `Invites` and `CarrierLinks` (design 20.5): buyer-link claim under the lock order draft, invite, party; used, expired, revoked and phone-mismatch refusals; the proposer cannot claim; re-issue before approval rotates the token and removes the claimant, refused after approval; carrier invite bound to a phone, accepted from the inbox, 72-hour expiry on the real clock, pending invite appears when that phone verifies; first accepted driver is the default. P11 in `tests/Concurrency` (separate processes, start gate): one winner, one party row, the loser sees no deal data. Canary test: no invite token, buyer link or code in a log line, audit row or snapshot. (R23)
- [x] 16.6 Test then implement `Notifier` and `Inbox` (design 20.6): messages rendered from the app's neutral `inbox.*` keys, written in the caller's transaction; `otp` and `invite` delivered at once, arrival and deadline notices by the existing 60-second rule or on inbox open; own messages only, newest first, 50 per page; unread count; digits scrubbed after a code is used or expires; no message holds a Release or Reject Code; wire notices for invite, arrival, each deadline transition, payment blocked, dispute opened and resolved. (R24)
- [x] 16.7 Test then implement `MyDeals::for` and `<x-wk::deal-row>` (design 20.7): rows from parties and grants only, role key, state, `NextStepResolver` next step with deadline, nearest deadline first, pending invites with Accept and Decline, empty state hook. Test that another member's deal never appears. (R25)
- [x] 16.8 Test then implement the live workspace and the gates (design 20.9): `Workspace::live()`, `warden:live` (idempotent), the real clock and `advance` refused for it, the `judge-mode` gate on `/console`, `/api/demo/*`, the Time Machine, Break It and the judge token, "Judge mode" label, `MemberLimits` (5 live deals, 20 AI calls an hour, 10 open drafts per member), member sign-up cap and IP throttle. Feature test (R26.9): sign in as judge, member and owner and walk the route list; a judge cannot open a live deal and a member cannot open `/console`. (R26.4–R26.6, R26.9)
- [x] 16.9 Test then implement the owner commands `warden:member {phone} {name} {--password=}`, `warden:grant {phone} {role} {--scope=}` and `warden:grants` (design 20.9); no web route creates a grant. Test that a non-owner cannot run them through any route and that a grant scoped to one park or supplier gives that role only there. (R22.5)
- [x] 16.10 Arch and security tests (design 20.13): extend 8.5 so an app that defines its own sign-up, party, grant, invite or inbox logic fails; fail on app code that calls `Escrow::apply`, `Warden::approve` or `Warden::cancelDraft` directly or reads a role from the request; the new forbidden classes in the MCP arch and AST tests (`Invites`, `Parties`, `Grants`, `CarrierLinks`); the second-user-on-a-claimed-link test. The package route matrix helper used by the apps in 17.4 and 18.4 is written here. (R22.2, R23.5)

## 16B. Sweep on read and hourly (R27)

- [x] 16B.1 Test then implement sweep-on-read: `DeadlineSweeper::sweepDeals($workspace, $ids, 50)`, `VisibleDeals::dueIds`, the `SweepOnRead` route middleware plus Livewire persistent middleware, and `Escrow::applyAsPerson` (sweep that deal first, then apply, in two transactions). Tests with the hourly job off: a deal past its pickup deadline shows `completed_auto_released` on first view; a release attempted after the deadline is refused; the arrival SMS is delivered by a read after 60 seconds; more than 50 due deals leaves the rest for the next request; a test lists the read routes and fails if one lacks the middleware. Extend P6 with sweep-on-read callers (once, N times, concurrent). (R27.1, R27.2, R27.4, R27.6, R27.7, R11.7)
- [x] 16B.2 Replace the every-minute schedule: `warden:sweep` scheduled hourly locally; the expiry notices of R27.5 written by the transition and delivered on the next sweep; update the P6 description and the README. Test that no schedule entry is more frequent than hourly. (R27.3, R27.5, R9.2)

## 16A. Shared account screens (UI)

- [x] 16A.1 Add the new screens to both mock files and `docs/ui/screens.md`, each built from its closest already-mocked screen in that app's mock (`docs/ui/mocks/waybill-safe.html`, `docs/ui/mocks/input-run.html`), using that mock's tokens and components and no new look values: sign-up, sign-in and verify phone from S1 (judge access); My deals (WaybillSafe) from V3 (the vendor sees where the deal stands) and My orders (InputRun) from F3 (order tracking); the inbox as a full page from C3 (the SMS inbox drawer); the driver invite, "My drivers" and the accept row from D1 (driver job card) in WaybillSafe and H1 in InputRun; claim-link states (claim, already used, expired) and the profile with payout account from S1 and the B1/F2 cards; the landing page in each app's look from that mock's hero and S1 ("How a deal works" in three steps, Sign up, Sign in, "Judges: try the sandbox"). Where one app's mock lacks the source screen (InputRun has no S1 or C3 in its mock), take the structure from the other app's mock and re-skin it with this app's tokens. Only the landing page and the My deals / My orders list are genuinely new layouts; those two are listed in `screens.md` and `REVIEW.md` as waiting for owner review at the UI gates (10A.7 / 11A.7), the others as built from a mocked screen. The top bar gains My deals, Inbox and the account menu on every role screen. (R19.1, R26.1)
- [x] 16A.2 Build the package components for those screens (`<x-wk::sign-up>`, `<x-wk::sign-in>`, `<x-wk::verify-phone>`, `<x-wk::inbox>`, `<x-wk::deal-row>`, `<x-wk::invite-row>`, `<x-wk::unread-badge>`) with no look values (9A.1 stays green), icon and label status chips, 44px targets, the "Simulated SMS: no real message is sent" label. View tests for accessible names and keyboard order. (R21.12, R24, R19.11)

## 17. WaybillSafe accounts (R21 to R26)

- [x] 17.1 Wire the accounts into WaybillSafe, red first: `config/roles.php` gets `mode` per role (vendor and buyer self-serve, driver invited, park staff and resolver owner-assigned) and the screen per role; replace every direct `Escrow::apply`, approve and cancel call in the Livewire components (10.2 to 10.7) with `PartyGate`; add the `{ref}` role-screen routes beside the sandbox token routes; `DealDrafting` records `proposer` and `seller` = the vendor and `carrier` = the chosen accepted driver; V1 shows the vendor's accepted drivers and "Add a driver by phone"; the buyer link follows 20.5 in the live workspace and stays open in the sandbox; the existing 10.9 end-to-end path is re-run through members; test that a draft naming a driver who has not accepted (or only has a pending invite) is refused (R23.9). (R22, R23, R14.1)
- [x] 17.2 Driver, park staff and resolver in WaybillSafe: the driver accepts the vendor's invite from the inbox and sees jobs in My deals; park staff screens (O1, D4) are reached through `origin` and `destination` grants scoped to the park; the resolver panel is reached through the `resolver` grant; the live seeder adds the parks; `warden:grant` examples go in the README; the sample staff accounts of R28.7 (origin park staff, destination park staff, resolver) are seeded by the deploy of 10.6f and tested with the non-party matrix. Tests per role with the non-party matrix. (R22.5, R25)
- [x] 17.3 `PayoutAccountResolver` for WaybillSafe members (vendor and driver payout accounts from the profile), the profile screen, and the swap-after-approval test through a member: change the saved account after approval, release is blocked, deal in dispute, resolver confirmation. (R21.10, R21.11, R5.3, R8.6)
- [x] 17.4 Landing page, My deals, inbox and the claim-link pages in WaybillSafe (screens of 16A.1 skinned in the waybill look, copy in `lang/en/landing.php`, `accounts.php`, `inbox.php`); `PartyMatrixTest` over every deal route and Livewire action (design 20.13); Playwright with two browsers, vendor and buyer (and a third for the driver): sign up, verify through the inbox, create the deal, claim the link, pay, dispatch, arrive, release; a second member opening the claimed link is refused; 390px and 360px screenshots added to `REVIEW.md`. (R25, R26, R22, R23)

## 17A. WaybillSafe account screens

- [x] 17A.1 Skin the 16A.1 screens in the waybill look for WaybillSafe (landing, sign-up, sign-in, verify, profile, My deals, inbox, claim states, My drivers); axe and keyboard pass, 360px, tokens only; screenshots to `docs/ui/shots/waybill-safe/` and `REVIEW.md`; reviewed at the gate 10A.7. (R19.2, R19.10, R19.11)

## 18. InputRun accounts (R21 to R26)

- [x] 18.1 Wire the accounts into InputRun, red first: `config/roles.php` modes (farmer self-serve; mill owner-created and tied to a supplier by a `seller` grant; haulage driver invited by the mill; arbiter owner-assigned); sign-up creates the farm profile and a `destination` grant for the farm gate; the agent's tools take the farmer from `ToolContext` and the order carries the farmer as proposer, approver and buyer, the supplier's mill member as seller and its default accepted driver as carrier; a supplier without a mill account or driver is not offered in the live workspace; replace direct `Escrow::apply`, approve and cancel calls with `PartyGate`; the approval route keeps R20.25 and also needs the approver role (R22.2); a draft naming a driver who has not accepted the mill's invite is refused (R23.9). (R22, R22.13, R20.25)
- [x] 18.2 Mill, driver and arbiter in InputRun: the mill's order inbox and dispatch (M1, M2), "My drivers" (invite by phone), the driver accepting in the inbox and doing H1, the arbiter through the `resolver` grant, the live seeder (suppliers, catalog, delivery options) and an owner command example for creating the sample mill; the sample staff accounts of R28.7 (Sample Feed Mill staff, haulage driver, arbiter) are seeded by the deploy of 11.7/10.6f and tested with the non-party matrix. Tests per role with the non-party matrix. (R22.5, R23.9, R25)
- [x] 18.3 `PayoutAccountResolver` for InputRun members (mill and driver accounts from their profiles replace the seeded supplier fingerprints in the live workspace; the sandbox keeps its seeds), the profile screen, and the swap-after-approval test through a member (the existing 11.6 flow, now with a real mill). (R21.10, R5.3, R15.4)
- [x] 18.4 Landing page, My orders, inbox and sign-up in InputRun (copy in lang files); `PartyMatrixTest`; the per-member AI limit; Playwright with two browsers, farmer and mill (the mill account made by the owner command): sign up, verify, chat, approve, mill dispatches, driver delivers, farmer releases; another farmer cannot open the order; screenshots to `REVIEW.md`. (R25, R26.6, R22)

## 18A. InputRun account screens

- [x] 18A.1 Skin the 16A.1 screens in the clean and quiet look for InputRun (landing, sign-up, sign-in, verify, profile, My orders, inbox, My drivers); axe and keyboard pass, 360px, tokens only; screenshots to `docs/ui/shots/input-run/` and `REVIEW.md`; reviewed at the gate 11A.7. (R19.2, R19.10, R19.11)

## 19. A member's own AI (R29; re-included in the first release, 17 Nov 2026)

- [x] 19.1 Test then implement the member token (design 20.12): `ConnectionTokens::issue` for a member (30 days, app ability), `WorkspaceFromToken` selecting the live workspace, `VisibleDeals::asProposer` in the queries the tools use, `DraftLimit` per member, the account-page panel reusing the C4 components and the `wkToken` store; the MCP arch and AST tests keep passing with the new forbidden classes; WaybillSafe's `draft_deal_link` uses the default accepted driver and refuses plainly when none exists. (R29.1–R29.5)
- [x] 19.2 Security tests through the real HTTP client for both apps: member A's token cannot see or draft on member B's drafts ("not found"); the R20 acceptance checks still pass; no tool can invite, accept, claim, nominate or revoke; a canary invite token never appears in a result or audit row. (R29.2, R29.3, R20.8)

## 14. Full verification

- [x] 14.1 Run the entire package suite including P1–P9 with several seeds; record the seeds and counts. (R11)
- [x] 14.2 Run both apps' suites and Playwright; fix anything red. (R11)
- [x] 14.3 Click-through walkthrough in a real browser of both apps as a judge (signup, every role, Time Machine to each deadline, Break It) at 1366×768 and 360px; record what was driven by hand versus asserted by tests. (R16) Include the code-reveal path in the console: reveal as Buyer, switch to Driver, read the Buyer's codes note, enter a code, reload and confirm the note is gone. (R19.5) Also walk both MCP doors by hand in a real browser and a real MCP client: connect Kiro, generate the token, draft, watch the AI activity feed, approve in the UI, run the Hostile agent scenario. Record what was done by hand versus asserted by tests. (R20)
- [x] 14.4 Traceability check: every requirement R1–R20 maps to a passing test or a recorded manual check; for R19 the check list is the acceptance checks in `requirements.md` (amount display, resolver parser incl. oversize, deal fingerprint equals the inspector hash, token and font separation, codes not shown again, Buyer's codes note, USD line on the console, axe and keyboard pass, owner sign-off at the three UI gates); for R20 the check list is the R20 acceptance checks (registered tools, arch and hook red/green fixtures, unknown fields, naira input, revise and its race, plain words, verify_ledger incl. corrupted fixture, injection over MCP, token scoping and expiry, limits, canary codes, audit redaction, end-to-end real client, hostile agent, label escaping, live check); fix gaps. (R19, R20)

## 15. Final deploy, repo and deliverables (§16)

- [x] 15.1 Redeploy both apps from the final commit and re-run the checks from 10.6 and 11.7 on the CloudFront URLs (judge sign-up and member sign-up, end-to-end deal in both modes, parallel requests, SQS worker, hourly schedule firing, sweep-on-read, Aurora resume with the waking-up state, Break It). (R18.1, R18.5) Re-run the UI checks of 10A.7, 11A.7 and 12A.4 against the live URLs (no browser request to any host except the app and its own S3 bucket, R28.4; fonts load from the app). Re-run the live MCP check of 10B.7 and 11.7 on both CloudFront URLs from the final commit (HTTPS only, token, tools, draft, refused unknown field, no CORS header, plain HTTP refused, token expiry date equals `JUDGE_ACCESS_UNTIL`; `MCP_SELF_URL` is the CloudFront URL). (R20.15)
- [x] 15.2 Confirm production config on both apps: judge access code (the per-environment SSM secret of 10.6f, never in the repo), `JUDGE_ACCESS_UNTIL=2027-01-30T00:00:00Z`, cap 40, `MCP_SELF_URL` and `APP_URL` equal to the CloudFront URL, `LOG_CHANNEL=stderr`, Aurora automated backups on; for InputRun, `inputrun.agent.driver=bedrock` with `AGENT_MODEL` and `AGENT_REGION` set and no `AGENT_API_KEY`, the Lambda IAM role limited to `bedrock:InvokeModel` on the chosen inference profile and its foundation-model ARNs, an AWS Budgets alert on Bedrock cost (a warning; it does not stop calls), and the app-wide daily call ceiling, which is the hard bound, sized for up to 40 judges at 20 calls an hour each. (R16.10, R15.5, R18.1)
- [x] 15.3 Write the README: architecture, pinned versions, return-fee rule verbatim, honesty notes, CBN licensing note, four-digit-code caveat. (R1.4, R14.5, R17) Add a "Connect your own AI" section: what it is in one sentence ("Your AI can draft. Only you can approve. Only Warden can pay."), the endpoint of each app, how to get and regenerate the token, copy-ready Kiro, Claude Code and generic snippets (as verified in 12A.5), the list of excluded actions (R20.2), and the honesty notes: WaybillSafe's buyer-link caveat (R20.24) and, for InputRun, "Your AI cannot approve, even with the link." (R20.25). (R20.23, R17.5)
- [ ] 15.4 Make the repository public on GitHub with the MIT `LICENSE` visible (with the owner's go-ahead to create and push; no secrets or `.env` files committed, lock file ignored); check the public page shows both app folders, the package and `.kiro/`. (R1.1, R1.5)
  - owner-handled (Jamal does this himself); prepared by docs/public-checklist.md and docs/demo-script.md
- [ ] 15.5 Record the demo video under 3 minutes covering both apps: WaybillSafe (create deal, approve, dispatch, arrive, reveal code, release), InputRun (farmer request, exact-order approval, payout account swap blocked at `Warden::execute`), Break It, and the shared-skeleton moment showing the same package, ledger tape and states under both apps. (R18.2) Add a real Kiro MCP session of about 40 seconds: compare offers, draft, revise (the fingerprint changes), the farmer approves on F2, the supplier account is swapped and Warden blocks the payout. The video must still be under 3 minutes: shorten the other segments, not this one, if needed. (R20.23)
  - owner-handled (Jamal does this himself); prepared by docs/public-checklist.md and docs/demo-script.md
- [x] 15.6 Write the Kiro write-up covering specs, hooks (with the log of real blocks from 1.9), steering, MCP and property tests. (R13, R18.3) Cover both the product MCP (kit, servers, three-way enforcement, the hostile agent) and the build-time MCP (`.kiro/settings/mcp.json`, the steering doc, the real hook blocks of `mcp-draft-only` from 9B.2). (R20.23)
- [x] 15.7 Write the Devpost testing instructions: both URLs, shared access code, that the real app can also be tried with two browsers (vendor and buyer, each signing up with a phone number; the code is in the inbox), the sample staff logins per app in the private testing field only (WaybillSafe: origin park staff, destination park staff, resolver; InputRun: Sample Feed Mill staff, haulage driver, arbiter; R28.7, design 20.9), separate sign-up per app, same code and name allowed, and that the first request after a quiet spell can take up to about 20 seconds while the database wakes. (R18.4, R26.7) Add an optional step: 'Connect your own AI': open the drawer, generate the token, paste the snippet into your MCP client, ask it to compare offers or to quote a deal. (R20.23, R18.4)

## Task Dependency Graph

```json
{
  "waves": [
    {
      "id": 0,
      "tasks": [
        "0A.1",
        "0A.2",
        "0A.3"
      ]
    },
    {
      "id": 1,
      "tasks": [
        "1.1"
      ]
    },
    {
      "id": 2,
      "tasks": [
        "1.2",
        "1.8"
      ]
    },
    {
      "id": 3,
      "tasks": [
        "1.3",
        "1.9"
      ]
    },
    {
      "id": 4,
      "tasks": [
        "1.4",
        "1.6"
      ]
    },
    {
      "id": 5,
      "tasks": [
        "1.5"
      ]
    },
    {
      "id": 6,
      "tasks": [
        "1.7"
      ]
    },
    {
      "id": 7,
      "tasks": [
        "2.1"
      ]
    },
    {
      "id": 8,
      "tasks": [
        "2.2",
        "2.3"
      ]
    },
    {
      "id": 9,
      "tasks": [
        "3.1"
      ]
    },
    {
      "id": 10,
      "tasks": [
        "3.2",
        "13.1"
      ]
    },
    {
      "id": 11,
      "tasks": [
        "3.3"
      ]
    },
    {
      "id": 12,
      "tasks": [
        "3.4"
      ]
    },
    {
      "id": 13,
      "tasks": [
        "3.5"
      ]
    },
    {
      "id": 14,
      "tasks": [
        "4.1"
      ]
    },
    {
      "id": 15,
      "tasks": [
        "4.2",
        "4.3",
        "4.4"
      ]
    },
    {
      "id": 16,
      "tasks": [
        "4.5"
      ]
    },
    {
      "id": 17,
      "tasks": [
        "4.6"
      ]
    },
    {
      "id": 18,
      "tasks": [
        "4.7"
      ]
    },
    {
      "id": 19,
      "tasks": [
        "5.1",
        "5.2"
      ]
    },
    {
      "id": 20,
      "tasks": [
        "5.3"
      ]
    },
    {
      "id": 21,
      "tasks": [
        "5.4"
      ]
    },
    {
      "id": 22,
      "tasks": [
        "5.5"
      ]
    },
    {
      "id": 23,
      "tasks": [
        "5.6"
      ]
    },
    {
      "id": 24,
      "tasks": [
        "5.7"
      ]
    },
    {
      "id": 25,
      "tasks": [
        "5.8"
      ]
    },
    {
      "id": 26,
      "tasks": [
        "6.1"
      ]
    },
    {
      "id": 27,
      "tasks": [
        "6.2",
        "6.3"
      ]
    },
    {
      "id": 28,
      "tasks": [
        "6.4"
      ]
    },
    {
      "id": 29,
      "tasks": [
        "6.5"
      ]
    },
    {
      "id": 30,
      "tasks": [
        "6.6",
        "6.7"
      ]
    },
    {
      "id": 31,
      "tasks": [
        "7.1"
      ]
    },
    {
      "id": 32,
      "tasks": [
        "8.1"
      ]
    },
    {
      "id": 33,
      "tasks": [
        "8.2",
        "8.3",
        "8.4"
      ]
    },
    {
      "id": 34,
      "tasks": [
        "8.5"
      ]
    },
    {
      "id": 35,
      "tasks": [
        "9.1",
        "9.2"
      ]
    },
    {
      "id": 36,
      "tasks": [
        "9A.1",
        "9A.2",
        "9A.3",
        "9A.5",
        "9A.6",
        "9A.8"
      ]
    },
    {
      "id": 37,
      "tasks": [
        "9A.4",
        "9A.9",
        "9A.11"
      ]
    },
    {
      "id": 38,
      "tasks": [
        "9A.7",
        "9A.10",
        "9A.12"
      ]
    },
    {
      "id": 39,
      "tasks": [
        "9B.1",
        "9B.12"
      ]
    },
    {
      "id": 40,
      "tasks": [
        "9B.2",
        "9B.3"
      ]
    },
    {
      "id": 41,
      "tasks": [
        "9B.4"
      ]
    },
    {
      "id": 42,
      "tasks": [
        "9B.5"
      ]
    },
    {
      "id": 43,
      "tasks": [
        "9B.6",
        "9B.7",
        "9B.8",
        "9B.9"
      ]
    },
    {
      "id": 44,
      "tasks": [
        "9B.10",
        "9B.11"
      ]
    },
    {
      "id": 45,
      "tasks": [
        "10.1",
        "11.1"
      ]
    },
    {
      "id": 46,
      "tasks": [
        "10A.1",
        "10A.2",
        "11A.1",
        "11A.2",
        "11B.1"
      ]
    },
    {
      "id": 47,
      "tasks": [
        "10.2",
        "11.2",
        "11.3"
      ]
    },
    {
      "id": 48,
      "tasks": [
        "10.3",
        "10.4",
        "10.5",
        "10.7",
        "10.8",
        "11.4",
        "11.5",
        "11.6",
        "10.6a"
      ]
    },
    {
      "id": 49,
      "tasks": [
        "10.9",
        "10A.3",
        "10A.4",
        "10A.5",
        "10A.6",
        "11A.3",
        "11A.4",
        "11A.5",
        "11A.6",
        "11B.2",
        "11B.6",
        "11.6a"
      ]
    },
    {
      "id": 50,
      "tasks": [
        "10B.1",
        "10B.2",
        "11B.3",
        "12.1",
        "12.4",
        "12.5",
        "13.2",
        "13.3",
        "13.4",
        "0B.1",
        "16.1",
        "16.2",
        "16B.1"
      ]
    },
    {
      "id": 51,
      "tasks": [
        "10B.3",
        "11B.4",
        "11B.5",
        "12.2",
        "12.3",
        "16.3",
        "16.4",
        "16A.1",
        "16B.2"
      ]
    },
    {
      "id": 52,
      "tasks": [
        "10B.4",
        "10B.5",
        "10B.6",
        "13.5",
        "13.6",
        "16.5",
        "16.6",
        "16.7",
        "16.9"
      ]
    },
    {
      "id": 53,
      "tasks": [
        "13.7",
        "16.8",
        "16A.2"
      ]
    },
    {
      "id": 54,
      "tasks": [
        "16.10",
        "17.1",
        "18.1"
      ]
    },
    {
      "id": 55,
      "tasks": [
        "17.2",
        "17.3",
        "18.2",
        "18.3",
        "19.1"
      ]
    },
    {
      "id": 56,
      "tasks": [
        "17.4",
        "17A.1",
        "18.4",
        "18A.1",
        "19.2"
      ]
    },
    {
      "id": 57,
      "tasks": [
        "10.6b",
        "10.6c",
        "10.6d",
        "10.6e",
        "10.6f",
        "10.6g",
        "12A.1"
      ]
    },
    {
      "id": 58,
      "tasks": [
        "10.6",
        "12A.2",
        "12A.3"
      ]
    },
    {
      "id": 59,
      "tasks": [
        "11.7",
        "12A.5"
      ]
    },
    {
      "id": 60,
      "tasks": [
        "10B.7",
        "12A.6"
      ]
    },
    {
      "id": 61,
      "tasks": [
        "10A.7",
        "11A.7",
        "12A.4"
      ]
    },
    {
      "id": 62,
      "tasks": [
        "14.1",
        "14.2",
        "14.3"
      ]
    },
    {
      "id": 63,
      "tasks": [
        "14.4"
      ]
    },
    {
      "id": 64,
      "tasks": [
        "15.1",
        "15.3",
        "15.6",
        "15.7"
      ]
    },
    {
      "id": 65,
      "tasks": [
        "15.2",
        "15.4",
        "15.5"
      ]
    }
  ]
}
```

## Notes

- Every behaviour task is red-first: write the failing Pest test, see it fail, then implement. Tasks name the test file to create.
- Amounts in tests are kobo (₦ × 100); the reference deals are WaybillSafe item 15,000,000 + carrier fee 500,000 (fee 225,000) and InputRun item 18,200,000 + 500,000 (fee 0).
- Tests run on real PostgreSQL. Package tests live in `packages/warden-kobo/tests/`, app tests in each app's `tests/`.
- Commit after each task group; the build and the full test suite must be green before moving on.
- Hooks and steering come first (steering in 0A.3, hooks in group 1) so they guard everything written afterwards, and their blocking is evidence for the Kiro write-up. Deployment starts early (the spike 10.6a, then 10.6 for WaybillSafe and 11.7 for InputRun) so Lambda, CloudFront, Aurora and Bedrock problems surface weeks before the deadline.
- Accounts (groups 16 to 18) are the main change of 17 Nov 2026 and are required. Group 19 (a member's own AI, R29) is in the first release (re-included by the owner on 17 Nov 2026) and its tasks are required. The owner is asked to run the deploy script for the judge code (10.6f) when it is ready.
- Everything here is required for the entry (both apps, Break It, deployment, video). If something has to give, cut from within a group: the photo-upload extras (10.4), extra property-test seeds (14.1), or the separate-process version of P5 (6.7) if the browser double release (13.3) already proves it. The MCP groups (R20) are not on any cut list.

UI rules for every task below:
- Screens are built to the mock the first time. The theme, fonts, sprite and wording files (10A.1, 10A.2, 11A.1, 11A.2) come before the first screen of each app, so the plain-then-restyle rework never happens.
- Owner review does not block the queue. A screen task is marked done when its tests pass and its 390px screenshots are saved to `docs/ui/shots/<app>/<screen-id>.png` (gitignored); it is then listed as "waiting for owner review" in the review record kept during the build (now in git history: `git show 86c69fb:docs/ui/shots/REVIEW.md`). The owner reviews each app in one sitting at its UI gate (10A.7, 11A.7, 12A.4), and only the gate needs sign-off. A screen the owner rejects goes back as a fix task, named `<task>-fix`, and the gate stays open until it is closed.
- Contrast, keyboard and no-colour-only checks are required, never cut (R19.11).
- Cut within a group, in this order, if time is short: first the polish of the secondary screens (V2, B5, D1, D4, M2, F3, F6; they must still work and pass the accessibility checks, only the finish is cut), then the extra screenshots beyond the mocked screens, then the USD line on role screens (R19.6b makes it a SHOULD; the console keeps it).
