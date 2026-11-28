# MaiGida Flutter realism must-fixes

Worker session for item it_689a8e19, 28 Nov 2026, in `mai-gida/mobile`. Nine code commits (plus this report) on top of `aa27370`, none pushed. Last: `flutter test` 178 pass, `flutter analyze` clean. Each new test was written red first where the code allowed, and the key lines were mutation-checked (a change that must turn a test red was applied, the test went red, the line was restored).

## Deviations and unverified (read first)

1. **The My lettings spinner was two causes, one of them not in the app.** The dev database was missing three migrations (`realism_a_id_kind_and_default_rule`, `transfer_receipts_and_refund_tasks`, `rent_handover_windows`), so `GET /lettings` returned a 500 (`relation "transfer_receipts" does not exist`). I ran `php artisan migrate` on `wk_dev_mai_gida`. That is a change to the dev DB. The app made it look like an endless spinner because Riverpod 3 retries a failed provider up to 10 times with a growing delay and keeps the state as loading meanwhile. Details in item 1.
2. **No mock exists** for the bank sheet, the More states sheet, the caretaker switch, the part-payment strips, the window card or the unclear quote strip. They use existing Tubali parts (pill buttons, rule strips, cards, chips). No new look was invented, but none was compared against a mock either. Captures are in this folder as `realism-flutter-*.png` (untracked). The only screen with a mock, My lettings (18), was not pair-compared this round; it looks as in the nav-B pair (`holds-after`).
3. **The server list has 37 states, not 38** (36 states and the FCT, `NG_DEFAULT` is not listed). The picker shows what `GET /states` returns.
4. **The account countdown had a second bug, fixed.** `remainingFrom` clamped the time left to 30 minutes. With the server's 24 hour accounts the pill would have shown 30:00 at most and re-issued the account (a checkout call) every 30 minutes. It now clamps to 24 hours and shows `18h 05m` past an hour. The `shortcut` comment says the 24 h is hard-coded until the server sends a TTL.
5. **Quote check no longer guesses Lagos.** The app sends a state only when the member picks one. The server guesses or falls back to `NG_DEFAULT`. The head pill shows the picked state, else the server's rule name ("Nigeria"). Three old tests that asserted the client-side keyword guess were rewritten.
6. **Not done or not checked.**
   - Android emulator was not re-run, so item 1 and item 6 are confirmed by web capture and widget tests only. Android Back is tested with `handlePopRoute` (the same path the system Back button takes), not on a device.
   - The `/states` fallback (three chips when the list fails) is coded but only covered by the test harness's fixed list, not by a failing-fetch test.
   - Landlord bank display names in `letting_view.dart` and `member_profile.dart` still carry the six sandbox keys. The server now sends the bank by name, so the map is only a fallback and was left alone.
   - A listing in a state other than KD, FC or LA shows the state code on flat detail (`exploreStates` fallback), because the model has no access to the loaded list.
   - Explore's quick state strip still shows the same three states; the full list is in the Filters sheet.
   - Property proof by bill still has a free-text State field (not the picker).
   - The 10% cap wording on screen 07's rule strip is the existing hard-coded text.
   - "Unit" was added to the meter proof (server B list item 4), nothing else on screen 05.
   - `window-card` title text reads lighter than other card titles in the capture (uses the theme's `titleSmall`). Cosmetic, not changed.
   - Part payment, refund strips and the window card were seen on web with sandbox data (a 50 000 000 kobo partial transfer on MG-KD-61ABDD, a pickup window on MG-KD-FE6D94). Refund strips and the `no_caretaker` and `deed_expired` refusals are covered by tests only; no capture.
   - Left for the owner (not done, as instructed): live video and GPS, release signing, the HTTPS decision (a release build to `http://` is blocked on Android 9+, per `apk-build.md`), desktop layout.
7. **Cleanup.** Dev server on :8210 stopped. `public/app` rebuilt once (one build dir). The old `public/app` and `mobile/build/web` were moved to `~/.Trash`. Disk free 55 GiB before and after.
8. The dev DB also holds the data I created while capturing (an issued account and a 50 000 000 kobo part payment on MG-KD-61ABDD, webhook event id 990001).

## Items

### 1. My lettings and deed screen stuck on "Loading your holds..." (commit `6bf0ad1`)

- Root cause 1 (server env): 3 pending migrations on the dev DB, so `GET /lettings` and the letting reads threw. Confirmed with curl (`SQLSTATE[42P01]`), fixed with `migrate`, then a signed-in web capture of `#/holds` shows 17 lettings and the protected total (`realism-flutter-holds.png`).
- Root cause 2 (app): a failed provider stayed "loading" because of Riverpod 3 auto-retry, and the My lettings subtitle read "Loading your holds…" for the error state too. New `createAppContainer` (no retry) is used by `main.dart`; the screen shows the failure, its subtitle says "Could not load your holds", and a Try again button re-reads.
- The new server fields (`deal_state: null`, `transfer`, `window`) do not break parsing. A test with the real shape passes.
- Tests: `test/features/holds/holds_error_test.dart` (2), red first; mutation (retry restored) turns it red.

### 2. Bank picker R-01, name-match wording (commit `1e950e3`)

- `GET /banks` feeds the picker. The 8 `popular` banks are chips (3 per row), plus "More banks", which opens a modal sheet of every bank with search and a type hint (Fintech, Microfinance bank, Non-interest bank). No bank is preselected. Typing a NUBAN before choosing a bank says "Choose your bank first." A pick from the sheet shows as its own selected chip. `source: fallback` shows a note.
- Shared widget `TubaliChipPicker` (also used for states). Only the Payout Bank screen chooses a bank, so that is the only place.
- After saving, the server `label` is shown ("Bank name matched"), never "NIN verified". When the name does not match, the server's `name_match` reason shows ("Name check: mismatch"), and a refused save shows the server reason without its "verification refused: name_mismatch" prefix.
- Tests: 4 new in `verification_screens_test.dart`; mutations: showing every bank as a chip, and hard-coding the label, both red.
- Captures: `realism-flutter-bank-chips.png`, `-bank-more.png`, `-bank-search.png`.

### 3. States, phone, quote verdict, rent period (commit `7553af4`, phone `252fc72`)

- States: `StatePicker` (Kaduna, Abuja, Lagos chips plus "More states" with search of all `/states`, rows say "MaiGida default rule, not state law" for default-rule states) in Post a flat, Filters sheet, Check Quote and the agent draft (screen 07, commit `a6d8117`). Test: Kano chosen from More states is what gets published; mutation red.
- Quote check: sends no state unless chosen; `unclear` shows "Could not read this quote" with the server `message`, never the clean strip; server `warnings` show as strips in their own words; a non-annual rent period shows the server's rent line ("Rent (₦80,000 × 12)", ₦960,000). 4 new tests; mutation on `isUnclear` red. Capture: `realism-flutter-quote-unclear.png`.
- Phone: the server cleans every format, so sign-up passes the number the server stored on to the OTP step instead of the typed one. 1 test; mutation red.

### 4. Caretaker R-09 (commit `a6d8117`)

- Settings, "Your letting agent": an Agent / Caretaker switch; Caretaker shows "A caretaker hands over the keys and enters the code, on a ₦0 fee. They need a verified bank account." and posts to the same `POST /agents/invite`. Button and confirmation say caretaker. 1 test. Capture: `realism-flutter-settings-caretaker.png`.
- Checkout (screen 11): `ApiFailure` now carries the named `violations`. `no_caretaker` shows the server's text plus "Ask the landlord to name a caretaker, then try again." and a Try again button; `deed_expired` shows the server's text. 3 tests.

### 5. Transfer and windows UI (commits `a6d8117`, `32e4658`, `6b5dc75`, `e2b3b3a`)

- Checkout: part payment strip "₦500,000 received, send ₦820,000 more" and the button "I have sent ₦820,000" (`realism-flutter-checkout-partial.png`); refunds (`underpaid`, `overpaid`, `paid_late`) in Naira; expired copy now "If you sent money after this, it will be returned."; countdown up to 24 h (see deviation 4). 5 tests.
- Window card on Test the keys (tenant) and Keys ready (landlord): kind, end in Lagos time ("Sun 29 Nov, 8:13 pm (Lagos time)"), time left. "Extend by 48 hours" shows for the tenant only, only while `can_extend`, posts `POST /lettings/{ref}/extend`, then re-reads; after that the card says "Extended once" and the button is gone. A refusal shows the server words. 7 tests (Lagos time is a zone-independent unit test); mutations on tenant-only and on UTC+1 red. Capture: `realism-flutter-keys-window.png`.
- Meter proof sends `unit_label` (lookup and proof). 1 test; mutation red.

### 6. Android Back (commit `453bacb`)

- In the shell: from Inbox, Bank or Settings, Back goes to My lettings; from Explore or Check it goes to My lettings; on My lettings the first Back shows "Press Back again to leave MaiGida", a second within 2 seconds leaves. A pushed screen (deed, keys, checkout) pops to the screen before it. The web build leaves the browser's back alone. 5 tests in `test/core/android_back_test.dart` (the clock is `nowProvider`); mutations on tab Back and on the 2 second window red.
- Sign-in and sign-up sit outside the shell and still leave the app on Back, as before.

## Commits (local, unpushed)

| SHA | What |
|---|---|
| `6bf0ad1` | My lettings spinner root cause, no auto-retry, error state |
| `1e950e3` | Bank picker, name-match wording |
| `7553af4` | States picker, quote unclear, warnings, rent period |
| `252fc72` | Phone cleanup |
| `a6d8117` | Caretaker, checkout part payments and refusals, 24 h countdown, agent draft states |
| `32e4658` | Window card, extend |
| `6b5dc75` | Lagos time unit test |
| `e2b3b3a` | Meter proof unit label |
| `453bacb` | Android Back |

The report file and the eight capture PNGs are untracked until committed with this report.
