# MaiGida Flutter: shared pieces, round 2

Authority: `docs/ui/mocks/mai-gida.html`. Follows `shared-pieces.md`. Local only, nothing pushed, no APK.
Checks: `flutter analyze` no issues; `flutter test` 46 passed (the Explore/Check shell test was changed, no new test count);
Pest `tests/Feature/InboxUnreadTest.php` 1 passed (written after the code, not red first).
Web rebuilt (`--base-href /app/`) into `mai-gida/public/app`. PNGs (untracked, gitignored) beside this file: `p2-app-{signup,bank,holds2,inbox,settings,check}.png` next to `p2-mock-{signup,bank,holds,inbox,settings,dispute,lock}.png`. `p2-app-holds.png` is the post-login Explore page, use `holds2`.

## Points

| # | Point | Result | Files |
|---|---|---|---|
| 1 | Header peaks, no lattice strip | Done. `TubaliScreenHead` now draws the mock's `.zankwaye` (12 px plaster, five red peaks, the mock's SVG path scaled to width) above the band; strip under the band removed. | `core/widgets/tubali_screen_head.dart`, `tubali_painters.dart`, `tubali_form.dart` |
| 2 | `.pill-btn` | Done. `TubaliPillButton` + `TubaliPillRow` (equal width, min 42, radius 11, 1.5 px line; chosen = ink, or red with `tubali: true`). Used on sign-up roles (ink) and the bank picker (red). `.fpill` (`TubaliSelectPill`) kept for filters. Bank has 6 banks, so the row wraps at 3 per row (mock shows 4). | `tubali_form.dart`, `sign_up_screen.dart`, `bank_kyc_screen.dart` |
| 3 | Naira glyph | Done. Noto Sans subset with only U+20A6 (400/600/700, OFL, 2 KB each) bundled as family `Noto Sans Naira`, set as fallback in the text styles, theme and buttons. Seen as ₦ in `p2-app-check.png` (₦2.5M) and Explore. No CDN. | `assets/fonts/noto-sans-naira-*.ttf`, `OFL-NotoSans.txt`, `pubspec.yaml`, `app_text_styles.dart`, `app_theme.dart` |
| 4 | Danger variants | Done. `TubaliButtonStyles.danger` (stop red `.cta`, via `TubaliThumbDock(primaryDanger: true)`) on the dispute screen; `dangerSoft` (stop text, stop-line border) on Settings sign-out. Dispute screen not screenshotted (needs a letting). | `tubali_buttons.dart` (new), `tubali_dock.dart`, `open_dispute_screen.dart`, `settings_screen.dart` |
| 5 | Inbox unread dot | Done, with a backend addition. `GET /api/v1/inbox/unread` returns a count and marks nothing read (the existing `GET /inbox` marks read, so the shell could not use it). Tab shows the 7 px dot while unread > 0, and not on the Inbox tab. Not seen on screen: the test account has no unread notices. | `tubali_shell.dart`, `inbox_repository.dart`, `inbox_providers.dart`, `mai-gida/app/Http/Controllers/Api/InboxController.php`, `routes/api.php`, `tests/Feature/InboxUnreadTest.php` |
| 6 | Screens 12-23 onto shared head and scaffold | Done. Holds, Inbox, Settings use `TubaliFormScaffold(alignTop: true, gap: 12)` (the mock's `.p-main--top`). Screens 12-17 and 22-23 (lock, deed, checkout, keys ready, handover, keypad, dispute, resolver, receipt) keep their own `Scaffold` and dock but use `TubaliMain` (new, the `.p-main` bottom-aligned scroll column) instead of `ListView`, and the head draws the peaks. All 21 `ZankwayeCrownPainter`/`HausaLatticePainter` calls outside the head are gone (grep clean). `HausaLatticePainter` class is now unused. | `lib/features/{holds,inbox,settings,lock,checkout,handover,disputes}/presentation/*` |
| 7 | Tabs on onboarding | Done. The mock shows tabs only on 18-20. `TubaliAppShell(showTabs: !tabless(path))` hides them on `/verify/*` (bank, 04) and `/check` (06). Sign-up, sign-in, OTP were already outside the shell. Test updated. | `tubali_shell.dart`, `app_router.dart`, `test/widget_test.dart` |

## Remaining differences

- Screen content is unchanged by design: sign-up has a password field the mock lacks, bank has NIN and name fields, sign-in has a biometric strip, Explore has no mock.
- Screens 12-17, 22-23 were converted to `TubaliMain` but not screenshotted against mocks (no letting in the test account); holds list, dark total card and the dispute screen were not seen on screen. Holds showed the empty state only.
- Inbox is empty for the test account, so message rows and the dot were not seen.
- Bank tab sits on the onboarding bank screen, so tabs are hidden there and the user leaves it with Back.
- Mock header uses a larger sign-up kicker ("MaiGida" title vs the mock's brand block) and pill positions were not compared pixel by pixel.
- Local env: the `cache` table is missing in `wk_dev_mai_gida`, so login 500s with the default `CACHE_STORE=database`. The screenshots used `CACHE_STORE=file php artisan serve --port=8210`. `.env` not changed.
