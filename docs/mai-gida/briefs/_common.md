# MaiGida — Common Brief for All Hermes / Agent Lanes

Read `.kiro/specs/mai-gida/{requirements.md,design.md,tasks.md}` before writing any code.

## Non-Negotiable Architecture & Repo Rules

1. **Skeleton Boundary (`packages/warden-kobo` vs `mai-gida/`):**
   - `packages/warden-kobo/` knows ONLY neutral roles (`proposer`, `approver`, `buyer`, `seller`, `carrier`, `origin`, `destination`, `resolver`). NEVER write MaiGida words (`tenant`, `landlord`, `agent`, `rent`, `maigida`) inside `packages/warden-kobo/`.
   - `mai-gida/` NEVER writes `kobo_*`, `deal_parties`, `wk_party_log`, `wk_grants`, `wk_invites`, `wk_carrier_links`, `wk_payout_accounts`, or `wk_phone_codes` directly.
   - `mai-gida/` acts on deals ONLY through `PartyGate` (`apply`, `approve`, `cancelDraft`, and code helpers) — NEVER call `Escrow::apply`, `Warden::approve`, or `Warden::cancelDraft` directly.
   - Letting transitions follow the legal machine: `funded` -> `dispatched` (`LogDispatch`) -> `arrived` (`LogArrival`) -> `completed_released` / `completed_rejected_refunded` (Row 18 `RejectNoReturn`, 0 to agent) / `disputed_pending_resolution`.
   - `mai-gida/` NEVER references, imports, or links to `WaybillSafe` or `InputRun` (R1.3).

2. **Money & Time Rules:**
   - Every monetary column is `BIGINT` ending in `*_minor` (integer kobo). NEVER use float or decimal for money.
   - All arithmetic on `*_minor` uses `WardenKobo\Kobo\Money::add/sub/mul` — NEVER raw `+ - * /` on `*_minor`.
   - All time comes from `WardenKobo\Clock` — NEVER `now()` or `Carbon::now()` in domain logic.
   - User-facing copy shows Naira (`*_display`) only; NEVER show the word `kobo` or raw kobo integers on user screens (only `/console` and `verify_ledger`).

3. **Laravel Separation of Concerns (`mai-gida/`):**
   - `declare(strict_types=1);` in every PHP file.
   - **Thin controllers:** Controllers ONLY accept a dedicated `FormRequest` (`app/Http/Requests/Api/`), call an injected `Service` (`app/Services/<Domain>/`), and return an `API Resource` (`app/Http/Resources/`). Zero queries or business logic in controllers.
   - Authorization lives in `app/Policies/`. Interfaces in `app/Contracts/`. Backed enums in `app/Enums/`.
   - Standard JSON envelope (`design.md` §8):
     - Success: `{"ok": true, "data": {...}, "meta": {"workspace": "sandbox|live"}}`
     - Error: `{"ok": false, "error": {"code": "...", "message": "...", "fields": {...}}}`
   - MCP tools (`app/Mcp/**`): `DraftGateway` + read-only queries ONLY; register in `McpRegistry`; never name denied words (`approve`, `pay`, `code`, `account`, `payout`, etc.).

4. **Flutter Separation of Concerns (`mai-gida/mobile/`):**
   - Feature-first folders: `lib/features/<feature>/{data,providers,presentation}/`.
   - **Repository pattern:** Screens -> Riverpod 3 Providers -> Repositories -> Dio (`dioProvider`). Zero direct HTTP calls in screens.
   - Use `package:material_ui/material_ui.dart` (Flutter 3.50.1) and `TubaliTokens` only (no raw literal colors).
   - Tubali UX craft: thumb-zone docks (`TubaliThumbDock`), 4-tab bottom nav (`Explore`, `Holds`, `Check`, `Inbox`), zero colored left-border stripes on Inbox cards, native inline rule strips (no sparkle icons or AI badges), `HapticFeedback`, respecting `MediaQuery.disableAnimations`.

5. **Testing & Hygiene:**
   - Red-first on PostgreSQL: write the named test, watch it fail, then implement.
   - NEVER use `wk_dev_*` in tests; use a lane-private Postgres DB via `DB_DATABASE=wk_lane_<name>`.
   - NEVER edit `.kiro/hooks/**`, `.kiroignore`, or `tasks.md` inside a Hermes lane (Kiro owns verification & ticking after review).
   - Run narrow Pest tests + `SkeletonBoundaryArchTest` (or `flutter analyze && flutter test` for Flutter) before committing cleanly in your lane worktree.

## Card Protocol (every Hermes lane)

- Work only inside your lane worktree (`.worktrees/<lane>`, branch `mg/<lane>`) and only on the files your tasks name. Kiro already ran `docs/mai-gida/briefs/_lane-setup.sh <lane>`.
- Env: `DB_DATABASE=wk_lane_<lane>` for dev, `DB_DATABASE=wk_lane_<lane>_test` for `composer test`. Never `wk_dev_*`, never `wk_mai_gida_test`.
- Red first: put the failing test output in a card comment, then implement. One commit per task (`MaiGida M1.1: ...`) on `mg/<lane>`. Never push. Never edit `packages/warden-kobo/`; if you need a package change, `block` the card and say what and why.
- Do not tick the spec task list, and do not touch `.kiro/`, `docs/devlog.md` or hooks.
- Finish with `hermes kanban complete`. The summary lists: commit SHA(s), the exact test commands you ran and their pass counts, the `SkeletonBoundaryArchTest` result, and anything you did not do. If a spec section is ambiguous, `block` with the question; do not guess on money, party or MCP rules.

## Lessons from the Batch 1 review (checked mechanically by Kiro; do not repeat)

- Never call `now()` or `Carbon::now()` in `app/`. Use `Clocks::forWorkspace($workspaceId)->now()` (or `Clocks::base()` with no workspace).
- Never insert into `users`, or any package table, from the app. Accounts come from the package `Accounts`. An external or unclaimed listing has a null owner; do not invent a placeholder user.
- Renamed design columns in migrations (`state` for `state_code`, `disco` for `disco_code`, `bank` for `bank_code`, and so on) are fixed. Use the migration's names, never the design's, and never rename a column without a card comment first.
- Final greps that must return nothing for your diff: `now()`, `Carbon::now`, `DB::table('users')`, `Escrow::apply`, `Warden::approve`, `WaybillSafe`, `InputRun`.
