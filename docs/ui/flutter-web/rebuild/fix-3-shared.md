# Fix round 3, shared pieces (S1, S2, S3, screens 18, 20, 16)

Scope: `mai-gida/mobile` theme, core widgets, shell, settings. Not touched: screens 01-10, 12, 14, 17.
Build: `flutter build web --base-href /app/` copied into `mai-gida/public/app` (served on :8210). No APK. Disk stayed at 10 GiB free; no extra build dirs were made.

## S1 button label weight (root cause found)

Not a font-file problem. The three Hanken Grotesk files are separate static faces (checked with fontTools: H-glyph area 150880 / 195302 / 215645 for 400 / 600 / 700).
The cause: `filledButtonTheme` and `outlinedButtonTheme` passed `textStyle` through `styleFrom`, and Material's default label style (14 / w500 / 0.1 tracking) won. A widget test read the effective label style before the fix: `Hanken Grotesk 14.0 w500 0.1`. So the label was 14 px medium, not 15 px bold.
Fix: `app_theme.dart` sets the style with `ButtonStyle.copyWith(textStyle: ...)`: `.cta` 15 / w700 / 0 spacing, `.btn-soft` 14 / w700 / 0 spacing, both with the `Noto Sans Naira` fallback.
Test (red first, 14 / w500 before): `test/core/tubali_button_label_test.dart`.

Measured, light pixels in the primary button (script `fix-3/ink2.mjs`), mock / before / after:

| Screen | mock | before | after |
|---|---|---|---|
| 01 | 546 | 382 | 697 |
| 02 | 432 | 303 | 532 |
| 05 | 484 | 327 | 605 |
| 11 | 520 | 329 | 645 |
| 18 | 615 | 436 | 744 |

After the fix the label is 1.21 to 1.28 times the mock's ink, not 0.70. The label width and glyph shapes now match the mock exactly (3x crop `fix-3/after-btn-01.png`: "Continue with SMS code" spans the same x range). The extra ink is Skia text rendering of light-on-dark text against Chrome's, not a size or weight difference; I did not try to tune it. Before, the label was visibly smaller and lighter (`fix-3/before-btn-01.png`).

## S2 naira in button labels

Same cause: the default label style carried no `Noto Sans Naira` fallback. With S1 the sign draws: 11 "I have sent ₦1,320,000" (`fix-3/nairaN-11.png`) and 15 "Freeze ₦1,650,000 & open dispute" (`fix-3/nairaN-15.png`). The widget test asserts the fallback on both button styles.

## S3 Inbox tab dot: not a bug

The dot code works (`TubaliAppShell`, key `inbox-tab-dot`, count from `GET /inbox/unread`, which marks nothing read). Opening the Inbox does mark notices read (`InboxRepository.fetch` comment, and the round-2 capture opened 19u first), so 18t and 20t had a count of 0. Round 2's guess was right.
Added `test/widget_test.dart` "Inbox tab dot shows while a notice is unread" (count 1 gives the dot). Not tested: the dot hiding on the Inbox branch, and a live tenant with an unread notice (no unread seed left; not created).
Side effect of the new settings capture: 20 (landlord `08030000004`) shows the dot in `fix-3/sbs-20.png` because that member has an unread notice, matching the mock.

## 18 row icon

`TubaliHouseIcon` now paints the mock's path `M4 21V9l8-6 8 6v12` (stroke 2 in a 24 box, drawn at 18 px) instead of `Icons.home_outlined`. First attempt stretched to 36 px because the Container's tight constraints ignored the painter size; wrapped in `Center`. Crop: `fix-3/icon-18.png` (mock above, app below) matches. Shared by 18, holds and the deed review. Test: `tubali_core_metrics_test.dart` (written after the fix, not red first).

## 20 settings

Removed the "Your details" row. The profile sheet is now reached from a "Your details" button at the bottom of the "Your letting agent" sheet (R23.9 row kept). Rows now match the mock's four plus the agent row. Test `m3_5_...` updated to open the agent sheet first.

## 16 allocated state (captured)

Resolver `08030000005`, MG-KD-00D063, ₦1,200,000 typed into Refund to Tenant (`fix-3/app-16.png`, `fix-3/cap16.mjs`). Does it match the mock? Mostly yes: green dot, "₦0.00 left to allocate", brown enabled "Settle & refund ₦1,200,000", amount in mono. Remaining differences:
- B frozen total ₦1,200,000 vs mock ₦1,320,000 (the hold excludes the agency fee).
- C extra "Dispute summary / View" row at the top of the card, so the card is one row taller.
- Button was not pressed (it would settle the dispute).
Fields only accept input via Playwright `locator('input:not([disabled])').first().fill()`; the semantic twin inputs are disabled.

## Gates

`flutter analyze`: no issues. `flutter test`: 88 passed (was 79).

## Remains

- Primary label ink is about 1.25x the mock in Skia; shape matches.
- S3 dot with a live unread notice on 18 not re-captured.
- Screens' own pictures are untracked in `docs/ui/flutter-web/rebuild/fix-3/` and not committed (nothing shows codes, but they are regenerable).
