# Fix round 4: remaining class A diffs and web session

Commit `81dfa61` (local, not pushed), app `mai-gida/mobile`. Some `tubali_form.dart` hunks (strip line 21 px, field tracking 0) went into another worker's commit `89da445` because they staged the whole file; the strip tracking line is in `81dfa61`.
Gate: `flutter analyze` clean, `flutter test` 121 pass (includes the other worker's explore tests). `public/app` rebuilt (served http://127.0.0.1:8210/app/) from the working tree, which also holds the other worker's explore screens. `mobile/build` deleted afterwards. Free disk now 9.6 GiB, below the 10 GB target: other workers' captures and builds share the disk and I could not free more.
Pictures: `docs/ui/flutter-web/rebuild/compare-4/` (untracked; `app-NN`, `sbs-NN`; never commit, 13 and 14 hold real codes). Scripts there are copies of compare-3's plus `bbox.mjs`, `crop.mjs`, `probe-strip.mjs`, `live-session.mjs`.

## Session (web)

| Change | Where |
|---|---|
| Token kept in browser storage on web (`flutter_secure_storage` uses localStorage, value encrypted; the old `kIsWeb` in-memory branch is gone) | `core/storage/token_storage.dart` |
| `restore()` on start: reads token, calls `/me`; a 401 clears it, a network failure keeps the token and leaves the member signed out | `auth_providers.dart`, `main.dart` (awaited before `runApp`) |
| `expire()` clears token and member; sign-out in Settings now calls it (before, the member stayed set after sign-out) | `auth_providers.dart`, `settings_screen.dart` |
| A 401 on a request that carried a token signs out; a 401 with no token (wrong password) does not | `core/network/dio_client.dart` |
| Router redirect: signed-out visitors go to `/auth/sign-in`; public: sign-up, sign-in, `/invite/*`. Redirect re-runs when the session changes | `app/router/app_router.dart` |

Tests (`test/features/auth/session_persistence_test.dart`, 7): reload restores the member; sign-out stays signed out after reload; refused stored token cleared on start; 401 with token signs out; 401 without token does not; signed-out router goes to sign-in and keeps `/invite/abc`; signing out inside the app routes to sign-in. `widget_test.dart` and the 08 test now sign in through `FakeAuthSession`.
Not red-first: the code was written before the tests, and a VM test cannot see the old `kIsWeb` branch. The reload claim is checked live in Chromium (`compare-4/live-session.mjs`): fresh start `#/auth/sign-in`; after sign-in `#/explore`; after reload still `#/explore`; localStorage holds `FlutterSecureStorage.maigida_sanctum_token` (not a raw `N|token`); after clearing storage and reload `#/auth/sign-in`.
Not driven live: a revoked token while using the app (the 401 handler is covered by the test only).

## Class A items

| Screen | Result |
|---|---|
| 05 | **Not changed.** The two pills are the only way to reach property-proof paths B and C that MG-R4.2 requires (`.kiro/specs/mai-gida/requirements.md` line 50: "any ONE of three interchangeable paths"). Round 3 found no rule; this is the rule. Removing them makes two required paths unreachable. Owner decision: keep, or move the paths behind another entry. |
| 06 | Textarea white fill, 14 px, 13 px side padding, min height 84. Root cause of the wrap: a TextField merges its style over the theme's, which tracks +0.5 px; now `letterSpacing: 0` (also on `TubaliTextField` and the amount field). First line 270 px wide vs mock 272, same three-line wrap as the mock. |
| 08 | Copy buttons only for a signed-in member (the maker needs them; the mock's guest view has none). A signed-out guest sees the mock's layout. The capture script signs in first, so `sbs-08` still shows them: owner decision whether the maker keeps them there. The label "Annual rent + 10% fee ₦1,320,000" is **not built**: the invite card (`ImportedCard`) carries rent, agency, legal and caution only, no rent-plus-fee total; computing 10% in the app would guess a server rule. Needs a server field. |
| 12 | Strip detail on one line (y 691-699 vs mock 690-699). Two causes: the mock's detail line box is 21 px (inline span in a 15 px / 1.4 line), and CanvasKit draws 12.5 px text about 3% wider than the browser (mock span 296.8 px). Detail line height 21 px in both strip widgets plus `letterSpacing: -0.2` (marked `shortcut:` in code). Heading line height 1.4, so the card top now matches the mock. |
| 14 | **Not changed.** The "Release code / Reject code" pills carry `kind`, which `SubmitCodeRequest` requires (`release` or `reject`). Without them the app would try one kind then the other, burning attempts. Needs a server change so one entered code resolves to its kind. |
| 16 | Amount rows use IBM Plex Mono 700 (were 600). Weight judged on the sbs, not measured by pixels. |
| 17 | Strip spacing from the 21 px detail line: card top and strip line up with the mock within about 2 px (sbs-17). Not re-measured to the pixel. |

## Side effects and risks

- Login on :8210 returned 500 (`member_settings` missing: the other worker's migration `2026_11_28_000001_member_settings_and_media_uploads` was pending on `wk_dev_mai_gida`). I ran `php artisan migrate --force` after `--pretend` showed it only creates two tables. Local dev DB only.
- The brief said I was the only worker editing `mobile/`; another worker committed explore screens (`89da445`) while I worked. I staged my files by path and left theirs (`explore_filters_sheet.dart` unstaged, theirs). `pubspec.lock` is theirs; I did not touch it.
- Not checked: screens other than 05, 06, 08, 12, 14, 16, 17 after `letterSpacing: 0` on all text fields (01-04 and 07 inputs now track 0.5 px less; the mock tracks 0). 360 px width, pressed states, 11 at zero.
