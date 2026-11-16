# Spec issues

Format: task id, what is wrong, suggested fix.

## 1.2 Laravel 13 vs PHP 8.4

No conflict. `laravel/framework` 13.42.0 requires PHP ^8.3; PHP 8.4.22 satisfies it. The risk
noted earlier ("Laravel 13 may need newer PHP than 8.4") did not materialise.

## 1.2 / 1.5 Pest version

Pest 5.x (5.3.6) requires PHPUnit ^13.4.7 and PHP ^8.4; Laravel 13.42.0 dev-requires PHPUnit
^12.5.12. Suggested fix: pin Pest 4.x (4.7.x requires PHPUnit ^12.5.24) at task 1.5. Not a spec error;
recorded so 1.5 does not pick 5.x.

## 1.3 Package version for the path repository

The package `composer.json` carries `"version": "0.1.0"` so the apps can require an exact pin
(`0.1.0`) from a path repository instead of a dev branch constraint. Composer advises against a
hard-coded version for registry packages; it is the literal way to satisfy "pins are exact" for a path repo.

## 1.5 Pest 4.7.8 conflicts with PHPUnit 12.5.44

Task 1.2 pinned `phpunit/phpunit` 12.5.44 in the apps. Pest 4.7.8 declares `conflicts: phpunit/phpunit >12.5.33`,
so composer refuses the pair. Suggested fix: pin PHPUnit 12.5.33 with Pest 4.7.8 (done in all three projects).
Revisit when a Pest 4.x release lifts the conflict.

## 1.4 `.env.testing` is ignored by the root `.gitignore`

Task 1.1 ignores `.env*` except `.env.example`, which would leave the `.env.testing` files that task 1.4 requires untracked.
Suggested fix: also allow `.env.testing` (added `!.env.testing` to the root `.gitignore`). The files hold local test settings
and a test-only `APP_KEY`, no real secrets.

## 1.4 Package needs a Laravel test harness

The package has no application of its own, but its Kobo/Warden/Escrow tests need real Postgres through Laravel's database layer.
Suggested fix: `orchestra/testbench` 11.3.0 as a dev dependency of the package (`tests/TestCase.php`).

## 1.4 Docker Compose and an already-running local Postgres

`docker-compose.yml` binds 127.0.0.1:5432. A developer who already runs Postgres on that port should skip compose and create
the `wk_*` databases listed in `docker/postgres/init/01-databases.sql` by hand; compose only runs that file on a fresh volume.
Docker was not started in this task (as instructed); tests were verified against an existing local Postgres 5432.

## 3.1 Migrations
- Section 3 already has `workspaces.clock_offset_seconds` (int, default 0), so no gap there for `WorkspaceClock`.
- Section 3 omits columns later tasks need; added in the 3.1 migration: `sms_messages.deal_id` (nullable FK, so the sweeper can set `escrow_deals.sms_delivered_at`), `webhook_events.result` jsonb and `webhook_events.unmatched` boolean (design section 8 stores the result and flags unmatched), `id` on `escrow_code_attempts` and `webhook_events`, and `workspace_id` on `kobo_entries`, `escrow_codes`, `escrow_code_attempts`, `escrow_proofs`, `escrow_events` (the section says every table carries it). Suggested fix: add these to the section 3 table.
- `naive_wallets` is in section 3, so 3.1 creates it; task 13.1 should add only `NaiveWalletService` and the model, not a second migration. `mcp_calls`, the `warden_drafts` MCP columns and `naive_wallets.label` stay with 9B.2 (section 19.15).
- CHECK constraints added beyond the spec text: `kobo_entries.amount_minor > 0` and direction in (debit, credit); `kobo_holds` 0 <= frozen <= remaining <= placed; kind/status enums.

## 6.1 Clock signature takes a Workspace that does not exist yet
- Design section 7 shows `Clock::now(Workspace $w)`, but the `Workspace` model is task 8.1 (and `Workspace::advance` is 6.2), so a Workspace-typed signature cannot compile or be unit-tested at 6.1. Implemented `Clock::now(): CarbonImmutable` with `SystemClock`, `FakeClock` and `WorkspaceClock(Clock $base, int $offsetSeconds)`; callers build `new WorkspaceClock($base, $workspace->clock_offset_seconds)`. Suggested fix: change design section 7 to this shape (or add a `Workspace::clock()` factory in 8.1). No container binding of `Clock` was added since the offset is per workspace.
- The arch test scanner lives in `tests/Support/DirectNowScanner.php` (WardenKobo\Tests\Support), not `src`, so it is not shipped.
- `tests/Arch/NoLookInPackageTest.php` fails in this worktree (`WardenKobo\Ui\NoLookScanner` not found; `src/Ui` has no scanner here). Not touched by 6.1; belongs to another task.

## 9A.5 Inspector equality test cannot run in 9A.5
- The task asks for a test that `<x-wk::fingerprint>` equals the corresponding characters of the hash printed by `<x-wk::warden-inspector>`, but that component is built in 9A.9.
- Suggested fix: add the equality test in 9A.9. A pending Pest test ("equals the characters of the hash printed by warden-inspector" in `packages/warden-kobo/tests/Unit/Ui/FingerprintComponentTest.php`) marks the spot; turn it into a real test there.
- `Canonical::shortHash()` accepts lowercase hex only (what `Canonical::hash()` emits); uppercase is refused.

## 9A.3-9A.5 Baseline gaps found in this worktree
- HEAD commit 7843b8f says 9A.1-9A.2 landed, but `src/Ui/NoLookScanner.php`, `src/Ui/RoleViewLint.php` and `NairaFormatter::forRole()/forLedger()` are not in the tree, so `NoLookInPackageTest`, `RoleViewLintTest`, `ThemeContractTest` and `NairaFormatterRoleTest` fail at baseline. `<x-wk::money>` uses `NairaFormatter::format()` until `forRole()` exists; switch it then.

## 5.2 Planner signature and the `resolve` row
- Design 6.2 step 6 says `PayoutPlanner::plan(state, event, payload, hold)`, but task 9A.6 and its tests use `PayoutPlanner::plan(DealState, string $event, PlanInput)` with `PlanInput(payload, remainingMinor)`. Followed the tests (the more literal reading of 9A.6). `MoneyPlan` carries `captures`, `refundMinor`, `refundRef`, `freezeMinor`, `releaseFrozen` and `total()`.
- The design 6.3 `resolve` row takes its legs from the resolver's input, so `plan()` refuses it. It belongs to task 5.6.
- Events with no money leg (`dispatch`, `arrive`, `return_logged`) have no 6.3 row, so `plan()` refuses them; the engine (5.3) must not ask the planner for those.

## 9B.6 ConnectionTokens lives in `src/Auth`, not `src/Mcp/Auth`

Design 19.2 places `ConnectionTokens` under `src/Mcp/Auth/`. The `mcp-draft-only` hook (and the AST scan) refuse any call
named `issue` inside `src/Mcp/**`, because that name issues Release and Reject codes. Issuing a connection token is a
person's console action and must never be reachable from a tool either, so the class moved to
`WardenKobo\Auth\ConnectionTokens` (with `WkUser`) and keeps the design's method names. The hook was not changed.

## 9B.11 stdio audit rows and the read-only role

Design 19.15 says the stdio server is audited (`origin = stdio`) and design 14 says it reads through `wk_mcp`, a role with
`default_transaction_read_only = on`. A read-only role cannot insert audit rows, so the stdio process uses two connections:
every query runs on `wk_mcp`, and only `McpAudit` writes through the application connection
(`warden-kobo.mcp.audit_connection`). `DraftOrigin` gained a `stdio` case for those rows; no draft ever has it.
Local Postgres here uses trust authentication, so the test that proves reads go through the role starts the server under a
role name that does not exist (a wrong password would not be noticed).

## 8.3 / R16.1 Sample deal state (funded, not drafted)

R16.1, task 8.3 and `product.md` say each judge workspace gets "a seeded sample deal" but nowhere say what state it is in,
and the apps' seeders (`SandboxAccountsSeeder`, `SampleSeeder`) stored only payout accounts, so a new judge saw "No deal
yet". Most literal reading that also satisfies R16.2/R16.3 (the console shows deal state, a ledger tape and the next role
step): the sample deal is left **funded**, one reference deal per workspace, made only through the public API
(`DealDrafting` / `OrderDrafting` then `Warden::approve`). WaybillSafe: item ₦150,000 + driver fee ₦5,000, Jibowu to
Kawo (hold ₦155,000). InputRun: 10 bags of layer feed from Kano Feed Mill in the Sample Feed Mill Catalog plus standard
delivery (hold ₦187,000). It counts toward `max_live_deals` (R16.11): the seeder skips the deal when
`JudgeLimits::canCreateDeal` is false, so seeding can never put a judge over the cap, and with the default cap of 3 a new
judge has two more deals to create. Suggested spec fix: name the state in R16.1 and say the sample deal counts toward the cap.

## 16.3 / 19.6 Break It amounts and the "kobo" rule

R19.6 allows raw kobo only in the console's ledger tape, the Warden inspector and `verify_ledger`; Break It result lines
printed kobo only ("Paid 15,500,000 kobo"). The tape and inspector are unchanged (kobo, as the spec requires). Break It
now prints `NairaFormatter::forConsole`: the naira form with the exact kobo beside it (`₦155,000 (15,500,000 kobo)`),
because the drawer is part of the console but is neither the tape nor the inspector. Suggested spec fix: list Break It
beside the tape and inspector in R19.6.

## 12.1 Console "Deal state" ref was blank

`Console::render` passed the deal ref to the view as `ref`, but the component also has a public `$ref` property
(null until a deal is picked), and Livewire's property wins over view data, so the Deal state panel printed an empty ref and
the deal picker did not mark the current deal. The view variable is now `currentRef`. Not a spec error; recorded because it
surfaced while testing the seeded deal.
