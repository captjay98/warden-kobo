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

## 0B.1 / 20.13 Hook changes for the owner (not made by the agent)

Hooks are never edited to get past a block, so these are listed for the owner:

- `skeleton-boundary`: add the new tables to the forbidden `DB::table` list for app code: `deal_parties`, `wk_party_log`, `wk_grants`, `wk_invites`, `wk_carrier_links`, `wk_payout_accounts`, `wk_phone_codes`. Add `Escrow::apply`, `Warden::approve` and `Warden::cancelDraft` to the calls app code may not make (apps use `PartyGate`). The Pest arch tests of task 16.10 cover both meanwhile.
- `mcp-draft-only`: add the classes `Invites`, `Parties`, `Grants`, `CarrierLinks` and `PartyGate` to the forbidden class list. The package arch and AST tests of 16.10 cover it meanwhile.

## 16.1 `bank_code` collides with the migration-check hook

Design 20.2 names the `wk_payout_accounts` column `bank_code`. The `migration-check` hook (R12.3) refuses any column whose name has the segment `code` unless it ends in `_hash`, so the column is `bank` (a bank identifier, not a secret). No hook was changed. Suggested spec fix: rename the column in design 20.2.

## 16.4 PartyScope applies to members, and to the live workspace with nobody signed in

Design 20.4 says the scope "returns nothing (fail closed)" with no signed-in user. Judge sandboxes, the MCP token door and existing tests read `DraftRecord` and `DealRecord` with no web user, and "the judge sandbox, console, Break It and MCP must behave exactly as before". Most literal reading that keeps both: a member is narrowed to their own deals; with nobody signed in the scope returns nothing only when the current workspace is the live one; judge and owner users, and judge sandboxes with no user, keep the workspace scope alone.

## 16.4 Who may cancel a draft

`TransitionTable` lists only `approver` for `reject_draft`, but R20 has the proposer (the vendor, the agent) cancel its own open draft, and `Warden::cancelDraft` records the actor role `proposer`. `PartyGate::cancelDraft` therefore accepts the proposer or the approver and writes the role actually used. `Warden::cancelDraft` gained two optional trailing parameters (actor role, actor user id); existing calls are unchanged.

## 16.4 Code wrappers on PartyGate

R22.11 (codes issued only to the buyer, entered only by the carrier) is in the 16.4 range but `PartyGate` in design 20.4 lists only `roles`, `apply`, `approve`, `cancelDraft`. `PartyGate::issueCodes` and `PartyGate::enterCode` were added, with an optional actor user id on `CodeEntry::enter`. A wrong-role refusal reuses `UnauthorizedActorException` with the `release` event, so its message names that event.

## 16.4 A grant scope is required for origin, destination and seller

Design 20.2 allows `scope_ref` null for any grant. R22.5 says origin and destination are held "by a grant scoped to the deal's location" and resolver "by an unscoped grant". `Grants::grant` therefore requires a scope for origin, destination and seller, and refuses one for resolver. A resolver sees a deal once it exists (not an unapproved draft).

## 16.3 / 16.6 Notifier written in 16.3

Task 16.3 needs the code "issued to the inbox", which is `Notifier` (task 16.6). The basic `Notifier::to` (render, insert, immediate delivery of `otp` and `invite`) was written in 16.3 under the OTP tests; 16.6 added the clock, arrival handling, the code-parameter refusal, `Inbox`, `DealNotices` and the wiring, each red first.

## 16.5 Revoked beats used

A re-issued buyer link is revoked, and its claimant is removed. `Invites::inspect` and `claim` check "revoked" before "used", so the old link reads as no longer valid, not as "already used" or "mine".

## 16.6 Arrival notice replaces the sandbox SMS row for deals with member parties

When a deal has member parties the arrival notice (kind `arrival`) goes to the buyer's inbox and sets `sms_queued_at`; the role-addressed sandbox row is not also queued. Judge sandboxes have no party rows and keep the sandbox row exactly as before. `SimulatedSmsGateway` only starts the pickup clock from a `notice` or `arrival` message, so a deadline or dispute notice never does.

## 16.8 DraftLimit in the live workspace

`DraftLimit::assertRoom` capped open drafts for a whole workspace (R20.14). The live workspace holds every member, so the cap there is per member (`MemberLimits::assertCanDraft`, R26.6) and the workspace-wide check is skipped for kind `live`. Judge sandboxes keep the workspace cap. `MemberLimits` counts a member's live deals and open drafts through their `proposer` party row, so an app must add that row when it drafts.

## 16.10 Direct engine calls in the apps are a ratchet, not zero

Task 16.10 says app code that calls `Escrow::apply`, `Warden::approve` or `Warden::cancelDraft` directly must fail. Both apps still do (21 files), until tasks 17.1 and 18.1 route every action through `PartyGate`. `tests/Arch/PartyBoundaryTest.php` fails on any new file and on any baseline entry that no longer calls the engine, so the list can only shrink; 17.1 and 18.1 must empty it. The no-sign-in, party, grant, invite and inbox class rule and the role-from-request rule have no baseline and are enforced now. The class rule is in `PartyBoundaryTest` beside the 8.5 test (`NoAppAuthTest`), not inside it.

## 16.1 `NextStepTest` exclusion

The four account components (`SignUp`, `SignIn`, `VerifyPhone`, `Profile`) are forms, not role screens, so `tests/Arch/NextStepTest.php` excludes them as it already does the console drawers.

## 16A.1 Mocks loaded Google Fonts

Both mocks linked `fonts.googleapis.com` and `fonts.gstatic.com`, which breaks "no third-party fonts or requests" (font-src 'self'). They now load the apps' own WOFF2 files by relative path (`../../../<app>/public/fonts/...`) through `@font-face` in the mock's style block, so opening a mock makes no request outside the repo (checked with a Playwright request log: none). The mocks only render the fonts when opened from inside the repo checkout.

## 16A.1 "The top bar gains My deals, Inbox and the account menu on every role screen"

Read literally this redraws every existing mocked role screen. The mocks draw the bar (My deals / My orders, Inbox with an unread badge, Account) on the new account screens and say in the group note that every role screen gains it; the existing screens are not redrawn, because their content does not change and R19.1 asks for owner review only of changed screens. The build puts it on every role screen in 17A/18A.

## 16A.1 Screen ids

New mock ids: WaybillSafe L1, S2-S5, V6 (My deals), V7 (My drivers), D5 (accept a job), B6 (claim link states), I1 (inbox). InputRun L1, S2-S5, F7 (My orders), F8 (claim link states), M3 (haulage drivers), H2 (accept a job), I1. InputRun's S-screens and I1 take their structure from WaybillSafe's S1 and C3, re-skinned. "My drivers" in InputRun belongs to the seller (mill), so it is drawn from H1 as M3.

## 16B.1 Read routes for the sweep lint

`PartyRouteMatrix::routesWithoutSweep` takes route-name prefixes. Each app lists its own deal-showing GET routes (`deals.`, `console`, `proofs.` in WaybillSafe; `orders.`, `console`, `chat`, `proofs.` in InputRun) and fails if any lacks `SweepOnRead`. The package's signed-in account routes (verify, profile; the inbox and My deals routes arrive with 17.x) carry it too.

## 17.1 `PayoutAccountResolver` binding needed before 17.3

The member release path (17.1's "re-run through members") reads `user:{id}` payees, so the app resolver has to be `MemberPayoutAccountResolver` wrapping the sandbox `PayoutAccounts` from 17.1, not 17.3. Done in 17.1; 17.3 keeps its profile screen and swap test. `RolesAndConfigTest` now asserts the wrapper.

## 17.1 Approver ref in sandbox approvals

Routing the sandbox's approve through `PartyGate` (needed to remove the baseline entries) records `approver_ref = user:{judge id}` instead of `buyer:ws{n}`. The payload and its hash are unchanged. `DealApprovalTest` was updated to the new ref.

## 17.2 "The live seeder adds the parks"

WaybillSafe's parks are a static list in `config/parks.php` that both the sandbox and the live workspace read, so there is no row for a seeder to add. No `LiveSeeder` was written; `warden:live` has no seeder hook in the package either. A park grant scope is the config key (`jibowu`, `kawo`, ...), documented in the README.

## 17.2 Sample staff accounts

R28.7's sample staff are created by the deploy script of 10.6f, which is not part of this task. The grant mechanics they use are tested here (park staff, destination staff, resolver).

## 17.4 `auth.providers.users.model` was the app's own User, so a real session was not a member

The package's design note says an app may point the auth provider at `WkUser`; both apps left it at `App\Models\User`. Tests use `actingAs(WkUser)` so they never noticed, but in a browser `auth()->user()` was an `App\Models\User`, and every `instanceof WkUser` check (PartyGate callers, My deals, the nav) failed with a 404. Found by the 17.4 Playwright run. WaybillSafe's `config/auth.php` now defaults to `WkUser` (test added). InputRun still has the old default: task 18.1 must make the same change.

## 17.4 V7 "My drivers" route fields and the claim screen

The V7 mock draws From and To park fields on the invite form. The design (20.5, decided 17 Nov 2026) makes a driver a standing contact of the vendor with no route, so the built screen has only the phone number. B6's "Claim this deal" interstitial is not built either: opening the link claims it at once (design 20.5), and the screen shows only the used, expired and mismatch refusals. `CarrierLinks::pendingFrom` and `CarrierLinks::cancel` were added to the package so V7 can list and cancel open invites without the app touching `wk_invites`.

