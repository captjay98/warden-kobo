# MaiGida web phase 2b (desktop): flat detail, post flat steps, new letting, check quote, settings, step panes, refusals

Code: `mai-gida/mobile`. Local commits, not pushed: `e998ef4` refusals, `7a0c1a4` flat detail, `a973b87` check quote, `16165de` settings, `8131347` and `2b41301` test widths, `eb66191` new letting, `4dfbe62` post flat steps, `4711698` panes, `c35a75d` (no totals without lines, header padding, capture script) plus this report. Written 2026-11-28 by a worker. Everything below is worker-reported; Kiro has not verified it.

## Deviations, NOT BUILT and unverified (read first)

NOT BUILT / partly built:

1. **Sound setting (item 5): not built.** The server has no sound field (`updateToggles` knows `renewal_reminder` and `haptics` only). The Settings card says so and shows haptics. Class C.
2. **Settings "Payout bank" bank picker chips + More modal are not inline.** The Change button goes to the existing `/verify/bank` screen (it has the chips and the More sheet), which still sits in a phone-width pane. Meter proof "Check again" opens the phone screen `/verify/property`. The mock's name and phone input fields are text rows with an "Edit details" button (the existing sheet). Class A.
3. **Quoted total card (item 4) not built.** The server sends no quoted total, and the app must not add money up. Only "Legal total" and "You save" (server figures) are shown. No "Rule" column text: the rows show the server's chip label and the violation sentences below the table. Class C.
4. **Panes reuse the phone screens** (`LandlordLockScreen`, `NipCheckoutScreen`, `KeyHandoverScreen`, `AgentKeypadScreen`, `ReceiptScreen`) inside a 460 dp column. They keep their phone head band and their blank gap above bottom-aligned content (seen in captures). They are not redrawn to the web mock frames w04 to w07, w14, w16, w17. Class A.
5. **Mock frames not built:** w14 landlord workspace, w15 bank picker (modal), w16 agent workspace, w17 caretaker workspace as separate pages. The lock and keypad panes cover their actions only.
6. **Codes hide after 30 s only on 600 dp and wider.** The phone keeps them up (tested). "Show the codes" calls the existing reveal again.
7. **Keypad pane shows the digits the agent types** in the four wells (the phone screen does this). It never fetches or shows a server code (tested: `revealCodes` is not called, the Release and Reject codes are absent). If "never shows a code" was meant to also hide what the agent types, that is not done.
8. **Top bar (item 10): no change made.** Measured on screen at 960, 1024, 1100 and 1440 (real font): the "Where to?" bar is 380 to 520 px wide and shows the whole placeholder. Not cramped. Class: none.
9. **Not driven in a browser:** keyboard use, browser Back/Forward on `/post-flat?step=`, light pane captures at 1024, dark captures of Settings and the check quote and of the review step, the caretaker view of New letting (Bala sees both an agent and a caretaker landlord; the chips were seen, neither was clicked on screen).
10. **Dock overlap remains** at the bottom of long pages (Check quote CTA line, form docks): the floating nav dock sits over the lowest 90 px until it hides on scroll. The form pages (Post a flat, New letting) now keep 96 dp clear so their send button is reachable (it was under the dock; found by a test tap). Check quote and Settings keep 128 dp at the end of the scroll.

Conductor additions (items 11 to 20), all built test-first on the same branch after the first report:

11. **N1 root cause, tests through the real Dio path (done).** The cause and the shared fix are in the Refusals section. New `real_dio_refusal_screens_test.dart` pumps the four screens (`AgentDraftScreen`, `PostFlatScreen`, `FlatDetailScreen`, `QuoteCheckerScreen`) with the real `Dio*Repository` classes over a Dio that rejects with the server's envelope through `ApiErrorInterceptor`; each asserts the server sentence on screen and that no "Please try again" shows. Mutation: `guardApi` changed to let the `DioException` through, 8 tests failed (these four and `refusal_sentence_test`), restored. Not seen in a browser.
12. **Protected rent in hold (done).** `LettingView.holdsMoney` from `holds_money`; the total sums `holdsMoney ?? isOpen`, so a server without the field keeps the old total. Tested both ways (`holds_money_test`). Not seen on screen against :8210.
13. **Caretaker wording (partly done).** The Enter Code badge reads `my_role`: Caretaker for a caretaker, Agent otherwise or from an older server (tested with a mutation). "Your caretakers" is a separate line under "Your agents" in the agent links card, but `GET /agents` sends no `kind`, so on the real server every linked person still lands under "Your agents" until the server adds `kind` to that list. Class C. The member's own links already read "You are linked as caretaker to X" from `carrier_links`.
14. **No fee chips before the landlord is known (done).** A member with both an agent link and a caretaker link sees no 10% or 15% chips, a ₦0 fee and "Pick the landlord to see your fee." until a landlord chip is picked; the live check sends `agency_fee_bps` 0 until then. A member with no links or one kind is unchanged. `fix7_flutter_test` expected the chips to show before the choice; that expectation was changed to the new rule.
15. **Flat to flat by hash (done).** The phone route `/explore/:id` had no key, so `#/explore/12` then `#/explore/13` kept flat 12 (red first: the second `find` was never called). The route now has a per-flat key. Tested at 390 and 1440 (`flat_to_flat_test`). Not driven in a browser by hand.
16. **New letting sends the listing inside the draft (done).** `POST /lettings` gets `listing` (the `PublishListingInput` JSON) and no `listing_id`; a refused draft leaves no listing. Only if an older server answers `VALIDATION_ERROR` naming `listing_id` does the screen publish first and draft second (tested with a fake old server; marked `shortcut:` for removal). The up-front quote check stays. Phone and desktop are the same screen. Not run against the new server.
17. **holds_money** is item 12.
18. **my_role caretaker** is item 13; the letting detail pane already printed "You are the caretaker".
19. **Payout bank (done).** `verifyBank` no longer takes or sends `account_name` (tested on the real request body). The error interceptor now keeps string values in `error.fields` (`reason`, `next_step`), and the bank screen shows `next_step` when the server sends one, else its message as before. Not checked against the real server.
20. **POST /listings refusals (done).** `ApiViolation` keeps `detail`; `ApiFailure.sentence` joins each violation's message and detail. Post a flat and New letting show it (tested: "Agency fee of 20% exceeds the Kaduna cap of 10%." and "Kaduna is a platform rule, not state law."). `rent_minor` below 1 is a validation 422 whose message is shown as sent. New letting also reads `fields.reason == no_payout_account` (the server's code is now `STATE_RULE_VIOLATION`) and appends the server's `next_step`.

Other deviations:

- **Server not changed.** Items 3 and 9 use existing endpoints. `agency_fee_bps` goes to `/listings/check` (0 for a caretaker).
- **Routes:** on a wide window `/explore/:id` redirects to `/flat/:id`, `/lettings/new` to `/new-letting`, and `/lettings/:ref/(lock|checkout|codes|keypad|receipt)` to `/lettings/:ref?pane=...`. Phones keep the old routes (tested). Deed review, open dispute, keys-ready stay phone screens outside the shell.
- **Pane placement:** beside the letting from 1280 dp; between 600 and 1279 it replaces the letting (at 1024 the letting was squeezed to 134 px and overflowed).
- **Existing tests edited:** `explore_screens_test` and `flat_detail_glass_test` pump the old flat detail at 599 dp (was 600, now wide); `m3_5_handover_dispute_hub_screens_test` `_big` is 599 wide; `web_shell_test` expects `?pane=` in the link for lock, checkout, keypad and codes; `live_check_test` opens `/post-flat?step=1` for the amount fields.
- **Compare round 7:** `fd9dc29` is "complete" and `grep -c "NOT DONE"` gave 0 before I started. I still built from clean worktrees on :8216 and did not touch `mai-gida/public/app` or :8210.

## Refusals (item 9): root cause and fix

Root cause: `DioLettingsRepository.draft`, `DioExploreRepository` (all three methods) and `DioQuotesRepository` (both) did not unwrap the interceptor's `ApiFailure`. A 403 `no_payout_account` reached the screens as a `DioException`, every `on ApiFailure` missed it and the generic `catch (_)` showed "We could not draft this letting. Please try again." Fix: one shared `guardApi` in `core/errors/api_failure.dart` wraps those methods. The interceptor also turns a non-envelope 4xx body `{message: ...}` into an `ApiFailure` with that sentence. New letting shows a button "Add your payout bank" next to the server sentence when the code is `no_payout_account`. The payout (`bank_kyc_screen`), lock, and checkout screens already used guarded repositories and show `e.message`; checkout shows `violations` text plus its next-step line (existing tests). Tests: `refusal_sentence_test.dart` (4: draft, publish, quote and import, non-envelope body) and a New letting screen test with the sentence and the bank button. Not rendered on screen with a real refusal in a browser.

## What was built (all 600 dp and up inside the shell; phones unchanged)

1. **Flat detail** `/flat/:id`: picture tile (letter and "No photo yet"), title and facts card, price, agency, legal, caution, All-in, lister strip, lock or invite button, "Check the quote you were given", the server's violation sentence and `detail`, locked state. Same keys and calls as the phone.
2. **Post a flat** in three steps (Place, Amounts, Review) with a stepper, `?step=` in the link, Back and Next, the same form object so values stay, the live strip on the right on every step. Next checks the place fields or the amounts.
3. **New letting** `/new-letting`: the existing agent form with the `/listings/check` strip (`agency_fee_bps`, 0 for a caretaker), caretaker note and no fee chips, landlord chips for members with both kinds.
4. **Check quote**: paste, state and Check again on the left; line table with the server's chips, the violation sentences, Legal total and You save (only when the server returned lines), the unclear strip, the hold button on the right.
5. **Settings**: section list (960+), Your details, Payout bank / Meter proof / Year-2 reminder, Appearance, Handover haptics, own agent and caretaker links plus the invite card, Sign out.
6 to 8. **Panes** inside My lettings (`?pane=`): lock account (payout masked), pay by transfer, keypad, test keys and codes (hide after 30 s), receipt with PDF download. Today cards and the next-step button reach them through the same redirect.

## Tests

`flat_detail_wide_test` (8), `check_quote_wide_test` (9), `settings_wide_test` (8), `new_letting_wide_test` (11), `post_flat_steps_test` (10), `lettings_panes_test` (13), `refusal_sentence_test` (4), each at 390 / 720 / 1024 / 1440 where it applies, with dark at each wide width for the screens. Full suite 419 pass (after items 11 to 20). `flutter analyze`: 8 infos or warnings, none new from this work except what existed (not checked one by one).

Mutations, each caught then restored from a copy taken in a separate step: caretaker `agency_fee_bps` ignores the caretaker (2 tests fail); refusal detail replaced by "try again" (1 fails); step form given a key per step so values are lost (2 fail); keypad pane mapped to the codes screen (1 fails); codes hide time 30 days (1 fails, after fixing a test that used the constant itself); check quote totals without the lines guard (1 fails). Not mutation-checked: flat detail, settings, pane routing redirect.

## Browser checks (Playwright, clean worktrees of `4711698` and `c35a75d`, release build)

Served on :8216 (`CACHE_STORE=file`, database `wk_p2b`, a `pg_dump` copy of `wk_dev_mai_gida`, migrate said nothing to do), Laravel from the main checkout, docroot `.tmp/ws/docroot-p2b`. Signed in as Agent Bala (08030000003; landlord, caretaker and agent) and Tenant Amina (08030000001). Script: `docs/ui/flutter-web/rebuild/web-phase2b/capture.mjs`. PNGs are in `.tmp/ws/out2b` and `.tmp/ws/out2c`, not committed. Server stopped, builds moved to the Trash.

- **390 cmp:** sign-in and My lettings from a build of `9a6d477` (`/before/`) against `4711698` (`/app/`): `cmp` says identical for both.
- **Mock pairs inspected** (my capture next to the mock frame I viewed): `w09` vs flat detail 1440 light; `w13` vs check quote 1440 light (`c35a75d` build); `w20` vs settings 1440 light. I looked at these mock PNGs once, at the start.
- **My captures looked at without a mock pair:** post flat amounts, review and back (1440 light), new letting 1440 light and dark, lock, keypad and pay panes 1440 light, codes visible and hidden and receipt 1440 light, codes 1440 dark, flat detail 1440 dark, flat detail 1024 light, top bar 960, 1024 and 1100 light.
- **Not looked at:** settings 1440 dark, settings 1024, pay, lock, keypad and receipt panes in dark (PNGs exist), post flat place step, w04 to w07 and w10 to w12 mock pairs, w14 to w17.

## Mock vs build (A build wrong, B mock wrong or needs a decision, C data or server missing, D deliberate)

| # | Difference | Class |
|---|---|---|
| 1 | Flat detail: no "Verified landlord" chip or listed date, "About this flat" text and amenity chips (the listing has no description or amenities), no "Other lister types" card; the picture tag shows the server's `pictureTag` | C |
| 2 | Flat detail: the tile has no lattice band at the bottom; price block has no row padding like the mock's 36 px rows | A |
| 3 | Check quote: no Quoted total card, no Rule column, no highlighted amounts inside the pasted text | C, C, A |
| 4 | Check quote: the "Ask this agent..." button has the nav dock over it at 900 px height | A |
| 5 | Settings: mock has Name and Phone as input fields and "Reminders", "Sound and language" with Language chips; build has a details row, no language chips (no language setting in the app) | C |
| 6 | Settings: Appearance card and Haptics card use the older card style (padding 16, 14 px title) beside the 20 px headings of the new cards | A |
| 7 | Pane screens keep the phone head band and a blank gap above their bottom-aligned content | A |
| 8 | Post a flat and New letting keep the phone head band under the shell title (two titles) | A |
| 9 | Mock New letting (agent and caretaker, w11, w12) has its own layout; build is the phone form plus the strip. Not paired with a mock capture | A (unverified) |
| 10 | Rail replaced by the dock (phase 1 decision) | D |

## Still missing

Sound setting, language setting, pane pages in the mock's own layout (w04 to w07, w14 to w17), bank picker as a modal beside Settings, listing description and amenities (server), mock pairs for w10 to w12, keyboard and browser Back checks.

Skipped or not checked: the items under "Not looked at" and "Not driven in a browser", real payout refusal on screen, `flutter analyze` infos one by one. Risk: the nav dock over the lowest content, and pane screens are phone screens in a column.
