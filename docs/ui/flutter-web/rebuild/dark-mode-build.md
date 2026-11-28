# MaiGida dark mode: build report

Code: `mai-gida/mobile`, local commits `9f9c224`, `be85034`, `e775388` (not pushed). Server code, `mai-gida/app`, `public/app` and the :8210 server were not touched. Captures and scripts: `docs/ui/flutter-web/rebuild/dark-build/` (pictures and logs are gitignored there).

## Deviations and unverified (first)

1. **Android emulator step skipped.** Free disk fell to 7.4 GB during the run (my own files are about 0.5 GB; the rest was used by other work), below the 12 GB floor, and a cold Gradle build needs several GB. No APK was built and `adb shell cmd uimode night yes` was not run. The `android` system-bar code (status and navigation bar icon brightness through `AnnotatedRegion<SystemUiOverlayStyle>` in `AppFrame`) is therefore **not seen on a device**. Run on the emulator: `flutter build apk --debug --dart-define=MAIGIDA_API_BASE=http://10.0.2.2:8213/api/v1`, then see `apk-build.md`.
2. **Compare round 7 was not committed when I started** (the only round-7 commit, `95a8adb`, says "partial"). So I built from clean worktrees under `.tmp/dm/` and served on :8213 (CACHE_STORE=file, database `wk_dm_dark`, a `pg_dump` copy of `wk_dev_mai_gida`, 55 lettings and 30 users) with a router script in `.tmp/dm/docroot`. `public/app` is unchanged. The :8213 server is still running.
3. **Stored choice loads after the first frame.** The Appearance choice is read from `flutter_secure_storage` asynchronously, so a stored Light on a dark phone can flash dark once on a cold start (comment `shortcut:` in `lib/app/theme/theme_mode.dart`). The mock's synchronous `localStorage` read before boot was not built. Not observed or measured.
4. **Light is pixel-identical except Settings** (see below), but the Appearance row (new) shifts nothing else. `brandInk`, `okInk`, `stopInk` are equal to `brand`, `ok`, `stop` in light by construction.
5. **No real photos exist in the app**, so photo treatment is a rule, not something seen (see Glass).
6. **Receipts / PDF**: the receipt screen is themed like the others (the app draws no PDF; the PDF is made by the server and stays light). Not checked on a downloaded file.
7. Dark values for tokens the mock table does not list (`paperWarm` `#2b221b`, `edge` `#5e4c3e`, nav edge and stitch at 60% / 85% of `#f2a583`) are my choice. Phones 20b, 20c and the first-launch diagram have no approved mock; the owner still needs to look at the Appearance row.
8. **Whole-suite dark run is not committed.** I ran all 242 existing tests against `AppTheme.dark()` by copying `test/` to a scratch folder and replacing `AppTheme.light()` (all passed, default 800x600 surface). Only `test/core/dark_mode_test.dart` is committed.
9. Not tested: nav A and C (not built, nav B only), the live-video screens, Explore / Flat detail / Post a flat screens on screen (they are in the unit tests but not in the 20 captures).

## What changed

- `lib/app/theme/design_tokens.dart`: `TubaliColors` (a `ThemeExtension`, 66 colours) with `light` (the exact old values) and `dark` (the mock's token table), `context.tubali`. `TubaliTokens` keeps only radii, spacing and tap sizes. Names with `Ink` (`brandInk`, `okInk`, `stopInk`, `brassInk`) are the colour as text or icon; the plain name is the fill (they differ in dark only).
- `AppTextStyles` is now built from a palette and read as `context.type.body` (73 uses), so text colour follows the theme.
- `AppTheme.light()` and `AppTheme.dark()` share one `_build(TubaliColors)`; text-button and progress-indicator colour use `brandInk`.
- `lib/app/theme/theme_mode.dart`: `ThemeModeStore` (existing `flutter_secure_storage`, no new dependency), `themeModeProvider`. `MaterialApp.router` has `darkTheme` and `themeMode`; `system` is the default, so web follows `prefers-color-scheme` and a phone follows its day/night setting live.
- Settings: Appearance card (Follow my phone / Light / Dark, help line changes with the choice) as in phones 20b and 20c.
- Painters now take their colours: plaster dots, band lattice (cream diamonds on terracotta in light, brass diamonds on the deeper band in dark), zanko peaks, nav B art (edge, stitch, cross-stitches and active peak use the lighter ink), dashed borders.
- Glass: fill, strong fill, solid fallback and edge come from the palette. Reduced motion, high contrast and the in-app switch still give the solid fill (tested in dark).
- Placeholder pictures: gradient from `art1..3`; the drawn house keeps its own colours and is dimmed in dark with a `ColorFilter` (brightness .62, saturate .85, the mock's `--art-filter`). **Photos:** the filter is applied only to the drawn placeholder (`tubaliArtDim`). The one real image widget (`Image.memory` in Post a flat) is not wrapped in it and is not dimmed.
- System bars follow the theme (`AnnotatedRegion` in `AppFrame`).
- Fonts and the naira glyph are unchanged.

## Counts (lib, before / after)

| | Before | After |
|---|---|---|
| `TubaliTokens.<colour>` references (constants, cannot follow a theme) | 315 in 42 files | 0 |
| `context.tubali.<colour>` references | 0 | 259 in 40 files |
| `Color(0x...)` literals outside the token file | 61 in 19 files | 41 in 12 files |
| `Colors.*` uses | 31 | 31 (white on fills, transparent) |
| `AppTextStyles.x` (fixed colour) | 75 | 0 (73 `context.type.x`) |

Literals left on purpose (theme-independent): dark-on-photo glass tags and facts strips (`0x9E24160E`, `0x42FFFFFF`, `0xFF382419`), the drawn house art and sun, the green stamp (`0xF015623A` with `0xFF8CC7A6` edge), shadows (`0x24160E` at low alpha), the bank-card text on its always-dark gradient (`0xFFE5D2C0`, `0xFFFBF8F2`), the checkout copy button, the header pill (`0x4724160E`), the invite tag.

## Tests

`test/core/dark_mode_test.dart` (10 tests, in the 252 that pass): light values equal the shipped ones; dark values equal the mock table; 21 text/background pairs computed in the test are at least 4.5:1 in both themes; themes carry their palette; glass is solid in dark with reduced motion; sign-in, sign-up and settings build in dark at 360, 390 and 430 wide with no exception; the Appearance row stores the choice, switches the theme at once and the help line follows. `flutter analyze`: only the old duplicate import in `nip_transfer_test.dart`.

Mutation checks (each restored byte-identical, confirmed by `cmp`): removing the store write (Appearance test red), setting dark `brandInk` to the band colour (palette and contrast tests red), making glass ignore the solid fallback (red).

## Light captures against the pre-change build (390 px)

Baseline: worktree of `6443cf9`; new: `e775388`; same server data; reduced motion. Compared with `cmp`:

- **Identical (byte for byte): 01, 02, 04 to 12, 14 to 19** (re-captured after the last two fixes).
- 03 differs: the script signs up a random phone number each run.
- 13 differs: the baseline capture differs from itself between two runs (codes screen), so it is not a theme change.
- 20 differs by design (the new Appearance card, `y` 394 to 608).
- A few first captures differed because the page had not finished loading (10 stuck on sign-in, 15 on a spinner); they were identical on recapture.

## Dark captures against the mock

Pairs (the mock's dark phone, cropped from `dark-mocks/pair-sNN.png`, on the left; the app dark at 390 on the right): `dark-build/pairs/pair-NN.png`, made by `pairs.mjs`. **I looked at all 20**: 01 02 03 04 05 06 07 08 09 10 11 12 13 14 15 16 17 18 19 20. The app shows other seeded data than the mock (names, amounts), which is not a theme difference.

Found and fixed during inspection:
- 09 and 11: text on the always-dark bank card used the paper token and came out dark on dark.
- 10: the "If keys work" selected tab was a white pill with cream text; the drawn house windows were lavender because of a wrong dim matrix.
- 08: the photo tag text was dark; "Copy WhatsApp message" and "Copy link" were terracotta-fill coloured and hard to read (text buttons now use `brandInk`).

Seen after the fixes: 09, 10, 11 and 08 (re-captured). Not re-captured after the last two commits: the other pairs, which the changes (text-button and spinner colour, invite tag text) do not touch except the text links on 05/06 (the "Use a utility bill" outlined buttons looked fine before).

Remaining visible differences from the mock: nav B in the app shows the active peak and underline, the mock a soft pill behind the active tab; the status-bar area is not drawn (browser capture); Settings has the extra "Your letting agent" row that is also in light.

## Reproduce

```
cd mai-gida/mobile && flutter test
git worktree add --detach .tmp/dm/dark <sha> && (cd .tmp/dm/dark/mai-gida/mobile && flutter build web --base-href /app/)
ORIGIN=http://127.0.0.1:8213 OUT=<dir>/ SCHEME=dark node docs/ui/flutter-web/rebuild/dark-build/capture.mjs   # then pairs.mjs, diff.mjs
```
