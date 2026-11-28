# Full width on phones: no side margins under 600 dp

Code commit `f2482c2`.

## Deviations and unverified first

- `.gitignore` already held someone else's uncommitted lines; I appended `/docs/ui/flutter-web/rebuild/apk/` and committed only that line (their two lines stay unstaged).


Cause as briefed: `app.dart` wrapped every screen in `Center` + `ConstrainedBox(maxWidth: 390)` on a `plasterDeep` ground. Now an `AppFrame` widget: below 600 dp logical width the plaster-dots ground fills the screen (no gutters, no constrained box); at 600 dp and above the centred 390 column is unchanged (shortcut comment: no desktop layout yet).

- **Not checked:** pixel capture used the web build in Chromium at 1x. No phone or emulator at 412 or 430 dp. The signed-in member has no lettings, no inbox notices and a short Explore list (3 external flats), so list rows with long text, the glass sheets (pickers, links sheet), the deed, the handover and dispute screens were not seen at 412 or 430. `public/app` was not rebuilt (`compare-round-7.md` is still not committed). Captures came from two throwaway web builds (`--base-href /before/` at `3d7f7b7`, `/after/` at `f2482c2`) served on :8213 with the API proxied to :8212 (both stopped, worktrees removed).

Tests: `test/core/app_frame_test.dart`, widths 360, 390, 412, 430 (content equals the full width) and 600, 800 (content 390), set with `tester.view.physicalSize`. Mutation (`< phoneBreakpoint` changed to `< 0`) failed the 412 and 430 tests; restored. Full `flutter test`: 242 pass. `flutter analyze lib`: clean.

**390 unchanged:** nine screens captured before and after at 390 (sign-in, Explore, My lettings, Inbox, Bank, Property proof, Check quote, Post a flat, Settings). All nine PNG pairs are byte-identical (`cmp`).

**At 412 and 430 (after), what looks wrong:** nothing clearly broken on those nine screens. Header band and its teeth, the glass nav B, the docks, the chip rows (Kaduna/Abuja/Lagos wrap as before), the cards, the bank and quote forms and the two-column Post a flat fields all stretch to the width with the same 16 px side padding, no overflow or clipped text. Nothing was changed beyond the frame. Captures are in `docs/ui/flutter-web/rebuild/frame-fix/` (`<before|after>-<width>-<n>-<screen>.png`, untracked) with `capture.mjs`.
