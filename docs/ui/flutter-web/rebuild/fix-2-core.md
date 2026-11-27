# Fix round 2, core pieces (Plex Mono 700, row pitch, strip title, shadow)

Build: `flutter build web --base-href /app/` into `mai-gida/public/app` (gitignored, replaces the old build), served at http://127.0.0.1:8210/app/.
Pictures (untracked, 13 shows real codes, never commit): `docs/ui/flutter-web/rebuild/fix-2/` (`mock-NN|app-NN|pair-NN.png`, `capture.mjs`). 390x812, DPR 1, pixel scans.

## What changed

| # | Change | File |
|---|---|---|
| 1 | IBM Plex Mono 700 bundled: the web build's own `ibm-plex-mono-latin-700-normal.woff2` (fontsource, OFL, same family as the 400/600 files) converted to ttf with fontTools, same method as the existing files. Registered at weight 700. `HKv` mono (agent fee on 17) now asks for 700. The other mono spots that already asked for 700 (code digits 13, keypad, handover code, holds amount, stamp, deed strong) get the real face with no code change. | `assets/fonts/ibm-plex-mono-latin-700.ttf`, `pubspec.yaml`, `handover_parts.dart` |
| 2 | `TubaliRowItem`: Flutter draws a border inside the box, CSS outside. Padding 13/11 became 14/12 and the 1 px `.person-meta` gap was added. | `tubali_rows.dart` |
| 3 | `TubaliRuleStrip`: title 14 px bold, line 1.25; detail 12.5 px regular, line 1.4; dot top 5 (as `HRuleStrip`). | `tubali_form.dart` |
| 4 | Primary button shadow is the mock's exact `0 6px 16px rgba(141,51,20,.24)`: a `ButtonStyle.backgroundBuilder` draws fill and shadow, Material is transparent with elevation 0. Danger style uses the same builder (`rgba(180,35,24,.24)`). Disabled: flat 12% ink fill, no shadow. | `tubali_buttons.dart`, `app_theme.dart` |

## Measured (mock | app, before | after)

| Screen | Item | Mock | App before | App after |
|---|---|---|---|---|
| 18 | row pitch (top to top) | 73.5 (225, 298.5, 372.5) | 71 (227, 298, 369, 440) | **73.5** (227, 300.5, 374.5) |
| 18 | row height | about 61.4 | about 58.4 | **about 61** (227 to 287) |
| 03 | strip title | 14 bold | 14 w600 | **14 w700** (test asserts) |
| 03 | shadow below button bottom (RGB at +1, +6, +12 px) | 230,212,201 / 236,223,213 / 245,236,229 | not rescanned (fix-1 shared: 5 to 8 off in red) | 232,214,204 / 237,223,214 / 243,234,227 (within 3 per channel) |
| 13 | ink pixels, code digits "Release" tile | 550 | 600-face | **556** |
| 17 | agent fee amount | bold | 600 face (fix-1) | 700 face, visibly bold in the pair |

## Proof

- `flutter analyze`: No issues found.
- `flutter test`: 79 passed (76 before plus `test/core/tubali_core_metrics_test.dart`: row 61.4 +-1, strip title 14/w700, button shadow offset 0,6 blur 16).
- `dart format --set-exit-if-changed lib test`: 0 changed.

## Leftover uncommitted edits from an earlier worker

Committed on their own: `virtual_account.dart` and `landlord_lock_screen.dart` are line-wrapping only (dart format, no logic); `analysis_options.yaml` adds `windows/**`, `macos/**`, `linux/**` to the analyzer excludes; `pubspec.lock` moves `test_api` 0.7.14 to 0.7.12 (what Flutter 3.47.1 pins). Analyze and tests are green with them.

## Residual, not done

- Shadow is within 3 per channel, not identical (Skia blur vs browser blur). The hover colour (`--tubali-deep`) is not drawn.
- Row pitch on 18: my member sees different rows from the mock's (4 vs 3, other titles), so only pitch and heights were compared. The hold card above ends 2 px lower than the mock (214 vs 212), not part of this item.
- Browser bold mono in the mock is a synthetic bold of the 600 face; the app now uses a true 700, so stems are very close (ink 556 vs 550) but not the same glyph raster.
- 03: the brass dot is lighter than the mock's (#b47b09); `TubaliTokens.brass` differs. Not changed.
- The Material tap-target and hover/pressed states of the new button background were not checked on screen. Disk was 9.4 GB free at the end (already under 10 GB at the start); old `public/app-a` to `app-k` builds (41 MB each) are still there.
