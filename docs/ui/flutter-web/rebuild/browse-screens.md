# Browse screens: Explore, Flat detail, Post a flat

Authority: the 9 phones of `docs/ui/mocks/mai-gida-browse.html` (E1-E3, D1-D3, P1-P3), 390 px. Code is in `mai-gida/mobile/lib/features/explore/` (the three screens already lived there, so no new `flat_detail` or `post_flat` folders). Commit `89da445` plus a follow-up commit for the sheet fix (see the end). Local only, nothing pushed, no APK, `public/app`, was not touched.

Proof: `flutter analyze` no issues. `flutter test` 121 pass (explore file: 25 tests, written first and seen failing). Pictures (untracked, not for git) are in `docs/ui/flutter-web/rebuild/browse-pairs/`: `mock-XX.png`, `app-XX.png`, `pair-XX.png` (mock left, app right) for e1 e2 e3 d1 d2 d3 p1 p2 p3, plus `capture.mjs`. App side was built to `mai-gida/public/app-browse` (served at http://127.0.0.1:8210/app-browse/) and then trashed.

## What was built
- Explore: search-glyph head with "N flats" pill, `.fbtn` bar (Filters with count badge + Kaduna/Abuja/Lagos), `.active-line`, `.listing` rows (verified, pending, external with grey tile), Filters sheet (state, city, bedrooms Any/1/2/3/4+, max all-in Any/₦1m/₦1.5m/₦2.5m/₦4m, Verified only switch, "Show N flats" counted by the server), empty card with Clear filters and the quote strip, loading line, error strip with Try again.
- Flat detail: picture card with tag, kv rows, total, person strip (only when the server returns a verified landlord), fee check run on open (`POST /quotes/check`, server words shown, a failed check hides the strip), locked variant (stamp, green strip, green disabled button), external variant (no picture, plain chip, source line, brass note, Invite to Hold, helper below the buttons), loading and error states.
- Post a flat: photos row (Add photos wide button, thumbnails with Cover and remove, Add tile, 6 max), state pills, two-column fields, "All-in" preview in green, muted Post button until the form is complete, posted card (money hero, photo count, pending strip).
- Shared pieces reused: `TubaliFormScaffold`, `TubaliScreenHead`, `TubaliThumbDock`, `TubaliPillButton/Row`, `TubaliTextField`, `TubaliHouseIcon`, `PayCard`, `PayPropArt`, `PayPersonStrip`, `PayRuleStrip`, `MockKv`. New shared-folder edits: `TubaliPillButton.minHeight` (the mock's `--sm` 38 px), search and plus glyphs. New local pieces in `features/explore/presentation/widgets/`.

## Photos: stored reference only
`POST /api/v1/media` (fix 4) takes `dispute_evidence`, `utility_bill`, `live_video` only. There is no listing-photo purpose, so nothing is uploaded. Post a flat sends each photo's file NAME in `photos_json` and keeps the file on the phone, and says so under the row ("Photo files are not uploaded yet. Only their names are saved with your flat."). Flat detail draws the mock's house picture, not the poster's photos. Added dependency: `image_picker ^1.2.4` (pubspec.lock gained 16 changes, `test_api` among them). iOS `Info.plist` photo-library text and Android settings were NOT added.

## Remaining differences
Classes: A fixable in Flutter, B needs backend, C deliberate, D seed data or state.

**E1 Explore**
- D: local DB has 15 Kaduna flats, all pending, so rows/count differ from the mock's 3. Titles wrap where the mock's are shorter.
- C: no state is chosen on first open (all states show; the line reads "All states · ..."). The mock opens on Kaduna.
- A: row heights differ by a few px where a title wraps to two lines (same rule as the mock's third row).

**E2 Filters sheet**
- A: inputs are 46 px (theme minimum) not the mock's 40, so the sheet is about 30 px taller. Shared theme, not changed.
- A: the first capture showed the sheet under the tab bar; fixed afterwards with `useRootNavigator` (commit below). The re-captured pair was not looked at after the fix.
- B: "4+" sends `bedrooms=4`, and the server matches bedrooms and city exactly, so "4+" means exactly 4 and a neighbourhood typed in "City or neighbourhood" will not match. A server filter (`>=` and neighbourhood) is needed.
- D: the pair shows the app sheet with nothing chosen and a count of 15, the mock with Barnawa/2/₦1.5m/Verified.

**E3 Empty**
- NOT CAPTURED: my script's filter clicks did not apply, so the app picture shows Lagos with 2 flats. The empty state, Clear filters, filter-count badge and brass quote strip are covered only by widget tests (`explore_screens_test.dart`, "empty: says so...").
- A: the active line adds "any budget" ("Lagos · 3 bed · any budget · Verified only"); the mock omits it.

**D1 Detail, verified**
- D: no flat in the local DB is verified (chip says "Pending verification"); the mock's "Alhaji Musa Bello" is a seeded name. The person strip shows the server's masked meter (`••••••••3100`) which wraps; the mock shows `••••310`.
- B: "Agency fee (10% cap)" and the strip title "Kaduna · 10% agency cap (platform rule, not law)" need the rule pack's cap on the API. The app says "Kaduna · fees pass the platform rule" from the fee check result.
- A: address shows street only when there is no unit (D here).

**D2 Locked**
- NOT CAPTURED for comparison in this report: `app-d2.png` exists and was not inspected. Locking made a real draft letting in the sandbox DB for the tenant 08030000003.

**D3 External**
- D: the feed flat is Lagos, so the red strip is the Lagos server message ("The Lagos State rule pack bans caution deposits - do not pay this charge.") with the line "Lagos law caps this fee", which reads oddly for a ban. A: the detail line should differ for refused fees; not done.
- B: "(12.5%)" next to the agency fee is not on the API.
- D: source "WhatsApp agent group" vs "Jiji".

**P1 / P2 Post a flat**
- A: typed amounts show without thousands separators ("1200000") while the mock shows "1,200,000". `ThousandsFormatter` exists in lettings `mock_parts.dart` and was not wired in. 
- A: input height 46 vs 40, so the form is taller and the photos row scrolls out of view in the P2 capture (capture is scrolled to the focused field).
- D: P2 photo thumbnails are flat red because the capture used a 1x1 test PNG; the capture script also dropped the first letter of "Flat 2B" and one zero of the legal fee, so the app All-in reads ₦1,370,000. These are script typing glitches, not app bugs.
- C: remove cross is a dark circle with a white cross as drawn in the mock; the Cover tag sits left-bottom as in the mock.

**P3 Posted**
- Pair `pair-p3.png` exists; not inspected closely.

**All**
- C: no phone frame or bezel.
- Not checked: widths other than 390 and 600 (tests), Safari, a real device, dark mode, the native photo picker (the capture used a fake file chooser).

## Side effects
Local sandbox DB: one more direct listing posted by member 08030000003 (P3) and one draft letting from locking listing 23 (D2). Free disk after: about 7 GB (below the 10 GB floor; the browse build was about 30 MB and has been removed).
