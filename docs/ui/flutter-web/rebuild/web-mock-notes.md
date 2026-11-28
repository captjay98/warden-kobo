# MaiGida Web (desktop) mock: notes (revision 2, light and dark)

Mock: `docs/ui/mocks/mai-gida-web.html` (one file, 87 frames, fonts from `mai-gida/public/fonts`, no remote assets). Pictures: `docs/ui/flutter-web/rebuild/web-mocks/*.png` (untracked; the scripts `shoot-web.mjs`, `contrast.mjs`, `tokens.mjs` are in the scratch folder `.tmp/dark`, not committed; `shoot.mjs`, `contrast.mjs` and `contrast.md` inside `web-mocks/` are revision 1 and stale). Dark phones are in `docs/ui/mocks/mai-gida-dark.html`, with the dark tokens and Flutter plan in `dark-mode-notes.md`. Nobody has run any of this in Flutter. Sections after "Contrast" are carried over from revision 1 and talk about the terracotta rail (option B below) unless they say otherwise.

## Deviations from the brief (first)

- **Frames grow to fit their content.** In revision 1 every frame had a fixed height and the detail pane was cut off at the bottom. Now the window height is a minimum, so the whole detail pane shows (the app scrolls the panes). The navigation-option frames are the exception: they are a fixed 900 px (or 620 px) viewport on purpose, so the dock can be seen over scrolled content.
- **List rows lose the ID and the role.** Both moved to the detail header, as asked. Long titles now cut with an ellipsis on one line in the list and show in full in the detail. The 768 list also drops the "Disputed" chip into More filters so the chip row never wraps.
- **Keyboard hints moved to a `?` popover** (frame `w01c`). The line "No bulk money actions: every payment is one letting at a time" moved into the popover.
- **Explore and Flat detail show a neutral tile, not a house.** Letter tile, lattice band, "No photo yet", tag on the top left. The three small thumbnails on Flat detail are gone: real listings have no photos.
- **Dark theme toggle is in the page header** (Light, Dark, Follow system, default Follow system). Frames the owner asked to see in dark are pinned dark so the PNGs do not depend on the toggle.
- **The mock does not fake a scroll position for the rail.** The two rail options are drawn on the shell frame at 1440 and scaled to 49 % side by side.
- JavaScript in the file only builds the repeated markup and flips the theme attribute. It fetches nothing.
- The 41-row contrast table of revision 1 is replaced by a 72-row table per theme (below); every row passes.

## Spacing scale

One scale for every gap, padding and margin: **4 / 8 / 12 / 16 / 24 / 32 / 48** (CSS `--s1` to `--s7`).

| Token | px | Used for |
|---|---|---|
| s1 | 4 | icon to label, chip padding top and bottom, tight stacks |
| s2 | 8 | inside a control, between chips, label to field |
| s3 | 12 | chip padding sides, between related rows, inside small cards |
| s4 | 16 | **minimum row padding** (list rows, card sections), gap between cards in a group |
| s5 | 24 | card padding sides, **gap between sections**, page gaps |
| s6 | 32 | page side padding at 1440, detail pane side padding |
| s7 | 48 | gap between the gallery frames (not part of the product) |

Row rules: a list row has two lines at most (title and amount; person and status chip), padding 16 all round. The detail pane has at most three sections ("What happens next", "The money", "The record"), each with a heading and 24 px between sections.

Flutter note: `TubaliTokens` has `s1..s6 = 4, 8, 12, 16, 20, 24`. The web scale is 4, 8, 12, 16, 24, 32, 48. `s5 = 20` is not on the scale; if this scale is adopted, change `s5` to 24, `s6` to 32, add `s7 = 48`, and review the 69 uses of the `s`/`r` tokens.

## What was too tight in revision 1 and how it changed

| Problem (owner's words and my read) | Change |
|---|---|
| Rows packed a 3-line title, name, date, ID, role, chip and amount into about 90 px | Two lines, padding 16, about 82 px, ID and role in the detail header |
| Filters jammed above the list | Own rows: search, status chips, then a "More filters" button that opens Role, Estate, Status, Money (frame `w01b`) |
| "Where the money goes" legend tight | One column, name left and amount right, 8 px between rows |
| Keyboard hint bar cut off at the bottom | Gone from the list; `?` popover in the title row |
| Detail pane stacked five cards with little gap | Three headed sections, 24 px between sections, 16 px between cards |
| Heavy full-height terracotta rail | Cream rail option (A), see below |
| House drawn on every Explore card | Neutral tile, "No photo yet" |

## Rail options (frames `w00-rail-options-light`, `-dark`)

- **A, cream rail.** Cream body. Terracotta appears in three places only: the wordmark band at the top (the same red band the phone header uses), the active item with its larger peak, and the thin peak edge on the right. This is the phone's "red band on cream" identity.
- **B, terracotta rail.** The first version: 236 px of solid red.
- **Recommendation among rails: A.** B puts a large block of red beside the content and reads as a sibling product. A keeps the same widths (236, 92, 68), the same items and the same peaks, so the Flutter cost is the same.

## Navigation options (section "Navigation options" on the page)

Drawn on the shell frame at 1440, 1024 and 768 and on My lettings at 1440, light and dark: **A** roofline top bar, **B** floating dock plus "Where to?" command bar, **C** deal ribbon. **D** is a "Today" home board that works with any of them. The cream rail is the baseline for comparison.

| | A Roofline | B Dock + Where to? | C Deal ribbon | D Today |
|---|---|---|---|---|
| Space taken | 64 px at the top (bar 56 + peaks 8), always | 102 px at the bottom (dock 78 + margin 24) when shown; command bar 68 px at the top | 80 px at the top, always | none |
| Overlaps content | no | **yes**, see below | no | no |
| Destinations visible | all 6 at 1440, 4 plus More at 1024 and 768 | 5 in the dock, Check quote through Where to? | none, behind a Menu button | n/a |
| Reuses mobile | peaks and band | **nav B widget** | nothing | typed cards |
| Empty on non-letting screens | no | no | **yes** | n/a |
| Flutter cost | low | medium | high | medium |

**What the drawings and measurements show for B** (measured in the page with Playwright, `measure-dock.mjs` in the scratch folder):

- The dock is 560 wide at 1440 and sits from x = 440 to x = 1000. The list pane ends at x = 430, so the dock lies almost entirely over the **detail pane**, covering 56 % of its width. At 768 it is 734 wide, the full width.
- It takes 102 px of height: 11 % of a 900 px window, 16 % of a 620 px window.
- In the scrolled frame (`n-dock-risk-1440-light`, detail scrolled 330 px, no safe padding) the dock covers the evidence drop zone and the last timeline rows. In the frame with the 128 px safe padding (`n-dock-safe-1440-light`) the same scroll offset still has the drop zone under the dock: **the padding only protects the position where scrolling ends**, not content that passes under it mid-scroll.
- Short screens (`n-dock-short-hidden-1440-light`, 620 px): scroll down hides the dock, leaving a 6 px handle; the first scroll up, a focus on the nav, or the pointer at the bottom edge brings it back (`n-dock-short-shown-1440-light`). Rule for the app: panes keep 128 px bottom padding at all times; the dock never covers a primary button at rest; it is never removed from the accessibility tree; it ignores scroll while a text field has focus.
- The command bar (`n-dock-cmd-1440-light` and `-dark`): "Where to?" opens with `/` or Cmd+K and jumps to a letting, flat, person or screen. It only navigates. Nothing in it pays, locks or releases.

**Recommendation.** I agree with B plus D with A as the fallback, on two conditions: auto-hide is in the first build (it is what makes the overlap acceptable), and D ships first (it works with any navigation and is the cheapest). If auto-hide is cut for time, ship A with D instead. I would not pick C: it is empty on Today, Inbox, Bank and Settings, and it hides the destinations. One-paragraph notes on keyboard order and screen readers, Flutter cost, and 1024 and 768 behaviour for each option are on the page itself (section "Navigation options").

## Dark theme

Dark frames: shell (rail pair), My lettings, tenant pay, Explore, resolver console, Settings with Appearance, plus every navigation frame and the Today board in dark. The dark token table, the Flutter plan and the risks are in `dark-mode-notes.md`.

## Contrast (script-checked, `contrast.mjs`, same token file the page uses)

4.5:1 for body text, 3:1 for large text and UI. Rows marked "decor" are borders and ornament, printed but not gated at 3:1 (they never carry meaning alone).

### Light

| Pair | Text / UI | Background | Ratio | Need | Result |
|---|---|---|---|---|---|
| Body text on plaster | #24160e | #f4ece0 | 14.98 | 4.5 | pass |
| Frame tags on gallery page | #24160e | #cdbfa9 | 9.72 | 4.5 | pass |
| Caption on tubali-soft (next action) | #5b2a14 | #f8e8e0 | 9.86 | 4.5 | pass |
| Caption on stop-soft | #7a1a12 | #fdecec | 9.27 | 4.5 | pass |
| Caption on ok-soft | #0f4a2b | #e4f3ea | 9.00 | 4.5 | pass |
| Disabled button text | #6f5e50 | #ece3d5 | 4.87 | 4.5 | pass |
| Body on highlighted over-cap text | #24160e | #f6d4d0 | 12.75 | 4.5 | pass |
| Body on highlighted quoted text | #24160e | #fbf3d9 | 15.82 | 4.5 | pass |
| Rail A: active item, white on tubali | #ffffff | #8d3314 | 8.03 | 4.5 | pass |
| Rail B: nav text on band | #fbf8f2 | #8d3314 | 7.57 | 4.5 | pass |
| Rail B: active item ink on plaster | #8d3314 | #f4ece0 | 6.85 | 4.5 | pass |
| Roofline: bar text on band | #fbf8f2 | #8d3314 | 7.57 | 4.5 | pass |
| Roofline: bar soft text on band | #f4d8cb | #8d3314 | 5.94 | 4.5 | pass |
| Dock label on glass-solid fallback | #4a382b | #fbf8f2 | 10.47 | 4.5 | pass |
| Ribbon: future stage text, muted on paper | #655346 | #fbf8f2 | 6.88 | 4.5 | pass |
| Ribbon: current stage, white on tubali | #ffffff | #8d3314 | 8.03 | 4.5 | pass |
| Ribbon: done stage, white on ok | #ffffff | #15623a | 7.39 | 4.5 | pass |
| Body text on paper (cards) | #24160e | #fbf8f2 | 16.56 | 4.5 | pass |
| Body text on input (white) | #24160e | #ffffff | 17.56 | 4.5 | pass |
| Soft text on plaster-deep | #382419 | #e8dcc8 | 10.81 | 4.5 | pass |
| Muted on plaster | #655346 | #f4ece0 | 6.22 | 4.5 | pass |
| Muted on paper | #655346 | #fbf8f2 | 6.88 | 4.5 | pass |
| Muted on input (white) | #655346 | #ffffff | 7.29 | 4.5 | pass |
| Muted on plaster-deep (skeleton, tracks) | #655346 | #e8dcc8 | 5.38 | 4.5 | pass |
| Muted on tubali-soft | #655346 | #f8e8e0 | 6.12 | 4.5 | pass |
| Muted on ok-soft | #655346 | #e4f3ea | 6.36 | 4.5 | pass |
| Body on tubali-soft (selected row) | #24160e | #f8e8e0 | 14.72 | 4.5 | pass |
| Placeholder on input | #6f5f52 | #ffffff | 6.11 | 4.5 | pass |
| White on tubali (primary button, rail) | #ffffff | #8d3314 | 8.03 | 4.5 | pass |
| White on tubali-deep (hover) | #ffffff | #6e260d | 10.79 | 4.5 | pass |
| Header text on band | #fbf8f2 | #8d3314 | 7.57 | 4.5 | pass |
| Header sub text on band | #f4d8cb | #8d3314 | 5.94 | 4.5 | pass |
| Tubali ink on plaster (link, active tab) | #8d3314 | #f4ece0 | 6.85 | 4.5 | pass |
| Tubali ink on paper | #8d3314 | #fbf8f2 | 7.57 | 4.5 | pass |
| Tubali ink on tubali-soft | #8d3314 | #f8e8e0 | 6.73 | 4.5 | pass |
| Chip ok | #15623a | #e4f3ea | 6.45 | 4.5 | pass |
| Chip brass | #4a3206 | #fbf3d9 | 10.81 | 4.5 | pass |
| Chip stop | #b42318 | #fdecec | 5.76 | 4.5 | pass |
| Chip indigo | #1e3a52 | #e8eff5 | 10.15 | 4.5 | pass |
| Chip tubali | #8d3314 | #f8e8e0 | 6.73 | 4.5 | pass |
| Ok ink on paper (rule text, tick) | #15623a | #fbf8f2 | 6.98 | 4.5 | pass |
| Stop ink on paper | #b42318 | #fbf8f2 | 6.20 | 4.5 | pass |
| Stop ink on plaster | #b42318 | #f4ece0 | 5.61 | 4.5 | pass |
| Ok ink on plaster | #15623a | #f4ece0 | 6.31 | 4.5 | pass |
| White on ok (done button, tick) | #ffffff | #15623a | 7.39 | 4.5 | pass |
| White on stop (danger fill) | #ffffff | #b42318 | 6.57 | 4.5 | pass |
| Selected pill: on-kohl on kohl | #ffffff | #24160e | 17.56 | 4.5 | pass |
| Nav label ink on paper | #4a382b | #fbf8f2 | 10.47 | 4.5 | pass |
| Code RELEASE number (ok ink on ok-soft) | #15623a | #e4f3ea | 6.45 | 4.5 | pass |
| Code REJECT number (stop ink on stop-soft) | #b42318 | #fdecec | 5.76 | 4.5 | pass |
| Money numeral on paper (large, kohl) | #24160e | #fbf8f2 | 16.56 | 3 | pass |
| UI: focus ring (indigo) on plaster | #1e3a52 | #f4ece0 | 10.06 | 3 | pass |
| UI: focus ring (indigo) on paper | #1e3a52 | #fbf8f2 | 11.12 | 3 | pass |
| UI: switch on (ok) against paper | #15623a | #fbf8f2 | 6.98 | 3 | pass |
| UI: tick ring / chip edge, ok-line on paper | #8cc7a6 | #fbf8f2 | 1.83 | decor | pass |
| UI: split bar, ok segment on track | #15623a | #e8dcc8 | 5.46 | 3 | pass |
| UI: split bar, tubali segment on track | #8d3314 | #e8dcc8 | 5.93 | 3 | pass |
| UI: split bar, brass segment on track | #9a6a06 | #e8dcc8 | 3.49 | 3 | pass |
| UI: split bar, indigo segment on track | #1e3a52 | #e8dcc8 | 8.70 | 3 | pass |
| UI: zanko peak / lattice band (band) on plaster | #8d3314 | #f4ece0 | 6.85 | 1.5 decor | pass |
| UI: unread dot (tubali-ink) on paper | #8d3314 | #fbf8f2 | 7.57 | 3 | pass |
| UI: brass dot on paper | #b47b09 | #fbf8f2 | 3.43 | 3 | pass |
| Glass over white photo: kohl text | #24160e | #fcf9f4 | 16.72 | 4.5 | pass |
| Glass over white photo: muted text | #655346 | #fcf9f4 | 6.95 | 4.5 | pass |
| Glass over white photo: tubali ink (dock link) | #8d3314 | #fcf9f4 | 7.64 | 4.5 | pass |
| Glass over black photo: kohl text | #24160e | #d8d5d0 | 12.00 | 4.5 | pass |
| Glass over black photo: muted text | #655346 | #d8d5d0 | 4.98 | 4.5 | pass |
| Glass over black photo: tubali ink (dock link) | #8d3314 | #d8d5d0 | 5.48 | 4.5 | pass |
| Glass over band: kohl text | #24160e | #ecdcd3 | 13.16 | 4.5 | pass |
| Glass over band: muted text | #655346 | #ecdcd3 | 5.47 | 4.5 | pass |
| Glass over band: tubali ink (dock link) | #8d3314 | #ecdcd3 | 6.02 | 4.5 | pass |
| Glass solid fallback: kohl on glass-solid | #24160e | #fbf8f2 | 16.56 | 4.5 | pass |

### Dark

| Pair | Text / UI | Background | Ratio | Need | Result |
|---|---|---|---|---|---|
| Body text on plaster | #f4ead9 | #1c1511 | 15.13 | 4.5 | pass |
| Frame tags on gallery page | #f4ead9 | #0e0a07 | 16.54 | 4.5 | pass |
| Caption on tubali-soft (next action) | #f6cdbd | #3b2119 | 10.15 | 4.5 | pass |
| Caption on stop-soft | #ffc9c2 | #3d1a17 | 10.59 | 4.5 | pass |
| Caption on ok-soft | #bdeed3 | #15301f | 11.08 | 4.5 | pass |
| Disabled button text | #b0a08c | #2e251f | 5.89 | 4.5 | pass |
| Body on highlighted over-cap text | #f4ead9 | #5a2420 | 10.32 | 4.5 | pass |
| Body on highlighted quoted text | #f4ead9 | #3b3013 | 10.89 | 4.5 | pass |
| Rail A: active item, white on tubali | #ffffff | #9c3a1b | 6.92 | 4.5 | pass |
| Rail B: nav text on band | #fbf8f2 | #7a2c13 | 9.02 | 4.5 | pass |
| Rail B: active item ink on plaster | #f2a583 | #1c1511 | 9.00 | 4.5 | pass |
| Roofline: bar text on band | #fbf8f2 | #7a2c13 | 9.02 | 4.5 | pass |
| Roofline: bar soft text on band | #f0cdbd | #7a2c13 | 6.45 | 4.5 | pass |
| Dock label on glass-solid fallback | #d8c9b6 | #271e18 | 10.08 | 4.5 | pass |
| Ribbon: future stage text, muted on paper | #bfae9a | #271e18 | 7.58 | 4.5 | pass |
| Ribbon: current stage, white on tubali | #ffffff | #9c3a1b | 6.92 | 4.5 | pass |
| Ribbon: done stage, white on ok | #ffffff | #237a50 | 5.29 | 4.5 | pass |
| Body text on paper (cards) | #f4ead9 | #271e18 | 13.71 | 4.5 | pass |
| Body text on input (white) | #f4ead9 | #31251d | 12.47 | 4.5 | pass |
| Soft text on plaster-deep | #e2d4c0 | #120d0a | 13.25 | 4.5 | pass |
| Muted on plaster | #bfae9a | #1c1511 | 8.36 | 4.5 | pass |
| Muted on paper | #bfae9a | #271e18 | 7.58 | 4.5 | pass |
| Muted on input (white) | #bfae9a | #31251d | 6.89 | 4.5 | pass |
| Muted on plaster-deep (skeleton, tracks) | #bfae9a | #120d0a | 8.95 | 4.5 | pass |
| Muted on tubali-soft | #bfae9a | #3b2119 | 6.87 | 4.5 | pass |
| Muted on ok-soft | #bfae9a | #15301f | 6.60 | 4.5 | pass |
| Body on tubali-soft (selected row) | #f4ead9 | #3b2119 | 12.43 | 4.5 | pass |
| Placeholder on input | #b3a28e | #31251d | 6.00 | 4.5 | pass |
| White on tubali (primary button, rail) | #ffffff | #9c3a1b | 6.92 | 4.5 | pass |
| White on tubali-deep (hover) | #ffffff | #b04622 | 5.61 | 4.5 | pass |
| Header text on band | #fbf8f2 | #7a2c13 | 9.02 | 4.5 | pass |
| Header sub text on band | #f0cdbd | #7a2c13 | 6.45 | 4.5 | pass |
| Tubali ink on plaster (link, active tab) | #f2a583 | #1c1511 | 9.00 | 4.5 | pass |
| Tubali ink on paper | #f2a583 | #271e18 | 8.16 | 4.5 | pass |
| Tubali ink on tubali-soft | #f2a583 | #3b2119 | 7.40 | 4.5 | pass |
| Chip ok | #82d6a6 | #15301f | 8.22 | 4.5 | pass |
| Chip brass | #f1dc8f | #3b3013 | 9.50 | 4.5 | pass |
| Chip stop | #ff9f94 | #3d1a17 | 7.83 | 4.5 | pass |
| Chip indigo | #a5c5e0 | #1b2b39 | 8.04 | 4.5 | pass |
| Chip tubali | #f2a583 | #3b2119 | 7.40 | 4.5 | pass |
| Ok ink on paper (rule text, tick) | #82d6a6 | #271e18 | 9.43 | 4.5 | pass |
| Stop ink on paper | #ff9f94 | #271e18 | 8.28 | 4.5 | pass |
| Stop ink on plaster | #ff9f94 | #1c1511 | 9.13 | 4.5 | pass |
| Ok ink on plaster | #82d6a6 | #1c1511 | 10.40 | 4.5 | pass |
| White on ok (done button, tick) | #ffffff | #237a50 | 5.29 | 4.5 | pass |
| White on stop (danger fill) | #ffffff | #c43d2e | 5.18 | 4.5 | pass |
| Selected pill: on-kohl on kohl | #1c1511 | #f4ead9 | 15.13 | 4.5 | pass |
| Nav label ink on paper | #d8c9b6 | #271e18 | 10.08 | 4.5 | pass |
| Code RELEASE number (ok ink on ok-soft) | #82d6a6 | #15301f | 8.22 | 4.5 | pass |
| Code REJECT number (stop ink on stop-soft) | #ff9f94 | #3d1a17 | 7.83 | 4.5 | pass |
| Money numeral on paper (large, kohl) | #f4ead9 | #271e18 | 13.71 | 3 | pass |
| UI: focus ring (indigo) on plaster | #a5c5e0 | #1c1511 | 10.01 | 3 | pass |
| UI: focus ring (indigo) on paper | #a5c5e0 | #271e18 | 9.07 | 3 | pass |
| UI: switch on (ok) against paper | #237a50 | #271e18 | 3.09 | 3 | pass |
| UI: tick ring / chip edge, ok-line on paper | #2f6e4c | #271e18 | 2.69 | decor | pass |
| UI: split bar, ok segment on track | #3fae7a | #120d0a | 6.94 | 3 | pass |
| UI: split bar, tubali segment on track | #e0734a | #120d0a | 6.18 | 3 | pass |
| UI: split bar, brass segment on track | #e5c158 | #120d0a | 11.13 | 3 | pass |
| UI: split bar, indigo segment on track | #6f9fc8 | #120d0a | 6.87 | 3 | pass |
| UI: zanko peak / lattice band (band) on plaster | #7a2c13 | #1c1511 | 1.89 | 1.5 decor | pass |
| UI: unread dot (tubali-ink) on paper | #f2a583 | #271e18 | 8.16 | 3 | pass |
| UI: brass dot on paper | #d9a22a | #271e18 | 7.12 | 3 | pass |
| Glass over white photo: kohl text | #f4ead9 | #413934 | 9.47 | 4.5 | pass |
| Glass over white photo: muted text | #bfae9a | #413934 | 5.24 | 4.5 | pass |
| Glass over white photo: tubali ink (dock link) | #f2a583 | #413934 | 5.64 | 4.5 | pass |
| Glass over black photo: kohl text | #f4ead9 | #221a15 | 14.36 | 4.5 | pass |
| Glass over black photo: muted text | #bfae9a | #221a15 | 7.94 | 4.5 | pass |
| Glass over black photo: tubali ink (dock link) | #f2a583 | #221a15 | 8.55 | 4.5 | pass |
| Glass over band: kohl text | #f4ead9 | #312017 | 13.05 | 4.5 | pass |
| Glass over band: muted text | #bfae9a | #312017 | 7.21 | 4.5 | pass |
| Glass over band: tubali ink (dock link) | #f2a583 | #312017 | 7.77 | 4.5 | pass |
| Glass solid fallback: kohl on glass-solid | #f4ead9 | #271e18 | 13.71 | 4.5 | pass |

Changes made to pass (revision 1 had 41 rows, 0 failures; the extended table first showed two light failures): placeholder text `#a8998a` became `#6f5f52` (2.77 to 6.11 on white), and the brass segment of the split bar became `#9a6a06` on light (it was 1.28 against the track, now 3.49). Dark brand colours that could not pass as one value were split: `--tubali` (fill, white text) and `--tubali-ink` (text and icons on dark surfaces), and the same for ok, stop and the band.

## Overflow audit

`shoot-web.mjs` checks every window for any element wider than the window and for boxes whose content overflows sideways. Result for all 87 frames: **0 findings** except the visually hidden "Loading your lettings" label (it is positioned off screen on purpose) and the rail's own peak edge, which sticks out 8 px by design and is excluded. The audit found and fixed these in this revision: grid children that could not shrink (`min-width: auto`), the bank picker's 4-column grid, the Explore budget fields at 1024, two button rows at 320 px, and the code numerals at 1440. Console errors: 0. Not audited by script: text clipped vertically inside fixed 900 px navigation frames (it is clipped on purpose there, that is the scrolled view).

## Screens (frames)

Light frames from revision 1 (all kept, re-shot, same ids): w01 lettings at 1440, 1024, 768; w02 dispute thread; w04 tenant pay at 1440, 1024, 768; w05 keys and codes; w06 receipt; w07 refund; w08 Explore at 1440, 1024, 768; w09 Flat detail; w10 Post a flat; w11, w12 New letting (agent, caretaker); w13 Check quote; w14 Landlord; w15 Bank picker; w16 Agent workspace; w17 Caretaker; w18 Resolver; w19 Inbox; w20 Settings (now with Appearance); w21 to w26 empty, loading, error, offline, long text, glass and reduced transparency.

New: w00 rail options (light, dark); w01b More filters open; w01c `?` popover; five `-dark` copies; w20b Settings Appearance (light, dark); `n-*` navigation frames (A, B, C and the cream rail, shell at 3 widths and My lettings at 1440, each light and dark; B command bar, overlap risk, safe padding, short screen hidden and shown; C menu open); `d-today-*` (B at 1440 light, dark, 1024, 768; A and C at 1440).

## (revision 1) What each screen needs from the API that does not exist today

Checked against `completeness.md` and `compare-round-6.md`, not re-read against routes.

| Screen | Needs |
|---|---|
| My lettings | One list endpoint with server-side filter by status, role and estate, search by address, tenant, code, counts per status chip, and a "needs me" flag. Estate is not a field today. |
| Letting detail | Timeline events list with actor and WAT time, part-payment list (amount, time, source bank last 4), window with `can_extend` and `extended_once`, evidence list with types, dispute messages (thread with attachments). Extend window action. |
| Explore | State, city, bedroom and budget params with counts, listing total with all-in, lister kind (verified landlord, agent, unverified), state list with counts for the combobox. |
| Post a flat | Live check endpoint that returns rule lines for unsaved values, photo upload (none today), draft save. |
| New letting | Landlord lookup by phone (found, verified), caretaker role that hides fee fields server-side and rejects a fee. |
| Check quote | Parsed lines with per-line rule, cap and result; quoted total, legal total, savings. Exists in part (quote check). |
| Landlord | Pending locks list, payout bank change with 24 h pause, agent and caretaker links with revoke and fee cap. |
| Payout bank | Full bank and fintech list (46 or more) with search; today the app shows a few pills. |
| Tenant pay | Virtual account per letting, expiry, "check now" poll, new account number action. |
| Receipt | PDF bytes saved by the client (today discarded, see completeness gap 1). |
| Resolver | Queue, neutral three-line summary, allocation validation with remaining amount, settle, audit trail. Exists in part. |
| Inbox | Mark single read, filter by kind, deep link to letting. |
| Settings | Persist renewal reminder (today local only), language, sound. |
| Shell | Unread count, needs-me count, role list for the switcher. |

## (revision 1) Flutter cost notes

- **Blur.** One BackdropFilter for the top bar over a scrolling list is fine on desktop web. Avoid stacking more than one per frame. Ship the solid fallback switch first, glass second. On the CanvasKit renderer blur costs more than on mid-range Android, so default it off on mobile web.
- **Large lists.** Use `ListView.builder` with fixed `itemExtent` or `prototypeItem` for the lettings and inbox lists. Page 50 at a time from the API.
- **Keyboard.** Needs `Shortcuts` and `Actions` for arrows, Enter, `/` and N; `FocusTraversalGroup` per pane (rail, list, detail); visible focus rings (the mock uses a 3 px indigo ring). This is real work, about a week with tests.
- **Text selection.** Wrap read-only content in `SelectionArea`. Codes and account numbers need a copy button, not selection only. Flutter web selection of long text is rougher than HTML.
- **Back button and deep links.** Needs `go_router` path routes, not state. A tenant must be able to reload on a letting and stay there.
- **Routes.** `/lettings`, `/lettings/:id`, `/lettings/:id/pay`, `/lettings/:id/keys`, `/lettings/:id/receipt`, `/lettings/new`, `/explore`, `/explore/:id`, `/explore/post/:step`, `/quote`, `/landlord`, `/agent`, `/resolver`, `/resolver/:id`, `/inbox`, `/inbox/:id`, `/bank`, `/settings/:section`. The role switcher changes what the rail and `/landlord`, `/agent` and `/resolver` show, never the URL scheme.
- **Responsive.** One `LayoutBuilder` at the shell and three width classes. Reuse the phone widgets inside the detail pane where the content is the same.
- **Mobile web.** Everything under 720 px keeps the phone layout.

## (revision 1) Accessibility

Focus ring 3 px indigo with 2 px offset. Tab order: skip link, rail (top to bottom), top bar (search, action, bell), list filters, list (arrow keys inside, one tab stop), detail (top to bottom, actions before cards that follow), modal traps focus and returns it. Targets: 44 px or more on the rail and top bar at all widths; small buttons are 36 px at 1440 (pointer) and 44 px at 1024 and 768 (touch). Colour is never the only signal (chips carry words). No animation except a 0.97 press scale when motion is allowed.

Contrast, computed by `web-mocks/contrast.mjs` for every text and background pair in the file:

| Pair | Text | Background | Ratio | Need | Result |
|---|---|---|---|---|---|
| Body text on plaster | #24160e | #f4ece0 | 14.98 | 4.5 | pass |
| Body text on paper (cards) | #24160e | #fbf8f2 | 16.56 | 4.5 | pass |
| Muted text on plaster | #655346 | #f4ece0 | 6.22 | 4.5 | pass |
| Muted text on paper | #655346 | #fbf8f2 | 6.88 | 4.5 | pass |
| Muted text on white (inputs) | #655346 | #ffffff | 7.29 | 4.5 | pass |
| Muted on plaster-deep (skeleton, seg) | #655346 | #e8dcc8 | 5.38 | 4.5 | pass |
| White on tubali (rail, primary button) | #ffffff | #8d3314 | 8.03 | 4.5 | pass |
| Rail sub text on tubali | #f8e2d6 | #8d3314 | 6.44 | 4.5 | pass |
| Rail text on tubali | #fbf8f2 | #8d3314 | 7.57 | 4.5 | pass |
| Active rail item: tubali-deep on plaster | #6e260d | #f4ece0 | 9.21 | 4.5 | pass |
| White on tubali-deep (button hover) | #ffffff | #6e260d | 10.79 | 4.5 | pass |
| Chip ok | #15623a | #e4f3ea | 6.45 | 4.5 | pass |
| Chip brass | #4a3206 | #fbf3d9 | 10.81 | 4.5 | pass |
| Chip stop | #b42318 | #fdecec | 5.76 | 4.5 | pass |
| Chip indigo | #1e3a52 | #e8eff5 | 10.15 | 4.5 | pass |
| Chip tubali | #6e260d | #f8e8e0 | 9.05 | 4.5 | pass |
| Chip mut | #382419 | #e8dcc8 | 10.81 | 4.5 | pass |
| Sandbox pill | #4a3206 | #fbf3d9 | 10.81 | 4.5 | pass |
| Kohl on tubali-soft (selected row) | #24160e | #f8e8e0 | 14.72 | 4.5 | pass |
| Muted on tubali-soft | #655346 | #f8e8e0 | 6.12 | 4.5 | pass |
| Next-action caption | #5b2a14 | #f8e8e0 | 9.86 | 4.5 | pass |
| Stop caption on stop-soft | #7a1a12 | #fdecec | 9.27 | 4.5 | pass |
| Ok caption on ok-soft | #0f4a2b | #e4f3ea | 9.00 | 4.5 | pass |
| Muted on ok-soft | #655346 | #e4f3ea | 6.36 | 4.5 | pass |
| Tubali label on tubali-soft | #6e260d | #f8e8e0 | 9.05 | 4.5 | pass |
| Stop label on stop-soft | #b42318 | #fdecec | 5.76 | 4.5 | pass |
| Ok label on ok-soft | #15623a | #e4f3ea | 6.45 | 4.5 | pass |
| White on ok (button) | #ffffff | #15623a | 7.39 | 4.5 | pass |
| Stop text on stop-soft (button) | #b42318 | #fdecec | 5.76 | 4.5 | pass |
| Disabled button text | #6f5e50 | #ece3d5 | 4.87 | 4.5 | pass |
| Seg on: plaster on kohl | #f4ece0 | #24160e | 14.98 | 4.5 | pass |
| Offline bar white on kohl | #ffffff | #24160e | 17.56 | 4.5 | pass |
| Bank card sub text | #e5d2c0 | #3c2518 | 9.74 | 4.5 | pass |
| Bank card number | #fbf8f2 | #3c2518 | 13.48 | 4.5 | pass |
| Mono code on ok-soft | #15623a | #e4f3ea | 6.45 | 4.5 | pass |
| Mono code on stop-soft | #b42318 | #fdecec | 5.76 | 4.5 | pass |
| Glass bar text (84% paper over tubali backdrop, worst) | #24160e | #e9d8ce | 12.69 | 4.5 | pass |
| Glass muted over tubali backdrop, worst | #655346 | #e9d8ce | 5.27 | 4.5 | pass |
| Glass modal muted over kohl scrim, worst | #655346 | #e6e1db | 5.61 | 4.5 | pass |
| Focus ring indigo on plaster (non-text, needs 3:1) | #1e3a52 | #f4ece0 | 10.06 | 3 | pass |
| Tubali peak on plaster (non-text 3:1) | #8d3314 | #f4ece0 | 6.85 | 3 | pass |

failures: 0



## Recommendation

See "Rail options" and "Navigation options" above. Everything else in revision 1 stands: two-pane My lettings, rail destinations, glass only where something floats, codes only on the tenant letting, no bulk money action.

