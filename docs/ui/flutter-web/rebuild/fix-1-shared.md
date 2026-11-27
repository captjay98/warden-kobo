# Fix round 1, shared pieces (S1 to S5, inbox dot, log leak)

Scope: `lib/core/*`, `lib/app/*`, the MaiGida PHP bootstrap. No `lib/features/*` touched.
Build: `flutter build web --base-href /app-h/` into `mai-gida/public/app-h` (gitignored), served at http://127.0.0.1:8210/app-h/.
Pictures (untracked): `docs/ui/flutter-web/rebuild/fix-1/shared/` (`mock-s01|s02|s18.png`, `before-*.png`, `after3-*.png`).
Measured with Playwright at 390x812, DPR 1, pixel scans of the PNGs (scripts not committed).

## Why the CTA was 42 px

`shared-pieces.md` was right about the theme (`minimumSize` 50, 44). The cause is `ThemeData.visualDensity`: it defaults to `adaptivePlatformDensity`, which is **compact on web and desktop** and shaves 8 px off every button (50 to 42, 44 to 36). Every widget test runs as Android (standard density), so tests saw 50. Fix at the source: `visualDensity: VisualDensity.standard` in `AppTheme.light()`. The buttons also use `MaterialTapTargetSize.shrinkWrap`, otherwise the 44 px secondary lays out at 48 px and shifts the dock 4 px.

## Measured (before -> after, mock)

Rows scanned at x=40. "Mock" images are 813 px tall (the phone frame adds 1 px), so bottom-anchored items in the mock sit 1 px lower than in the 812 px app; the sizes and gaps are what is compared.

| Item | Screens | Before | After | Mock |
|---|---|---|---|---|
| S1 primary height | 01, 02, 18 | 42 | **50** | 50 |
| S1 label | all | about 14 (per review, not re-measured) | 15 px bold (theme) | 15 |
| S1 shadow, rows under button | 01 | 3 faint rows (246,241,235 at +8) | 4+4 rows (222,211,203 then 233,224,216) | 5+3 rows (230,212,201 then 237,223,214) |
| S2 secondary height (border to border) | 01, 02 | 36 (758-793) | **44** (750-793) | 44 (751-794) |
| Gap CTA to secondary | 01, 02 | 8 | 8 | 8 |
| S4 title ink top y | 01, 02, 18 | 24 | **26** | 26 |
| S4 title ink width | 01 "MaiGida" | 84 | **82** | 82 |
| | 02 "Welcome Back" | 142 | 139 | 140 |
| | 18 "My Lettings" | 118 | 114 | 115 |
| S5 input fill | 01, 02 | white (255,255,255) | white | white |
| S5 label pitch (input top to next input top) | 01 | 80 | **77** | 77 |
| | 02 | 77 | 77 | 77 |
| Header band height | 01, 02, 18 | 5-71 | 5-71 | 6-71 (1 px frame) |

Notes:
- S5 fill was already white in this build (`inputDecorationTheme` sets it). The review's "cream" did not reproduce, so nothing changed there. Only the field gap changed (12 to 10, label line height 1.26).
- S1 shadow: Material's elevation shadow cannot take an offset or blur. Elevation 8 with `rgba(141,51,20,.30)` matches the green and blue channels of the mock (211 vs 212, 203 vs 201) and is 8 darker in red. Not pixel-exact. An exact shadow needs a wrapper widget on every CTA, which means editing feature screens.
- S4 title: `letterSpacing -0.15` and a 2 px downward paint offset (same layout box, so the subtitle does not move). The mock's subtitle is 12 px Hanken; ours measures about 4% wider ("Your rent reaches the real landlord" 194 vs 183 px wide). Not changed, not in S1 to S5. Likely CanvasKit text advance, not verified.

## S3 header glyphs

New `lib/core/widgets/tubali_glyphs.dart`: the mock's SVG path data (24 box, stroke 2.2, butt caps, miter joins, no fill), a 60-line SVG path parser (M L H V A C Z, relative and absolute) and a `CustomPaint` widget. No new dependency, no CDN. `TubaliScreenHead` draws them in the 32 px tile. Screens still pass Material `IconData` (not mine to edit), so `TubaliGlyphs.forHead(icon, title)` maps the icon plus the title to the mock's glyph: house with door, plain house (sign in, new letting), chat, round bubble (check quote), pavilion bank, bolt, link, lock, key with and without the short tooth (keys ready, test the keys), square (enter code), warning, scales, tick, settings. An icon it does not know falls back to the Material icon (Explore Flats has no mock; it keeps Material). Once a screen is edited it can pass the paths directly.

## Inbox tab dot (18, 20)

The unread count was fetched once and cached; a read made before sign-in, or a notice arriving while the member sat on another tab, never lit the dot. The shell now re-reads it when it opens and every minute (`Timer.periodic`, commented as a shortcut). Checked in the build: a freshly registered member (the OTP notice is unread) signs in and the Inbox tab shows the red dot on My Lettings and Explore (`after3-after-login.png`). Not tested on screen 20 separately (same shell). No widget test for the shell timer.

## Log leak

`mai-gida/bootstrap/app.php` sets `ini_set('zend.exception_ignore_args','1')` before the app is built, so it holds under `artisan serve`, Lambda and tests. `tests/Feature/LogTraceArgsTest.php`: the trace has no `args` and a logged exception contains no argument value (both red with the line removed: 2 failed, green with it). The old `storage/logs/laravel.log` (1.7 MB, holds password prefixes) is in `~/.Trash/maigida-laravel-2026-11-27.log`. Please empty the Trash once you have confirmed it is not needed. I did not read the file.

## Proof

- `flutter analyze`: No issues found.
- `flutter test`: 74 passed (includes 4 new in `test/core/tubali_dock_metrics_test.dart`: dock 50/44 on Android, macOS and Windows, glyph paths parse and stay in the 24 box). Dock test seen red without the fix: macOS and Windows 42 not 50, Android secondary 48 not 44.
- Pest: `LogTraceArgsTest` 2 passed; `ApiV1ContractTest` 4 passed including `zero secrets/codes leaked` (it failed before on the old log).

## Not done or not checked

- Shadow is not pixel-exact (above). Subtitle width 4% over (above).
- Only 01, 02, 18 measured; the other screens inherit the same shared pieces. 18 was reached for a member with no lettings, so the card list differs from the mock; header, CTA and tab bar were compared.
- Hover and focus fill: a focused password field showed a grey fill in one screenshot (`before-after-login.png`, 244,244,244). I did not chase it.
- A test member `08035550177` ("Fix One", password in my scratch script) was registered through the API in the sandbox DB.
- `mai-gida/.gitignore` also carries another worker's `/public/app-k` line that was in the file when I committed it.
