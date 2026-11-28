# MaiGida Web (desktop) mock: notes

Mock: `docs/ui/mocks/mai-gida-web.html` (one file, 31 frames, fonts from `mai-gida/public/fonts`, no remote assets). Pictures: `docs/ui/flutter-web/rebuild/web-mocks/*.png` (untracked, regenerate with `node shoot.mjs` there). Nobody has run any of this on a device. The mock uses sample figures and the sample Kaduna and Lagos rule packs, not legal advice. Money is sandbox and simulated.

## Deviations from the brief

- The 768 pictures show a two-pane list and detail (list 268 px, detail one column) instead of collapsing to one pane, so the shell is shown at its tightest.
- Landlord, agent, caretaker and resolver are shown as roles of one member ("Acting as" switcher), not as separate apps. The resolver console is gated by a resolver grant, as today.
- The sample member shows a rail count of 3 on Lettings (items that need them) and an unread dot on Inbox. These counts need API fields (below).
- Skeleton is static, no shimmer, because motion that is not needed was ruled out.
- JavaScript in the file only builds the repeated markup. It fetches nothing.

## Decisions

**Navigation: left rail, not a top bar.** Six destinations plus a role switcher and the member card fit a rail without a "more" menu, and a two-pane workspace needs the vertical space a top bar would not take. Widths: 236 px with labels at 1440, 92 px icon plus short label at 1024, 68 px icon only at 768 (each target is 44 px or more). Order: Lettings, Inbox, Bank, Settings, then Explore and Check quote under a divider. The role switcher shows only when the member has more than one role.

**Zanko peaks.** The rail's right edge is a column of peaks (same shape as the mobile header horns). The active item pushes one larger peak, filled in the page colour, into the content. The lattice band sits across the top of the window. This is the nav B idea turned on its side.

**Glass only where something floats over content:** the sticky top bar, modals, and the Explore state dropdown. Frame 26 shows glass next to the solid fallback. The fallback is `prefers-reduced-transparency`, a Settings switch and `@supports`.

**Grid and breakpoints.** 1440: rail 236, list 430, detail fluid, Explore 280 px sidebar and 3 columns. 1024: rail 92, list 330, Explore 230 sidebar and 2 columns, detail cards stack. 768: rail 68, list 268, Explore filters become a bar above a 2-column grid. Breakpoints to build: 1280 and up, 960 to 1279, 720 to 959. Below 720 the existing phone layout stays.

**My lettings is a two-pane workspace.** Filters are status chips, role and estate. Keys: arrows move, Enter opens, `/` searches, N starts a new letting. No bulk money action exists. Every money step is one letting at a time, with its own confirmation.

**Codes.** The Release and Reject codes show only on the tenant's own letting (frame 05) and hide after 30 s. The agent keypad shows empty wells. Nothing else shows a code, a token or an invite link.

## Screens (frames)

01 My lettings (1440, 1024, 768) · 02 disputed letting thread · 04 tenant pay by transfer (1440, 1024, 768) · 05 test keys and codes · 06 receipt · 07 refund · 08 Explore (1440, 1024, 768) · 09 flat detail · 10 Post a flat step 2 · 11 new letting, agent · 12 new letting, caretaker (no fee) · 13 Check quote · 14 landlord workspace · 15 payout bank picker and More modal · 16 agent workspace · 17 caretaker view · 18 resolver console · 19 Inbox · 20 Settings · 21 to 26 states (empty, loading, error, offline, long text, reduced transparency).

## What each screen needs from the API that does not exist today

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

## Flutter cost notes

- **Blur.** One BackdropFilter for the top bar over a scrolling list is fine on desktop web. Avoid stacking more than one per frame. Ship the solid fallback switch first, glass second. On the CanvasKit renderer blur costs more than on mid-range Android, so default it off on mobile web.
- **Large lists.** Use `ListView.builder` with fixed `itemExtent` or `prototypeItem` for the lettings and inbox lists. Page 50 at a time from the API.
- **Keyboard.** Needs `Shortcuts` and `Actions` for arrows, Enter, `/` and N; `FocusTraversalGroup` per pane (rail, list, detail); visible focus rings (the mock uses a 3 px indigo ring). This is real work, about a week with tests.
- **Text selection.** Wrap read-only content in `SelectionArea`. Codes and account numbers need a copy button, not selection only. Flutter web selection of long text is rougher than HTML.
- **Back button and deep links.** Needs `go_router` path routes, not state. A tenant must be able to reload on a letting and stay there.
- **Routes.** `/lettings`, `/lettings/:id`, `/lettings/:id/pay`, `/lettings/:id/keys`, `/lettings/:id/receipt`, `/lettings/new`, `/explore`, `/explore/:id`, `/explore/post/:step`, `/quote`, `/landlord`, `/agent`, `/resolver`, `/resolver/:id`, `/inbox`, `/inbox/:id`, `/bank`, `/settings/:section`. The role switcher changes what the rail and `/landlord`, `/agent` and `/resolver` show, never the URL scheme.
- **Responsive.** One `LayoutBuilder` at the shell and three width classes. Reuse the phone widgets inside the detail pane where the content is the same.
- **Mobile web.** Everything under 720 px keeps the phone layout.

## Accessibility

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

Build the desktop layout. The existing centred 390 px column was already rejected, and this mock reuses the approved phone tokens, so the cost is layout and keyboard work, not a new look. Order: shell and rail with the three width classes, then My lettings and letting detail, then Explore, then the role workspaces. Defer to a second round: Post a flat's live strip (needs the live-check endpoint), photo upload, resolver allocation polish. Ship the API list and filter endpoint first, since three screens wait on it.

Not checked: the mock against real API field names, behaviour in a real browser beyond Chromium screenshots, and whether the sample Kaduna and Lagos caps match the server rule packs.
