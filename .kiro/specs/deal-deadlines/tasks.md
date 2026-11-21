# Implementation Plan: Deal deadlines (per-deal windows)

Implements `requirements.md` (DL-R1 to R10) per `design.md` (sections cited as §n; properties DP1 to DP7). Every behaviour task is red first on PostgreSQL: write the named test, watch it fail, then implement. Tests live in `packages/warden-kobo/tests/` unless a task names an app. Each run uses its own databases, never `wk_dev_*`; the package suite runs with `COMPOSER_PROCESS_TIMEOUT=0`.

## Tasks

## D0. Mock first

- [ ] D0.1 Draw the windows in the mocks, tokens only: V1 (the route's summary line and the closed "Change the times" disclosure with two selects), B1 (the Deadlines block in the waybill ticket, above the pay button), B2 (the same block beside the next step), B3 (the pickup line before the arrival message) in `docs/ui/mocks/waybill-safe.html`, and F2 (dispatch, transit and pickup lines) in `docs/ui/mocks/input-run.html`; add the entries to `docs/ui/screens.md`. Red first: `tests/Arch/DealWindowsMockTest.php` ("both mocks hold the windows blocks on V1, B1, B2, B3 and F2 with no literal colour, no font size below 12px and no target under 44px"). Screenshots at 390 and 360 to `docs/ui/shots/<app>/DW-<screen>-mock-{390,360}.png`. (DL-R7.5, §6.3, §6.4, §8)

## D1. Package

- [ ] D1.1 `DealWindows`, `InvalidWindowException` and `deadline_bounds` in the package config. Red first: `tests/Unit/Escrow/DealWindowsTest.php` ("fills every missing step from the config defaults", "refuses an unknown step, a string, a float, zero and a negative by name", "refuses an adjustable step outside its bounds and a fixed step that is not its default", "every adjustable default lies inside its bounds", "a payload of version 1 or without windows_hours gives null"). (DL-R3.1 to R3.4, R4.5, R5.1, §2, §3)
- [ ] D1.2 `Warden::previewPayload` writes `windows_hours` and `version: 2`. Red first: `tests/Feature/PayloadWindowsTest.php` ("previewPayload writes version 2 and all five windows", "a window outside its bounds throws and writes no row", "a preview of a preview is unchanged", "changing one window changes the hash", "the DraftGateway refuses a bad window with zero draft rows"). Change on purpose: `tests/Unit/Escrow/PlannerProjectionTest.php` asserts `version` 2 (§9). (DL-R1.1, R1.2, R3.4, §3)
- [ ] D1.3 Snapshot on approval: migration for `escrow_deals.windows_hours` (CHECK and freeze trigger), `Deal::createFunded` takes the windows from the hash-checked payload, `Deal::$windows`. Red first: `tests/Feature/DealWindowsSnapshotTest.php` ("approve stores the payload's windows on the deal in the same transaction as the hold", "the dispatch deadline is the approval time plus the deal's dispatch window", "an UPDATE of windows_hours is refused by the database", "a version 1 payload leaves windows_hours null", "a refused approval writes no deal, no hold and no windows"). (DL-R1.3, R1.4, R5.1, §4)
- [ ] D1.4 Deadline writers read the deal's windows (`Escrow::transition`, `SimulatedSmsGateway`, `DeadlineRules::on`), and `DealRules` states each step's default and bounds. Red first: `tests/Feature/DealWindowsDeadlineTest.php` ("each of the five deadlines is set from the deal's own window", "the pickup deadline is sms_delivered_at plus the deal's pickup window", "a config change after approval does not move a version 2 deal", "a legacy deal follows config exactly as today", "the TransitionTable still has 17 rows", "no now() or Carbon::now() in the changed files") and `tests/Feature/DealRulesWindowsTest.php` ("the rules text gives each step's default and bounds and keeps the existing line starts"). The tests of §9 that must not change stay green. (DL-R1.5, R3.5, R4.1 to R4.4, R5.1, R5.2, R8.5, §5, §7)
- [ ] D1.5 Properties DP1 to DP7 with the seeded generator. Red first: `tests/Property/DealWindowsPropertyTest.php` ("DP1 deadlines equal the approved windows" through "DP7 preview is stable"). (DL-R1, R3, R4, R5, §10)

## D2. WaybillSafe

- [ ] D2.1 Route defaults and drafting: `config/parks.php` becomes `list` (each park with a `region`) and `transit_hours`; readers move to `config('parks.list')`; `App\Deals\Routes`; `DealDrafting` writes `windows_hours`. Red first: `waybill-safe/tests/Feature/RouteWindowsTest.php` ("every park has a region", "each of the 15 routes has one tier and its default lies inside the transit bounds", "Jibowu to Ojota is 24 h, Jibowu to Iwo Road 48 h, Jibowu to Kawo 96 h, Utako to Naibawa 48 h", "a draft with no times carries the route defaults", "a vendor time inside the bounds is kept and one outside is refused in plain words with no draft", "pickup, return and collection are the config defaults", "no file under app/ writes deadline_at or reads warden-kobo.deadlines"). Change on purpose: the `config('parks')` reads in `McpDealToolsTest` and `McpDealMoreToolsTest` (§9). (DL-R2.1 to R2.5, R3.2, R4.5, §2, §6.1, §6.2)
- [ ] D2.2 New-deal form (V1) to its mock: summary line, "Change the times" with bounded selects, reset on a park change, next-step and payout lines from the draft's windows. Red first: `waybill-safe/tests/Feature/CreateDealWindowsTest.php` ("Jibowu to Kawo shows the summary line with 1 day and 4 days", "changing a park resets both times to the new route's defaults", "the selects offer only values inside the bounds", "a snapshot edited to 500 hours is refused and writes no draft", "the next-step and payout lines read the draft's windows"). (DL-R7.1 to R7.5, §6.3)
- [ ] D2.3 Buyer screens and copy: B1, B2 and B3 to their mocks, the `outcomes.windows.*` and `outcomes.duration.*` keys, the About line, `WindowWords`. Red first: `waybill-safe/tests/Feature/DealWindowsScreensTest.php` ("the pay screen shows the dispatch, transit and pickup windows above the pay button", "a deal with a 3-day handover shows 3 days on the pay, tracking and codes screens", "a legacy deal shows the config defaults", "no view or lang file except landing.php names an hour or day count for a step"). Change on purpose: `EndToEndPathsTest` "dispatched -> disputed" at the route's 96 h (§9). (DL-R6.1 to R6.4, R7.5, §6.4, §6.5)
- [ ] D2.4 MCP: `draft_deal_link` and `quote_deal` take optional `dispatch_hours` and `transit_hours` within the bounds and return the windows in plain words. Red first: `waybill-safe/tests/Feature/McpDealWindowsTest.php` ("omitted times give the route defaults and the same hash as the form", "dispatch_hours 48 gives the same hash as the form set to 2 days", "a value outside the bounds is refused by field name and writes no draft", "both tools return the windows in plain words", "no tool can change an approved deal's windows"). Change on purpose: the `draft_deal_link` field list in `McpDealToolsTest` (§9). The `mcp-draft-only` hook stays green on the edited tools. (DL-R8.1 to R8.4, §7)

## D3. InputRun

- [ ] D3.1 InputRun windows: every order payload carries the five defaults; F2 to its mock shows them before approval; the depot-return and About lines read the windows or the defaults; no window field for the agent or MCP. Red first: `input-run/tests/Feature/OrderWindowsTest.php` ("every new order payload has version 2 and the five config defaults", "draft_order or revise_order with windows_hours or transit_hours is refused by field name", "the approve screen shows the order's windows above the approve button", "the depot-return line reads the deal's collection window", "no view or lang file except landing.php names an hour count for a step", "the route list gains no window editing route"). `FarmerFlowTest` stays unchanged. (DL-R9.1 to R9.4, R7.5, §8)

## D4. Browser and gates

- [ ] D4.1 Playwright. Red first: `e2e/specs/deadlines-waybill-safe.spec.ts` ("the pay screen shows the deal's windows above the pay button", "a vendor-set 2-day handover shows on the pay and tracking screens", "+72h then +24h moves a dispatched Jibowu to Kawo deal to dispute"). Change on purpose: the "+72h on a dispatched deal" step of `e2e/specs/walkthrough-waybill-safe.spec.ts` (§9). (DL-R4.2, R6.1, R6.2, R7.1, §5, §6.4, §9)
- [ ] D4.2 Full verification: `composer test` in the package (`COMPOSER_PROCESS_TIMEOUT=0`) and both apps, the D4.1 spec and both walkthrough specs, `php .kiro/hooks/tests/run.php`, the `browser-qa-matrix` skill on V1, B1, B2, B3 and F2 at 1440, 1024, 390 and 360px (InputRun also dark) with evidence under `docs/ui/shots/<app>/DW-*.png`, a check that no screen or document calls a default a measured travel time, then a devlog `[live]` entry. (DL-R1 to R9, R2.4, R5.2, R7.5)

## D5. Landing (last)

- [ ] D5.1 Update the WaybillSafe landing copy (whichever version is live, landing v4 if it has landed): the vendor sets a delivery window the buyer agrees to before paying; no transit time stated as a rule for every deal; any window number read from config and called a default; remove the `landing.php` exclusion from the D2.3 scan. Red first: `waybill-safe/tests/Feature/LandingWindowsCopyTest.php` ("the landing says the vendor sets a delivery window the buyer agrees to before paying", "the landing states no transit time as a rule for every deal", "any window number on the landing equals a config default and is called a default"); update the `MarketingLandingTest` pins without weakening them; then `composer test` in waybill-safe and `php .kiro/hooks/tests/run.php`. (DL-R10.1 to R10.3, §12)

## Task Dependency Graph

```json
{
  "waves": [
    { "id": 0, "tasks": ["D0.1", "D1.1"] },
    { "id": 1, "tasks": ["D1.2"] },
    { "id": 2, "tasks": ["D1.3", "D2.1"] },
    { "id": 3, "tasks": ["D1.4", "D2.4"] },
    { "id": 4, "tasks": ["D1.5", "D2.2", "D2.3", "D3.1"] },
    { "id": 5, "tasks": ["D4.1"] },
    { "id": 6, "tasks": ["D4.2"] },
    { "id": 7, "tasks": ["D5.1"] }
  ]
}
```

## Notes

- Hours are not money: whole numbers in JSON and `jsonb`, no `_minor`, never a float.
- Time comes from the Clock only. No hook, steering or base spec file is edited by these tasks.
- The defaults in design §2 are assumptions; the owner may change any number before or after D2.1 without a spec change other than the table and its change-record row.
- Cut order if short: the third check of D4.1, then DP7; never D1.3, D1.4 or DP2.

