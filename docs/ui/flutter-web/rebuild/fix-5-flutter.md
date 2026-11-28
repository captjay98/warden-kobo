# Fix round 5 (Flutter): nine A items from compare round 4

Scope: `mai-gida/mobile` only. Local commits c4ff19e..573e535, nothing pushed. `flutter analyze` clean, `flutter test` 192 pass.

## Deviations and unverified (read first)

1. **Item 4 (Post a flat digits) is NOT reproduced in Dart.** A widget test (enter 2000000, clear, type 1 to 1200000 step by step, then type a 10th digit) passes against the unchanged `ThousandsController`, so the formatter is not the cause. I did not re-run it in a real browser. The most likely cause is the reviewer's script: Playwright `fill('')` on Flutter web's hidden input does not clear Flutter's own editing state, so typed digits append to the old value. Unproven in a browser; treat as "not an app bug in the Dart, not browser-verified". No app code was changed for it, only the test was added.
2. **Item 5 root cause is the dev database, not the app.** `GET /states` in code returns 37 states, but the dev DB `wk_dev_mai_gida` had only 4 `StateRulePack` rows (the seeder was never re-run after server A). I ran `php artisan db:seed --class=StateRulePackSeeder` (idempotent upsert) on the dev DB; it now has 38 rows (37 + NG_DEFAULT) and the sheet shows all states (capture below). I did not touch server code. I also made the app hide "More states" (and "More banks") whenever the list has nothing beyond the chips (list not loaded or failed), so it never opens a duplicate of the pills.
3. **Item 7 (STILL TO SEND) is only widget-tested.** The captured letting (MG-KD-757AA3) shows a double-letting error on screen 11, so no part-paid state was on screen. Test: `nip_transfer_test.dart`.
4. **Item 3 height:** I used the 20-phone and browse mocks' 118 px for screen 10 and Flat detail (the reviewer said "about 130"; the mocks' CSS says 118). The glass mock's 190/210 px variant is no longer drawn at all (the `tall` option is deleted). On Flat detail the glass facts strip now sits over the lower part of the house in 118 px (capture: the strip hides the lower half of the house and the windows). If you want the glass look back, it needs the glass mock's re-framed drawing (house translated down 72 px), which I did not build.
5. **Item 8 Explore titles:** only `maxLines: 1` plus an ellipsis, covered by a widget test (the test font cannot judge real widths). In the capture the location line ("Barnawa GRA, Kaduna · 2 bed") still wraps to two lines on rows with the wide "Pending verification" chip; the mock wraps the same way on its external row. Not changed.
6. Input height test measures 40 px for the compact fields; non-compact fields measure 48 in the widget test (46 in the browser per the reviewer). Browser pixel height of the compact input was judged by eye in the capture only (Filters sheet looks 40), not measured.
7. Not driven: Post a flat page capture (p1 was taken but not reviewed), 1280 px, dark mode, a real device.
8. **A mistake I made and undid:** I ran `git stash` once by reflex (it stashed one file of mine). I popped it right away; it was the only stash, nothing was lost or mixed. 

## Environment notes

- `public/app` rebuilt once from HEAD 573e535 (tree equal to HEAD for `mobile/`): `fvm flutter build web --base-href /app/`, 23 s, TMPDIR under the scratch dir. Old build moved to `~/.Trash/app-before-fix5-<epoch>`. Free disk 52 GB.
- Dev server on :8210 (CACHE_STORE=file) was stopped (no listener left).
- Captures (untracked, PNGs ignored): `docs/ui/flutter-web/rebuild/compare-r5/` (`capture.mjs`, `browse/capture.mjs`, `sheets.mjs`).
- Dev DB data changed: the state packs reseed above. Nothing else.
- Server commit b68d7e7 from the parallel worker is in the history; I did not touch it.

## Per item

| # | Result | Evidence |
|---|---|---|
| 1 | Fixed. One helper `lib/core/format/bank_label.dart` (`bankLabel`, `bankLabelParts`) used by Settings and the lock screen. The old code mapped the first word of "Access Bank ••••8821" to "Access Bank" and kept the rest, giving "Access Bank Bank". | `test/core/bank_label_test.dart`; mutation (re-add the suffix) turned it red. Capture 09: "ACCESS BANK"; 20: "Zenith Bank · ••••5678". |
| 2 | Fixed. Only two characters were missing from the fonts: U+2713 check (Flat detail dock, NIP done button) and U+2192 arrow (agent keypad result). Check is now a drawn glyph (`PayDoneLabel`, key `doneCheck`), arrow became "to". I read the fonts' cmap tables: § · – — ’ • … › are in Besley/Hanken/Plex, ₦ is in the Noto fallback. | `test/core/font_glyph_scan_test.dart` scans `lib/` against that allow-list; mutation (put an arrow back) turned it red. Capture D2: green check drawn. |
| 3 | Fixed to 118 px, full house, sun inside. | Height asserted in the deed and flat detail tests; red first on flat detail. Captures 10 and D2. |
| 4 | Not reproduced, see deviation 1. | Test `clearing an amount and typing again starts clean`. |
| 5 | Dev DB had 4 packs; reseeded; More chip hidden when nothing extra. | `test/features/states/state_picker_test.dart`, `tubali_chip_picker_test.dart`; capture shows Abia, Abuja, Adamawa... |
| 6 | Done in `TubaliChipPicker`: grab handle, serif 19 px title, brown-outline search, small-caps group labels (banks: BANKS / FINTECH / MICROFINANCE BANKS / NON-INTEREST BANKS), `TubaliRowItem` row cards, green drawn check on the selected row. Search and pick unchanged. | `tubali_chip_picker_test.dart`, captures `sheet-bank.png`, `sheet-states.png`. |
| 7 | Dark card shows "STILL TO SEND" and the remaining amount, with "Total ₦…" as a second line, when the transfer is partial. | `nip_transfer_test.dart` (red first). Not on screen, see deviation 3. |
| 8 | Filters city field and every Post a flat field use `compact` (min height 40, 7 px padding). Explore titles one line with ellipsis. | Tests in `explore_screens_test.dart`, `listing_row_test.dart` (mutation checked). Capture e2 looks 40. |
| 9 | The strip text is the server's own `detail` sentence ("Lagos law bans this fee..."). An older server without it still gets "bans" for refused fees (never "caps"). Capture D3 reads "Lagos law bans this fee." | `a banned fee says banned` test; mutation red. |

Extra bug found and fixed while testing 9: several fee flags on Flat detail all used the key `flatDetail.feeFlag`, which throws "Duplicate keys" in debug whenever 2+ flags show (Lagos has two bans). Keys are now unique per flag (the first keeps the old key).

## Owner rulings kept

Screen 05 (3 proof paths), 08 (Copy buttons, no fee total), 14 (release/reject switch), Lagos 3,000,000, Filters follows the browse mock, Explore keeps text rows: none changed.

## Not checked

Part-paid card on screen, item 4 in a real browser, Post a flat capture, other widths. Risk: the glass facts strip now covers most of the 118 px picture on Flat detail.

## Addendum: server fix 5 follow-ups (a), (b), (c)

- **(a) `detail`:** already done under item 9 (`QuoteViolation.detail`, `flat_detail_screen.dart` shows it as written; the local "caps" text survives only as the fallback for a server that sends no `detail`, and says "bans" for refused fees). Nothing more to change.
- **(b) `refund_due`:** `TransferView.isRefundDue`. Screen 11 shows "Your money is coming back" plus one line per refund; new reason `cannot_fund` reads "₦1,200,000 could not be used because another tenancy now holds the flat. All of it will be returned to you." The dock reads "Refund on its way" and is disabled. Amounts come from the server's display strings. Test red first (`nip_transfer_test.dart`). Not seen on screen (no such letting in the dev DB), and not mutation-checked.
- **(c) plain 422 messages:** `not_funded`, `wrong_step`, `already_funded` arrive as `STATE_RULE_VIOLATION` with a plain `message`. I grepped every screen that shows a failure: all print `error.message`, none prints `error.code`, so no code change was needed. Test: `ApiErrorInterceptor.failureOf` on an `already_funded` envelope, then the checkout screen shows the sentence and neither the reason nor `STATE_RULE_VIOLATION`. Only the checkout screen is tested; the other screens were checked by reading the code. `public/app` was NOT rebuilt for these three; it still has the build from 573e535.
