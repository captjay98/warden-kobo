# Nav B and glass surfaces: build notes

Mock: `docs/ui/mocks/mai-gida-glass.html`. App commit: `6fcea56` (local, unpushed). Build: `flutter build web --base-href /app/` from HEAD, copied to `mai-gida/public/app`, served at http://127.0.0.1:8210/app/ (390x812). Pairs (mock left, app right) are in `docs/ui/flutter-web/rebuild/glass-pairs/` (untracked PNGs, `capture.mjs` tracked). Pairs were captured by the builder; they are not an independent review.

## Differences (deviations first)

Classes: A = app is wrong, fix needed; B = seed data differs from the mock, not a code gap; C = owned by another worker or screen; D = could not be verified.

| # | Where | Difference | Class |
|---|---|---|---|
| 1 | My lettings (`pair-nav-lettings`) | App capture is stuck on "Loading your holds…" with a stray spinner fragment, so list, header chip and hold card were not seen beside the mock. Same for the deed screen (`pair-pay`). Only the nav and the dock were compared on both. | D |
| 2 | Explore (`pair-explore`) | Explore cards in the app have no picture, so there is no glass tag over a photo. The mock puts glass "Verified" and "2 beds" tags over the card picture. Glass is not applied here because there is no photo to blur. | C (browse screens owner) |
| 3 | Explore sticky dock | App dock sits above the nav and shows two buttons; the mock has no dock on Explore. | C |
| 4 | Filters sheet (`pair-filters`) | Sheet is glass and sits over the dimmed list, but its content differs from the mock (State, City, Max all-in, Verified-only switch vs Town, Bedrooms, budget range). The sheet container is mine; the fields are the browse worker's. | C |
| 5 | Flat detail (`pair-flat`) | Picture tag and facts strip are glass and clip to the strip only. Facts differ ("Kaduna / Unverified" vs "96 m2 / Gated"), no "1 / 5" counter, picture is taller, header chip reads "Pending verification". Seed data and unbuilt fields. | B and C |
| 6 | Flat detail dock | Dock is glass with the primary button solid, as in the mock. The fee-check note is under the dock edge because the app body is longer. | B |
| 7 | Nav (`pair-nav-lettings`, `pair-nav-inbox`) | Peaks, stitch line, X marks, thin glyphs, active peak and underline match the mock. The Inbox unread dot shows only when the member has unread notices; the mock member has two, the captured member has none. | B |
| 8 | Reduced transparency (`pair-flat-rt`) | Solid fallback shows: tag and strip become opaque dark, no blur. Captured with the browser's reduced-motion flag, which is what the app maps to the fallback on web. | none |

## What was built

- Bottom nav B: zanko peaks on the top edge with a stitch line, custom thin-outline glyphs, active-tab peak, Inbox unread dot, tap targets at least 52x44. The shell floats the bar over content.
- `TubaliGlass` widget with a solid fallback when `MediaQuery.disableAnimations`, high contrast, or the in-app switch is on.
- Glass on: Flat detail picture tag and facts strip, deed review picture tag, sticky dock, Filters sheet. Solid: money, codes, inputs, keypad.
- Cost limits: blur is clipped to the small tag, strip, dock or sheet area, wrapped in `RepaintBoundary`, never on a scrolling full-screen list.
- Tests (14 new): tab labels, unread dot, fallback path; red first and mutation-checked. `flutter analyze` clean at HEAD.

## Not done or not checked

- `flutter test`: 147 pass at HEAD `f1ac8e3` plus this doc (re-run this turn); `flutter analyze` clean.
- No device or APK check; real BackdropFilter cost on low-end Android is untested. Web capture only.
- Items 1 and 2 above remain open for the independent compare.
