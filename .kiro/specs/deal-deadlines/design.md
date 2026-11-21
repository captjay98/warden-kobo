# Design: Deal deadlines (per-deal windows)

Implements `requirements.md`. Reuses `DeadlineRules`, `DeadlineSweeper`, `SweepOnRead`, `Escrow::transition`, `SimulatedSmsGateway`, `Warden::previewPayload`, `Warden::approve`, `DealDrafting`, `OrderDrafting` and the MCP kit. No money rule changes. No base spec, steering or hook file is edited.

## 1. Where it lives

| piece | path | change |
|---|---|---|
| Defaults and bounds | `packages/warden-kobo/config/warden-kobo.php` | `deadlines` unchanged; new `deadline_bounds` (§2) |
| Windows value object | `src/Escrow/DealWindows.php`, `src/Escrow/InvalidWindowException.php` (new) | `defaults()`, `fromInput(array)`, `fromPayload(array): ?self`, `forDeal(Deal\|object): ?self`, `hours(step)`, `toArray()`, static `hoursFor(?self, step)` |
| Durations | `src/Escrow/DeadlineRules.php` | `hours($kind)` unchanged (the config reader); `on($state, $now, ?DealWindows $w = null)` |
| Payload | `src/Warden/Warden.php` `previewPayload` | writes `windows_hours` and `version: 2` (§3) |
| Snapshot | `src/Escrow/Deal.php` (`createFunded(..., ?DealWindows $w = null)`, new nullable `windows` property); migration `2026_11_21_000001_add_windows_to_escrow_deals.php` | §4 |
| Deadline writers | `Escrow::transition`, `SimulatedSmsGateway` (pickup on delivery) | read the deal's windows (§5) |
| Rules text | `src/Queries/DealRules.php` | default and bounds per step (§7) |
| Duration words | `src/Escrow/WindowWords.php` (new) | `duration(int $hours): string` through the app's `outcomes.duration.*` |
| WaybillSafe routes | `config/parks.php` (`list`, `transit_hours`), `app/Deals/Routes.php` (new) | §6.1 |
| WaybillSafe drafting | `app/Deals/DealDrafting.php` `terms()` and `memberTerms()` | `windows_hours` (§6.2) |
| WaybillSafe screens | `CreateDeal`, `DealApproval`, `DealTracking`, `ParcelArrived` and their views; `lang/en/outcomes.php`, `lang/en/about.php` | §6.3, §6.4 |
| WaybillSafe MCP | `app/Mcp/Tools/DraftDealLink.php`, `QuoteDeal.php` | §7 |
| InputRun | `order-approval` and `depot-return` views, `lang/en/outcomes.php`, `lang/en/about.php`; no drafting change | §8 |

`DealWindows`, `WindowWords` and `DeadlineRules` read config and the given values only; none reads the time. The deadline instant is computed by the callers that already hold the Clock, as today. `Deal::DISPATCH_DEADLINE_HOURS` is unused today (its definition is the only match) and is left alone.

## 2. Default windows and bounds (assumptions for the owner to adjust)

None of these numbers is measured. Road distances are rough and were not checked against a source for this spec.

Package, neutral, `config/warden-kobo.php`:

```php
'deadlines' => ['dispatch' => 24, 'transit' => 72, 'pickup' => 48, 'return' => 72, 'collection' => 48], // unchanged
// Hours a proposer may choose per step (DL-R3). A step not listed is fixed at its default.
'deadline_bounds' => [
    'dispatch' => ['min' => 12, 'max' => 72],
    'transit' => ['min' => 12, 'max' => 168],
],
```

| step | default | bounds | set by | reason (assumption) |
|---|---|---|---|---|
| dispatch | 24 h | 12 h to 72 h | proposer | Reaching the park and buying a waybill fits in a day; 3 days covers a weekend or a market-day wait; the buyer's money waits no longer before anything moves. |
| transit | route tier | 12 h to 168 h | proposer | Tiers below; 7 days caps how long money sits while a parcel is on the road. |
| pickup | 48 h | fixed | config | Unchanged; it protects the buyer's time to inspect. |
| return | 72 h | fixed | config | Unchanged. |
| collection | 48 h | fixed | config | Unchanged. |

Worst case before an automatic outcome: 72 + 168 + 48 = 288 hours (12 days). A dispute stops the clocks and goes to a person, as today.

WaybillSafe regions (a road region for default windows only, not a geopolitical zone; Abuja, Kaduna and Kano sit on one highway corridor):

| park | city | region |
|---|---|---|
| `jibowu`, `ojota` | Lagos | `south_west` |
| `iwo_road` | Ibadan | `south_west` |
| `utako` | Abuja | `north` |
| `kawo` | Kaduna | `north` |
| `naibawa` | Kano | `north` |

| tier | routes in the list | default transit | reason (road time + waiting to fill + buffer) |
|---|---|---|---|
| `same_city` | Jibowu to Ojota | 24 h | Under 3 hours on Lagos roads, a local bus within hours, the rest as buffer for a next-day handover. |
| `same_region` | Jibowu or Ojota to Iwo Road; Utako, Kawo and Naibawa among themselves (5 routes) | 48 h | About 2 to 7 hours on the road (roughly 130 to 450 km), up to a day for a shared bus to fill, most of a day for checkpoints and breakdowns. |
| `cross_country` | any `south_west` park to any `north` park (9 routes) | 96 h | About 10 to 18 hours on the road (Lagos to Kano roughly 1,000 km), often an overnight stop or a change of vehicle, up to a day to fill a long-distance bus, about two days for breakdowns, checkpoints and a late arrival log. |

The 15 routes are symmetric. The reference route Jibowu to Kawo becomes 96 h (it was 72 h).

## 3. Payload version 2 and `DealWindows`

```json
"version": 2,
"windows_hours": {"collection": 48, "dispatch": 24, "pickup": 48, "return": 72, "transit": 96}
```

Hours are not money: plain JSON integers, no `_minor`. `Canonical` sorts the keys.

- `DealWindows::fromInput(array $given)` starts from `defaults()` (config `deadlines`) and, for each given key, refuses an unknown step, a value that is not a PHP `int` (a string `"24"` or a float is refused, as for kobo), an adjustable step outside `[min, max]`, and a fixed step that differs from its default. It throws `InvalidWindowException` (extends `InvalidArgumentException`) naming the step and its bounds in neutral words; apps turn it into plain words. It writes nothing.
- `Warden::previewPayload($input)` adds `'windows_hours' => DealWindows::fromInput($input['windows_hours'] ?? [])->toArray()` and `'version' => 2`. Previewing its own output under the same config returns the same array (the heist re-previews stored payloads).
- `DealWindows::fromPayload(array $p): ?self` returns null when `version` is below 2 or `windows_hours` is missing (legacy). Otherwise it checks the shape (five positive integers) and does not re-check bounds, so an approved deal keeps its windows when bounds change later (DL-R3.5).
- `DealWindows::hoursFor(?self $w, string $step): int` is `$w?->hours($step) ?? DeadlineRules::hours($step)`: a legacy deal reads config when its deadline is set, exactly as today (DL-R5.1).

## 4. Approval snapshot

Migration: `escrow_deals.windows_hours jsonb null`, a CHECK that it is null or an object whose five step keys are positive integers, and a trigger `wk_freeze_deal_windows` (BEFORE UPDATE) that raises when `OLD.windows_hours IS DISTINCT FROM NEW.windows_hours`. The column is written once, on insert.

`Warden::approve` already checks, under the draft-row lock, that the approved hash is the stored hash and that the stored payload still hashes to it. It then passes `DealWindows::fromPayload($payload)` to `Deal::createFunded`, which writes `windows_hours` on insert and sets the dispatch deadline to the Clock's time plus `hoursFor($w, 'dispatch')`. This stays one transaction with the approval and the hold; any failure rolls all of it back.

Why a snapshot instead of reading the draft at each step: `dispatch`, `arrive`, `return_logged` and SMS delivery move no money, so `Warden::execute` (which recomputes the hash) does not run on them. Reading windows from the draft row there would let a tampered window move a deadline. The snapshot comes from the hash-checked payload, and the trigger keeps it fixed. A tampered draft payload is still caught by the next payout (R5.3): zero rows, and the deal goes to dispute (R6.8).

## 5. Deadline writers

Every place that sets `deadline_at` today, and nothing else:

| writer | today | after |
|---|---|---|
| `Deal::createFunded` | config `dispatch` | `hoursFor($w, 'dispatch')` |
| `Escrow::transition` | `DeadlineRules::on($to, $now)` | `DeadlineRules::on($to, $now, $deal->windows)` |
| `SimulatedSmsGateway` on delivery | config `pickup` | `hoursFor(DealWindows::forDeal($deal), 'pickup')` |

`DeadlineSweeper`, `SweepOnRead`, `TransitionTable` and `Workspace::advance` are not changed. The sweeper still selects `deadline_at <= clock now` and uses the key `sweep:{deal}:{state}:{deadline_at}`, so a deal's own deadline is what fires it. The `Deal` constructor and `DeadlineRules::on` gain a trailing optional parameter, so existing callers and tests compile unchanged.

## 6. WaybillSafe

### 6.1 `config/parks.php`

```php
return [
    'list' => [
        'jibowu' => ['name' => 'Jibowu Motor Park', 'short' => 'Jibowu', 'city' => 'Lagos', 'region' => 'south_west'],
        // ... the other five as today, each with its region from §2
    ],
    // Default transit hours by tier (DL-R2). Assumptions for the owner to adjust: design §2.
    'transit_hours' => ['same_city' => 24, 'same_region' => 48, 'cross_country' => 96],
];
```

Every reader of `config('parks')` moves to `config('parks.list')`: `DealDrafting`, `Livewire/Concerns/FindsDeal`, `CreateDeal`, `DealApproval`, `Mcp/Resources/VendorProfileResource`, `Mcp/Tools/DraftDealLink`, `Mcp/Tools/ListParks`, and the tests `McpDealToolsTest` and `McpDealMoreToolsTest`. `App\Deals\Routes` gives `tier($origin, $destination)` and `defaultWindows($origin, $destination): array{dispatch: int, transit: int}`.

### 6.2 Drafting

`DealDrafting::terms()` and `memberTerms()` add `'windows_hours' => ['dispatch' => $dispatch, 'transit' => $transit]`, where each is the vendor's value (`dispatch_hours`, `transit_hours`, integers) or the route default. Only these two keys are sent; `previewPayload` fills the fixed three. Every drafting path (form, `draftVia`, `draftViaForMember`) already goes through `terms()` and `previewPayload`, so the hash rule of R20.19 holds. `InvalidWindowException` becomes one plain sentence, for example "Choose a handover time between 12 hours and 3 days."

### 6.3 Form (V1)

`CreateDeal` gains `public int $dispatch_hours` and `public int $transit_hours`, set in `mount()` and in `updatedOrigin()` and `updatedDestination()` to the route defaults (DL-R7.3). The side panel shows `outcomes.windows.summary` with both durations. A closed disclosure, "Change the times", holds two selects whose options come from the bounds: the minimum, then each whole day up to the maximum (handover: 12 hours, 1, 2 or 3 days; delivery: 12 hours, 1 to 7 days). The "What happens next" step and the pickup sentence read the quote's payload windows. The values are not secrets and may sit in the Livewire snapshot; the server checks them again (§3), so an edited snapshot is refused and writes no draft.

### 6.4 Buyer screens

- B1 (`deal-approval`): a Deadlines block in the waybill ticket under the route, three lines (`outcomes.windows.dispatch`, `.transit`, `.pickup`) filled from `DealWindows::fromPayload($payload)` (legacy: the defaults). It replaces the hard-coded "No driver handover within 24 hours?" line and sits above the pay button.
- B2 (`deal-tracking`): the same block from the deal's stored windows, beside the existing next step and its time.
- B3 (`parcel-arrived`): `outcomes.windows.pickup` before the arrival message is delivered; the existing countdown after.
- V1 and `about.php`: the "within 24 hours" and "48 hours after the parcel arrives" sentences take `:duration` from the draft's windows, or from the config default on About (a page about no one deal).

Lang keys in `waybill-safe/lang/en/outcomes.php` (final copy is drawn in the mock at D0.1; role words come from `config/roles.php`):

```php
'windows' => [
    'summary' => 'Hand it to a :driver within :dispatch; arrives within :transit',
    'dispatch' => 'The :vendor hands it to a :driver within :duration, or you get all :amount back',
    'dispatch_vendor' => 'You hand the parcel to the :driver within :duration, or the :buyer gets everything back',
    'transit' => 'It arrives at :park within :duration of the handover',
    'pickup' => 'After the arrival message you have :duration to check it and give a code',
    'pickup_vendor' => 'You are paid when the :buyer gives the release code, or :duration after arrival if they do nothing',
],
'duration' => ['hours' => '{1} :count hour|[2,*] :count hours', 'days' => '{1} :count day|[2,*] :count days'],
```

`WindowWords::duration(int $hours)` says whole days when the hours divide by 24, hours otherwise, through `trans_choice`.

### 6.5 Next steps

The `next.php` lines keep `:when`, the deadline instant, which now comes from the deal's own window. No line gains a literal duration.

## 7. MCP (draft-only)

- `DraftDealLink::fields()` and `QuoteDeal::fields()` add `dispatch_hours` and `transit_hours` as `Field::integer($description, $min, $max, required: false)`, with min and max read from `warden-kobo.deadline_bounds`. Strict input refuses an out-of-range value or an unknown field by name before any draft (R20.5).
- Both tools return `windows`: the dispatch, transit and pickup lines in plain words. No new capability and no new class in `src/Mcp`; the tools still reach Warden only through `DraftGateway` (`draft`, `previewPayload`, `cancelDraft`).
- `DealRules` keeps each existing line's start and adds the bounds, for example "- funded: 24 hours to dispatch (default; a deal may set 12 to 72 hours)", then "Each deal carries its own approved windows." The prefixes `DealRulesTest` checks stay true.
- InputRun `draft_order`, `revise_order` and the in-app agent tools gain no field; `windows_hours` or `transit_hours` in their input is refused by name by the existing strict input.

## 8. InputRun

No drafting change: both paths in `OrderDrafting` go through `Warden::previewPayload`, which fills the five defaults. F2 (`order-approval`) replaces "No dispatch within 24 hours?" with `outcomes.windows.dispatch` and adds the transit and pickup lines in InputRun's labels. `depot-return` takes "48 hours" from the deal's collection window. `about.php` lines 34 and 139 take `:dispatch` from the config default. The InputRun landing keeps its copy: every InputRun order has the defaults, so its "within 24 hours" stays true while the default is 24.

## 9. Existing tests

These pass unchanged: `DeadlineSweeperTest`, `EscrowApplyTest` (its config override after approval uses a legacy payload), `SweepOnReadTest`, `DealRulesTest`, `TransitionTableTest`, `PayoutPlannerTest`, `WardenTamperPropertyTest`, `HeistTimeTravelTest`, `HeistPayloadTest`, `HeistFeeAtDoorTest`, `HeistPropertyTest`, `McpDraftOnlyTest`, `CanonicalTest` (it pins hashes of fixed arrays, not deal payloads), InputRun `FarmerFlowTest`, and WaybillSafe `CreateDealTest`, `SampleDealTest`, `MemberAiTest`.

These change on purpose; each is named in its task, and none is weakened:

| test | change | why | task |
|---|---|---|---|
| package `tests/Unit/Escrow/PlannerProjectionTest.php` | `version` 1 becomes 2 | DL-R1.1 | D1.2 |
| waybill-safe `tests/Feature/McpDealToolsTest.php`, `McpDealMoreToolsTest.php` | `config('parks')` becomes `config('parks.list')` | §6.1 | D2.1 |
| waybill-safe `tests/Feature/EndToEndPathsTest.php`, "dispatched -> disputed" | still `dispatched` after 72 h, `disputed_pending_resolution` after 96 h (the route's window) | DL-R2.3 | D2.3 |
| waybill-safe `tests/Feature/McpDealToolsTest.php`, field list of `draft_deal_link` | adds the two optional fields | DL-R8.1 | D2.4 |
| `e2e/specs/walkthrough-waybill-safe.spec.ts`, "+72h on a dispatched deal" | +72 h then +24 h | DL-R2.3 | D4.1 |
| waybill-safe `tests/Feature/MarketingLandingTest.php` | copy pins for the new landing lines | DL-R10 | D5.1 |

Every new draft hash differs from before because of `version: 2`; no existing test pins a deal hash.

## 10. Correctness properties

Each is one test in `packages/warden-kobo/tests/Property/DealWindowsPropertyTest.php` (seeded generator `tests/Support/Gen.php`, prints the seed).

- **DP1 Deadlines equal the approved windows**: for random windows within bounds, a random walk through the states and random clock steps, every `deadline_at` equals the entry time (for pickup, `sms_delivered_at`) plus that deal's window. (DL-R1.3, R4.1)
- **DP2 A changed window moves nothing**: change any window in the stored draft payload after approval; the deadlines keep the approved windows, the next payout throws `WardenTamperException`, `kobo_entries` gains zero rows and the deal goes to dispute; an UPDATE of `escrow_deals.windows_hours` is refused. (DL-R1.4, R1.5)
- **DP3 Bounds hold at every door**: a value outside bounds, a non-integer, an unknown step or a fixed step that is not its default is refused by `previewPayload` and by `DraftGateway`, with zero `warden_drafts` rows. (DL-R3.3, R3.4, R8.3)
- **DP4 Legacy is today**: for a payload without windows, every deadline equals the config path (`DeadlineRules::hours`), including after a config change between steps. (DL-R5.1)
- **DP5 The sweeper fires at the deal's own deadline**: one second before, nothing; at the deadline, the system event once on the workspace clock; a repeat, nothing; the same through sweep-on-read. (DL-R4.2)
- **DP6 Config does not reach an approved deal**: change any default or bound after approval; the deal's windows and later deadlines do not change. (DL-R3.5)
- **DP7 Preview is stable**: preview of a preview equals the preview; changing one window changes the hash. (DL-R1.1, R1.2)

## 11. Security surface

New input: two integers on the V1 form and two optional MCP fields. The package checks them for every door (§3); Livewire values are not trusted. No new route, no new capability, no secret. Windows may appear in snapshots, logs and MCP output. The freeze trigger closes the direct-update path. No code, token or buyer link is added to any output.

## 12. Limits and risks

- The defaults in §2 are guesses until the owner adjusts them.
- A judge needs two Time Machine steps (+72, +24) to pass a 96 h window; the steps stay 24, 48 and 72.
- Fingerprints in older screenshots no longer match new deals (version 2); they were true when taken.
- R6.1 and base design 6.1 still quote fixed hours; for a version 2 deal those are the defaults. This spec does not edit the base spec.
- Landing order (DL-R10): the landing claims per-deal windows only in D5.1, after D4.2. A landing rewrite that lands earlier (landing v4) must neither claim per-deal windows nor state one transit time as a rule for every deal.
- Rollback: the previous code ignores `windows_hours`, so deals fall back to config deadlines; nothing is deleted.

