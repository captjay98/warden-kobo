# MaiGida Flutter: shared pieces rebuilt to the phone mock

Authority: `docs/ui/mocks/mai-gida.html` (390 px phones, its CSS).
Code commit: `c457cf0` (local, not pushed). Flutter 3.47.1 from `~/fvm/versions/3.47.1/bin`.
Checks run: `flutter analyze` (no issues), `flutter test` (46 passed; 45 before plus one new shell test).
Web built with `flutter build web --base-href /app/` and copied into `mai-gida/public/app` (gitignored).
Screenshots served from `php artisan serve --port=8210`, taken with Playwright at 390x812 and saved beside this file.
The PNGs are gitignored (`/docs/ui/flutter-web/rebuild/*.png`); only this file is tracked.

## Spec change

`.kiro/specs/mai-gida/tasks.md`: M3.2, M3.3, M3.4 and M3.5 unticked, each with the line
"unticked 2026-11-27: not compared 1:1 with docs/ui/mocks/mai-gida.html; re-ticks only after a screenshot pair review". Nothing else changed.

## The 8 pieces

| # | Piece | Mock source | Files | Result |
|---|---|---|---|---|
| 1 | Header | `.app-head`, `.zaure-badge`, `.app-head__pill`, `.lattice` | `lib/core/widgets/tubali_screen_head.dart`, `lib/core/widgets/tubali_form.dart` | Solid Tubali red band (`#8d3314`), padding 10/18/13, white 32 px icon tile (radius 9), Besley serif title 18/700 in white, sub-line 12 px `#f4d8cb`, pill on `rgba(36,22,14,.28)`, closed by the white-diamond lattice strip. `TubaliFormScaffold` (screens 01-11) now uses the same head, so every screen gets the red serif header. |
| 2 | Screen layout | `.p-main` `justify-content:flex-end`, `.p-main--top` | `lib/core/widgets/tubali_form.dart` | `TubaliFormScaffold` body is bottom-aligned (padding 14/16/12) and scrolls when taller than the screen. New `alignTop` flag gives `.p-main--top`; no screen sets it yet. |
| 3 | Chip row | `.fpill`, `.fpill.is-on` | `lib/core/widgets/tubali_form.dart` (`TubaliSelectPill`) | Pill sized to its label (min height 40, 13 px padding, 13/600), hairline border, filled dark ink with plaster text when chosen. In a `Wrap` it forms one wrapping row; it no longer stretches full width and is no longer cream or brass. |
| 4 | Buttons | `.cta`, `.btn-soft`, toggle `.is-on` | `lib/app/theme/app_theme.dart` | Primary: 50 px, radius 14, 15/700, red with a red drop shadow (elevation 6, `0x3D8D3314`). Secondary: 44 px, radius 12, plaster fill, hairline, 14/700. Button text sets `fontFamily: 'Hanken Grotesk'`; without it, web fell back to Roboto, which is not bundled, and the labels drew blank. Switch, checkbox and radio "on" states are green (`--ok`). |
| 5 | Card-top band | `.lattice` | `lib/core/widgets/tubali_painters.dart` (`TubaliBandLatticePainter`), `lib/core/widgets/tubali_form.dart` (`TubaliCard`) | 10 px solid red band with white diamonds and red inner diamonds on a 20x10 tile, the same geometry as the mock's SVG. The card is radius 18 with a soft shadow, body padding 14/16. |
| 6 | Inputs | `.field input`, `.field label` | `lib/app/theme/app_theme.dart`, `lib/core/widgets/tubali_form.dart` (`TubaliTextField`) | White fill, 1.5 px hairline, radius 12, min height 46, red when focused. Phone and number fields use IBM Plex Mono at 14. Labels are 12/700 muted. |
| 7 | Bottom tab bar | `.p-tabs`, `.ptab.is-on` | `lib/core/widgets/tubali_shell.dart`, `lib/app/router/app_router.dart`, `test/widget_test.dart` | Four tabs: Lettings (`/holds`), Inbox (`/inbox`), Bank (`/verify/bank`), Settings (`/settings`). 48 px tabs, 11/700 labels, the chosen tab is red on `--tubali-soft`. The app now opens on `/holds`. |
| 8 | Wide viewports | none (stopgap) | `lib/app/app.dart` | `MaterialApp.builder` caps the app at a 390 px column, centred on `--plaster-deep`. Marked `shortcut:` in code until a desktop mock exists. |

Token values in `lib/app/theme/design_tokens.dart` were aligned to the mock's `:root` (paper, muted, line, tubali-deep, tubali-soft, ok-soft, stop-soft, brass-soft). `plasterDeep` and `stopLine` were added.

### Where Explore, Holds and Check went

- Holds is the Lettings tab (`/holds`, the mock's s18 "My Lettings").
- `/explore` and `/check` moved into the Lettings branch, so the Lettings tab stays lit on both.
- Explore is reached from the Lettings screen's existing "New letting or check quote" button, which goes to `/explore`.
- Check is reached from a new secondary dock button on Explore, "Check a WhatsApp quote", which goes to `/check`. This is the only screen file edited (`lib/features/explore/presentation/explore_screen.dart`, 5 lines). The tab removal forced it, because otherwise `/check` had no way in.
- A new widget test checks that `/explore` and `/check` both open inside the shell.

## Screenshot pairs (390 px, beside this file)

| Screen | App | Mock |
|---|---|---|
| 01 Sign up | `app-signup.png` | `mock-signup.png` |
| 04 Payout bank | `app-bank.png` | `mock-bank.png` |
| 06 Check quote | `app-check-quote.png` | `mock-check-quote.png` |
| 18 My lettings | `app-holds.png` | `mock-holds.png` |
| Extra | `app-explore.png` (Explore has no mock screen), `app-wide-1280.png` (centred column) | |

## Honest remaining differences

- **Unverified**: nobody has compared each of the 20 screens 1:1 yet. Four pairs were looked at here. M3.2-M3.5 stay unticked until a pair review.
- `app-holds.png` shows only the loading spinner: the browser was not signed in and the API answered 401. The list, the dark total card and the CTA were not seen in the app.
- The naira sign (₦) draws as an empty box in the body font on web. The Hanken Grotesk Latin subset has no glyph for it and there is no fallback font. Seen in `app-check-quote.png`. Not fixed.
- The mock's `.zankwaye` row (plaster with small red peaks above the header) still uses the old `ZankwayeCrownPainter`, so its shape differs from the mock.
- Screens 12-23 build their own heads and lists and still call `ZankwayeCrownPainter` or `HausaLatticePainter` directly in 21 places. They get the new header only where they use `TubaliScreenHead`. Their bodies are not bottom-aligned, because they do not use `TubaliFormScaffold`.
- The mock uses two chip kinds: `.fpill` for filters and `.pill-btn` (flex:1, radius 11, red when chosen on bank and role pickers). Only `.fpill` exists, so the bank and role choices are dark pills instead of equal-width red or dark buttons.
- The screens' content differs from the mock, and these are screen-level changes outside this item. Examples: sign-up has a password field the mock lacks, bank shows six banks plus NIN and name fields, and bank has no matched-person strip.
- The danger buttons (the mock's red `.cta` for dispute and the stop-coloured `.btn-soft` for sign out) are not shared theme variants. The settings screen still styles its own sign-out button.
- Bottom tabs have no unread dot on Inbox. The mock shows one.
- Desktop is a stopgap 390 column. There is still no desktop mock.
- Not run: the Playwright sweep `e2e/specs/letting-mai-gida.spec.ts` and the matrix at 360/1024/1440. No APK was built. Nothing was pushed.
