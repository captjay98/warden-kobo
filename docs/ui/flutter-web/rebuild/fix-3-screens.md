# Fix round 3: screens 01-10, 12, 14, 17 (class A items of compare-round-2)

Scope: only the feature files of these screens. Shared theme and core widgets (S1 button label weight, S2 naira glyph, `TubaliRuleStrip`, `TubaliThumbDock`) belong to the other worker and were not touched. No build, no screenshots, nothing pushed. Proof: `flutter analyze` clean, `flutter test` 86 pass. New tests in `mai-gida/mobile/test/features/fix3_screens_test.dart`.

Red-first: tests 03 and 04 were run against HEAD copies of the two screens and failed (no match for `0803 563 4515`, no match for `· 0041928821`); the caption test failed on 1.35 vs 1.4; the picture-tag test failed on the doubled area; the chip test was sized to the mock chip (22.8 px). Then the fixes went in and all pass. A visual check against the mock was not run (no build), so every pixel claim below is a derivation from the mock CSS, not a measurement.

## Per screen

| Screen | Item | Result |
|---|---|---|
| 01 | S1 label weight | Not mine (shared theme). |
| 02 | S1 | Not mine (shared theme). |
| 03 | Subtitle `8035634515` instead of `0803 442 1908` format | **Fixed.** `_spaced` now prefixes `0` to a 10-digit number that starts 7, 8 or 9 (`verify_otp_screen.dart`). |
| 03 | Strip dot lighter than `#b47b09` | **Fixed.** The screen uses `PayRuleStrip(brass: true)`, which already draws `#b47b09`. `TubaliRuleStrip`'s brass token (`E5C158`) is core and stays as it is. |
| 04 | Strip shows masked number, mock shows the typed one | **Fixed.** The strip detail uses the number the member typed. No rule found that requires masking it (round 2 reached the same finding). |
| 04 | Strip wraps to two lines | **Fixed as a side effect, not measured.** The wrap came from the `••••••8821` text; `Access Bank · 0041928821` is 24 mono characters at 12 px. |
| 05 | Utility-bill and live-video pills | **Kept.** `.kiro/specs/mai-gida/requirements.md` line 87 requires all 3 proof options (prepaid meter, utility/estate bill, live video) and design.md MGP3 names Option B and C. The mock draws only the meter, so the other two stay as quiet pills under the card. |
| 05 | Dock caption 1 px low | **Fixed.** The mock caption inherits `line-height:1.4`; the app used the caption style's 1.35. Now 12 px / 1.4 (`_ProofDock`), +0.6 px in the dock, button moves up as in the mock. |
| 06 | Dock caption 1 px low | **Fixed.** Same change in `MockDock` (also reaches 07 and 08). |
| 06 | Textarea wraps after "agency", mock after "agency 15%" | **Not fixed.** Size 14, padding 13/10, border 1.5 and line height 1.4 already equal the mock CSS (`.field input,.field textarea`). Both screens 06 and 12 wrap earlier in the app than in the mock on the same text and width, which points at the text itself being wider in the app. Hypothesis, not checked: the bundled `hanken-grotesk-latin-*.ttf` files are about 32 KB each, the same size for 400, 600 and 700, so they may be one variable font that Flutter draws at its default weight and advance. That would also explain S1. For the core worker: check the `fvar` table and use `FontVariation('wght', n)` or static instances. |
| 07 | S1 only | Not mine. |
| 08 | Label `Annual rent + 10% fee` with ₦1,320,000 | **Kept as `Annual rent`, not fixable honestly.** A pasted quote carries only the rent and the quote's own agency percent (`ListingImportService` returns `rent_display`, `agency_display`, no total). The 10% fee is a per-listing agency fee, not a fixed rule (`LettingService` reads `agency_fee_minor` from the listing), so computing rent x 1.1 in the app would print a total the server never gave. Needs a `total_display` in the import response (class B). A listing opened from Explore already shows its all-in year-one total with its own label. |
| 08 | Extra "Copy WhatsApp message" and "Copy link" | **Kept.** Requirement 3.6 asks for a one-tap shareable WhatsApp message and onboarding link; the person who made the invite has no other way to send it. |
| 09 | S1 | Not mine. |
| 10 | Picture tag prints the area twice | **Fixed.** `LettingView.propertyLabel` adds the neighbourhood only when the title does not already contain it. Test `fix3_screens_test.dart` (both cases); the old assertion in `m3_4_lock_checkout_screens_test.dart` that pinned the doubled tag was changed to the single print. |
| 12 | Strip detail wraps to a second line | **Not fixed.** Same sentence, same 12.5 px, same padding as the mock; see the 06 note (text width, shared font). `HRuleStrip` was not changed. |
| 14 | "Release code / Reject code" pills | **Kept.** Requirements 7.2 and 7.3: the agent submits either code through `PartyGate`, and codes are stored hashed (boundary.md), so the app cannot tell which kind four digits are. The pills choose the kind sent to the API. |
| 17 | Card 4 px shorter than the mock | **Partly fixed, not measured.** Two derived changes: the Stamped chip line height 1.3 to 1.4 (mock `.chip` inherits 1.4; chip is baseline-aligned in `.money-hero`, so it pushes the row taller by about 1 px) in `HChip` (also used on 15 and 16), and the "Paid to" label height 1.4. Estimated +1.6 px of the 4. The remainder is not found by reading; needs a pixel scan on a build. |

## For the other worker (shared files)

- S1 and the line-width differences of 06 and 12 may share one cause: the Hanken Grotesk font files (see 06).
- `TubaliRuleStrip` brass dot is `E5C158`; the mock uses `#b47b09` (`.rule-dot--brass`). 03 now avoids it; the 02 biometric strip and the flat detail screen still use the core strip.

## Not checked

No build or screenshot comparison; screen 17's remaining 3 px; whether 04's strip fits on one line at 390 px.

`mai-gida/mobile/pubspec.lock` changed to `test_api 0.7.14` when `flutter test` ran with the installed SDK; it is not in my commit (the earlier commit pinned 0.7.12).
