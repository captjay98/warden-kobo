# Requirements: Deal deadlines (per-deal windows)

Extends R5.1, R6.1, R9, R14.1, R14.2, R15.3, R19.8, R20.19 and R27 of `.kiro/specs/warden-kobo/` (not edited). Source: owner decision of 20 Nov 2026 ("use the most realistic thing": WaybillSafe must feel like a real product, and a Lagos to Kano trip can take longer than 72 hours). IDs `DL-R<n>.<m>` are stable; never renumber. Money is integer kobo; time is the Clock; roles are neutral. Applies to the package and both apps.

## Glossary

- **Step**: one of the five deadline kinds the package already has: `dispatch` (in `funded`), `transit` (in `dispatched`; "arrives" on screen), `pickup` (in `arrived`, from the arrival message), `return` (in `rejected_in_return_transit`), `collection` (in `return_at_origin`).
- **Window**: the whole number of hours one step may take on one deal. **Windows**: the five together.
- **Default**: a window's config value (today 24, 72, 48, 72, 48 hours), or in WaybillSafe the route's transit default.
- **Bounds**: the configured minimum and maximum hours a proposer may choose for an adjustable step.
- **Route**: a deal's origin and destination park (WaybillSafe). **Tier**: same city, same region or cross-country.
- **Legacy deal**: a deal whose payload has no windows (payload version 1).

## DL-R1. Windows are terms the approver approves

**User story:** As a buyer, I want the deadlines to be part of what I approve, so nobody can stretch them after I pay.

1.1 EVERY new draft payload SHALL carry `windows_hours` with exactly the five steps, each a positive whole number of hours, and SHALL carry `version: 2`.
1.2 THE payload hash SHALL cover the windows: the same terms with any one window changed SHALL give a different hash.
1.3 WHEN the approver approves, THE package SHALL store the deal's windows from the approved, hash-checked payload in the same transaction as the approval and the hold.
1.4 AFTER approval, NOTHING SHALL change a deal's windows: no amend action is added, revising an approved draft stays refused, and the database SHALL refuse an update of a deal's stored windows.
1.5 IF the stored payload's windows are changed after approval, THEN THE deal's deadlines SHALL stay at the approved windows, and THE next payout SHALL be refused by `Warden::execute` with zero ledger rows, as for any other payload change (R5.3, R5.5, R6.8).

## DL-R2. Route defaults (WaybillSafe)

**User story:** As a vendor, I want a sensible delivery window for my route already filled in, so a Lagos to Kano parcel is not held to a Lagos to Ibadan clock.

2.1 EACH park in `waybill-safe/config/parks.php` SHALL have a region, and THE file SHALL hold one table of default transit hours per tier: same city, same region, cross-country.
2.2 THE tier of a route SHALL be same city when both parks are in one city, same region when both parks are in one region, and cross-country otherwise; every route SHALL have exactly one tier.
2.3 A new deal's default transit window SHALL be its route's tier value; its default dispatch window SHALL be the config default.
2.4 THE default numbers SHALL be recorded as assumptions, each with a one-line reason (road time, waiting for a vehicle to fill, buffer), marked for the owner to adjust (design §2); NO screen or document SHALL present them as measured travel times.
2.5 EVERY tier value SHALL lie within the transit bounds.

## DL-R3. The proposer may adjust within bounds

**User story:** As a vendor, I want to set a longer or shorter window when I know my route, without being able to hold a buyer's money for weeks.

3.1 THE package config SHALL give each adjustable step a minimum and a maximum number of hours; an app MAY override them in its own config.
3.2 THE adjustable steps SHALL be dispatch and transit; WHEN creating a deal, THE proposer MAY set each to a whole number of hours within its bounds.
3.3 THE pickup, return and collection windows SHALL be the config defaults at drafting time and SHALL still be written into the payload; a different value SHALL be refused.
3.4 IF a window is outside its bounds, not a whole number, or names an unknown step, THEN THE package SHALL refuse the draft and write no row, whichever door sent it (form, in-app agent, MCP).
3.5 A later config change SHALL NOT change the windows or the deadlines of an approved deal.

## DL-R4. Deadlines come from the deal's own windows

**User story:** As any party, I want the clock on each step to be the one we agreed, so the sweeper acts when the deal says.

4.1 WHEN a deal enters `funded`, `dispatched`, `rejected_in_return_transit` or `return_at_origin`, or its arrival message is delivered, THE deadline SHALL be the Clock's time plus that deal's window for the step.
4.2 THE sweeper, sweep-on-read and the Time Machine SHALL apply each deadline at the deal's stored deadline on the workspace's own Clock, with the same keys and idempotency as today (R9.3, R27.7).
4.3 THE 17 rows of the TransitionTable (R6.1), the events, the payout plans, the draft expiry (R5.7) and the Time Machine steps (24, 48, 72 hours) SHALL be unchanged; only the source of a deadline's duration changes.
4.4 TIME SHALL come from the Clock classes only; no `now()` or `Carbon::now()` SHALL appear under `src/Escrow`, `src/Warden` or `src/Kobo`.
4.5 THE package SHALL name only the neutral steps and roles; parks, regions and routes SHALL live in the app, and an app SHALL NOT compute or write a deadline itself.

## DL-R5. Deals without windows behave as today

5.1 A legacy deal SHALL take every duration from config at the moment its deadline is set, exactly as today.
5.2 THE existing package deadline tests SHALL pass unchanged; THE only existing assertions that change are those listed in design §9, each because of DL-R1.1, DL-R2.3, DL-R8.1 or DL-R10, and none SHALL be weakened.

## DL-R6. WaybillSafe buyer screens show the deal's windows

**User story:** As a buyer, I want to read the deadlines before I pay and see them while I wait.

6.1 THE pay screen (B1) SHALL show the deal's dispatch, transit and pickup windows in plain words, read from the payload, above the pay button.
6.2 THE tracking screen (B2) and the codes screen (B3) SHALL show the deal's own windows beside the running deadline.
6.3 EVERY line that names a step's duration SHALL come from `lang/en/outcomes.php` or `lang/en/next.php` with the duration filled from the deal's windows (or, on a page about no one deal, the config default); NO view or lang file SHALL hard-code an hour or day count for a step. Role names in those lines SHALL come from `config/roles.php`.
6.4 A legacy deal's screens SHALL show the config defaults.

## DL-R7. WaybillSafe new-deal form

**User story:** As a vendor, I want to see and, if needed, change the times before I send the link.

7.1 THE new-deal form (V1) SHALL show the route's default dispatch and transit windows in plain words, for example "Hand it to a driver within 1 day; arrives within 4 days", and SHALL update them when either park changes.
7.2 THE form SHALL offer a way to change the dispatch and transit windows that offers only values within the bounds; a value outside them sent to the server SHALL be refused and SHALL write no draft.
7.3 WHEN a park changes, THE two windows SHALL reset to the new route's defaults.
7.4 THE form's payout and "what happens next" lines SHALL read the draft's windows.
7.5 THE screens of DL-R6, DL-R7 and DL-R9.3 SHALL be built to their mocks first (V1, B1, B2, B3, F2), 390px first, checked at 360px, targets at least 44px, no text below 12px, tokens only, status never by colour alone.

## DL-R8. MCP stays draft-only

8.1 `draft_deal_link` and `quote_deal` MAY accept `dispatch_hours` and `transit_hours`, optional whole numbers within the bounds; an omitted one SHALL be the route default.
8.2 THE same terms and windows SHALL give the same payload and hash from the form, the in-app agent and MCP (R20.19).
8.3 A value outside the bounds SHALL be refused by field name and SHALL write no draft.
8.4 NO tool, resource or prompt SHALL approve, execute or change an approved deal's windows; the `mcp-draft-only` hook and its arch test SHALL stay green.
8.5 THE deal-rules text SHALL state each step's default and bounds, and that each deal carries its own approved windows.

## DL-R9. InputRun

9.1 EVERY new InputRun order payload SHALL carry the five windows from the config defaults and `version: 2`.
9.2 THE in-app agent and the MCP order tools SHALL offer no window field; a window in their input SHALL be refused by field name.
9.3 THE farmer SHALL see the order's windows on the approve screen (F2) before approving; the depot-return and About lines SHALL read the deal's windows or the config defaults, never a literal hour count.
9.4 InputRun SHALL gain no window editing screen.

## DL-R10. Landing copy

10.1 UNTIL task D4.2 is green, THE WaybillSafe landing SHALL NOT claim that windows are set per deal.
10.2 THEN THE landing SHALL say that the vendor sets a delivery window the buyer agrees to before paying, and SHALL NOT state one transit time as a rule for every deal.
10.3 ANY window number on the landing SHALL be read from config and called a default.

## Traceability

| requirement | design | tasks |
|---|---|---|
| DL-R1 | 3, 4, 10 | D1.2, D1.3, D1.5 |
| DL-R2 | 2, 6.1 | D2.1 |
| DL-R3 | 2, 3, 6.2 | D1.1, D1.2, D1.4, D1.5, D2.1 |
| DL-R4 | 5, 10 | D1.4, D1.5, D2.1, D4.1 |
| DL-R5 | 3, 9 | D1.1, D1.4, D1.5, D4.2 |
| DL-R6 | 6.4, 6.5 | D2.3, D4.1 |
| DL-R7 | 6.3 | D0.1, D2.2, D4.2 |
| DL-R8 | 7 | D1.4, D2.4 |
| DL-R9 | 8 | D0.1, D3.1 |
| DL-R10 | 12 | D5.1 |

## Change record

| date | what | why | who |
|---|---|---|---|
| 21 Nov 2026 | Spec created. Extends R5.1, R6.1, R9, R14.1, R14.2, R15.3, R19.8, R20.19 and R27. The hours quoted in R6.1 and base design 6.1 become the windows of a legacy deal and the defaults of a new one; a version 2 deal uses its own approved windows. The 17-row TransitionTable, the Time Machine steps and the draft expiry are unchanged. The base spec is not edited. | Owner decision 20 Nov 2026: deadlines become terms of each deal, with route defaults and vendor adjustment within bounds | owner |

