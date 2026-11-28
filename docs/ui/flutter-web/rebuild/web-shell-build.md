# MaiGida web phase 1: responsive shell, dock, Where to?, Today, My lettings workspace

Code: `mai-gida/mobile`, local commits `11957dd`, `9b342e4`, `a5c7c4f`, `c6f28e7` (not pushed). Server, `mai-gida/public/app` and the :8210 server were not touched. Written 2026-11-28 by a worker; every claim below is worker-reported, not checked by Kiro.

## Deviations and unverified (read first)

1. **Browser checks were done after the disk cleared** (9.8 GB free, floor 6 GB). Built twice from clean worktrees (`.tmp/ws/base` of `3dfd97c` with `--base-href /before/`, `.tmp/ws/new` of the final commit `c6f28e7` with `/app/`), served on :8214 with `CACHE_STORE=file` and the database `wk_ws_shell2` (a `pg_dump` copy of `wk_dev_mai_gida`, plus `migrate` for the `source_bank_last4` column; the empty `wk_ws_shell` also exists). Signed in as Agent Bala (08030000003: 3 tenant, 5 landlord, 42 agent lettings, 50 in all). `public/app` and :8210 were not touched. Captures, scripts: `docs/ui/flutter-web/rebuild/web-shell/capture.mjs` and `pairs.mjs`; pictures are in `.tmp/ws/out` and `.tmp/ws/pairs` (not committed).
2. **390 phone captures are byte-identical** (`cmp` on the final build): sign-in (`before-390-signin.png` vs `after-390-signin.png`) and My lettings (`holds`, signed in, "42 Active", viewed). Same member and data for both. My first two runs compared two sign-in error pages (the password lost its first character when typed); the script now clicks the field first and throws if "not right" shows.
3. **Existing tests changed.** The test window is 800 dp wide, which is now the tablet layout, so four app-level tests (`test/widget_test.dart` x3, `test/features/auth/session_persistence_test.dart` x1) now set a 390 phone window through `test/support/phone_view.dart`. Assertions were not edited.
4. **Test fonts.** Widget tests draw text in Ahem (one em per letter), about twice as wide as Hanken Grotesk, so the new tests scale text by 0.55. Real-font overflow in the top bar was not seen. Around 960 to 1100 dp, with the wordmark, the Sandbox pill, the role switcher and the search bar, the search bar gets the leftover width and could be tight. Not measured.
5. **Roofline fallback not used.** The floating dock behaves in the browser: a mouse-wheel scroll of 1800 px at 1440 hid it and left the handle (`w1440-light-dock-hidden.png`, seen). Scroll up, the bottom edge and focus were tested in widget tests only, not driven in the browser. The new pages keep 128 px of bottom padding; the existing single-pane screens do not (row 12 below).
6. **Dock shape.** The dock is the phone's `TubaliBottomNav` painted at 560 dp wide inside a rounded-bottom clip: same peaks, stitch line, glyphs, unread dot, glass with the solid fallback. The mock's pill has all four corners rounded and a drop shadow; mine has square top corners (the peaks) and no shadow.
7. **Roles.** The brief says the role switcher shows only when the member has several roles. `MemberProfile` has no role list, so the switcher is built from the distinct `my_role` values in the member's own lettings board (two or more). It then sets the `role` filter of My lettings. A member with one role, or no lettings, sees no switcher.
8. **Today on phones: not added.** The brief allowed it only if trivial; it was not, so phones are untouched. A phone sent to `/today`, `/lettings` or `/lettings/:ref` is redirected to `/holds`.
9. **Wide `/holds` goes to `/today`.** After sign-in the app starts at `/holds`; on a window of 600 dp or more the router sends it to Today (one more place that does: the agent draft's "done" button, which does `go('/holds')`).
10. **Letting detail "next step" button** is chosen from the server's own `next_action` label (a fixed map of the labels in `LettingNextAction.php`), because `GET /lettings` does not return the card `kind`. A new label on the server shows the text without a button. The Today cards use `kind` directly.
11. **Row title** in the list is "Flat B, Barnawa GRA" (unit and estate). The list payload has no listing title and the phone fetches one listing per row; the workspace does not (no N+1). The detail pane fetches the listing for the title.
12. **Explore filters in Where to?** are not built (Explore has no query parameters yet); phase 2.
13. **Extend window** reuses the existing `WindowCard` (48 h, tenant only, once) and not a 24 h button as drawn in the mock; the server extends by 48 h.
14. `AppFrame` now takes `fullBleed`: shell pages fill a wide window, every other screen keeps the centred 390 column. Its notifier updates after a frame, so a deep link to a non-shell screen on a wide window draws its first frame full width.
15. Web zoom (`text scale respects browser zoom`), right-click and document title are done the standard way (`Title` widget per route, no context-menu override, `SelectionArea` on the shell and the detail pane). Not tried in a browser.

## What I looked at (browser; the 1024 light and 768 light lists, the command bar and the hidden dock were seen on the build before the last fixes `a5c7c4f` and `c6f28e7`, the rest on the final build)

Inspected by eye: Today 1440 light (and mock `d-today-dock-1440-light`), Today 1440 dark, My lettings 1440 light (and mock `n-dock-lettings-1440-light`), detail 1440 dark beside mock `n-dock-lettings-1440-dark` (pair), My lettings 1024 light, My lettings 768 light, Today 1024 beside mock (pair), Today 768 beside mock (pair), the command bar at 1440 and the hidden dock at 1440, detail 768 dark. Not looked at: 1024 dark, 768 light detail, Today 768 dark, `pair-today-1440-light`, `pair-lettings-1440-light`.

Found in the browser and fixed (tests passed before all of them): the split bar had no height (the widget tests only checked that it existed; now a test checks 12 px); the status chip floated in the middle of the row; the `/` key did nothing until something was clicked (shortcuts now listen on the hardware keyboard, not on a focus node); Today showed 2 columns at 768 (mock: 1) and the tablet dock was 560 wide (mock: full width less 32).

## What was built

- `lib/core/layout/layout.dart`: `LayoutClass` (phone under 600, tablet 600 to 959, workspace 960+) and the mock's spacing scale `Space` (4, 8, 12, 16, 24, 32, 48), `dockSafe` 128.
- `lib/features/web/presentation/adaptive_scaffold.dart`: the shell for 600+. Top context bar, title row, page, dock overlay, command bar, shortcut popover, `Title` per route, `SelectionArea`, reading-order focus traversal. Keys: `/`, Cmd/Ctrl+K, `?`, `g` then `t`, `l`, `i`, `b`, `s`, Esc. Shortcuts other than Cmd/Ctrl+K are ignored while a text field has focus.
- `dock_visibility.dart`: hide/show rules. `context_bar.dart`: wordmark, "Where to?" trigger, Sandbox pill, role switcher, bell with unread dot, title row, `?` popover. `command_bar.dart`: letting by ref, estate, person (the server's own `q` search of the member's own lettings, never codes) and screens; arrows, Enter, Esc.
- `today_board.dart`: Today from `GET /today`: insight sentence with the closest deadline, cards (1, 2 or 3 columns), per-kind button text and target screen, empty, loading skeleton, error with retry.
- `lettings_workspace.dart` and `letting_detail_pane.dart`: at 960+ list (430 dp) and detail side by side; below 960 one pane with "All lettings". Status chips with the server's counts, role and estate in More filters, 300 ms debounced search, arrow keys and Enter, selected row from the URL. Detail: header, next step, existing `WindowCard`, split bar and legend, part payments, timeline, evidence.
- Router: `/today`, `/lettings`, `/lettings/:ref` inside the shell branch (the last two share one page key, so the list keeps scroll and selection while the URL changes); `/lettings/new` moved ahead of the shell so it is never read as a letting called "new"; redirect by width.
- `tubali_nav.dart`: optional `items` (with a count badge) and `dockWidth`.

## Mock vs build (classes assumed: A the build is wrong, B the mock is wrong or needs a decision, C data or server missing, D deliberate)

| # | Difference | Class |
|---|---|---|
| 1 | Dock has square top corners and no shadow; the mock's is a full pill with shadow (seen in pairs) | A |
| 2 | The dock's Lettings tab has no "3" count badge: the code supports a count (`TubaliNavItem.count`) but nothing sets it | A |
| 3 | Rail is gone (dock instead), as decided; the mock's cream rail frames are not built | D |
| 4 | Today card heading is the server's `label` ("Send rest by transfer"), the mock writes "Pay the rest" | C |
| 5 | Today cards have no "x of y keys ticked", "tenant added 2 photos" detail lines (no such fields in `/today`) | C |
| 6 | No "Waiting on someone else" section under the cards (`/today` returns only the viewer's own steps) | C |
| 7 | Mock's "Extend 24 h", "Send reminder", "Copy invite link" buttons are not built (server extends 48 h, no reminder endpoint) | C |
| 8 | List row is unit and estate (not the full listing title), no ID or role in the row | B |
| 9 | Part payments: the mock's progress bar and "Still to come" row are not built; the list shows each transfer | A |
| 10 | "Open deed" button in the detail header is not built (the next step button replaces it) | A |
| 11 | Single-pane existing screens (Explore, Inbox, Bank, Settings, Check quote) sit in a 560 dp column under the title row; their own phone headers still show | D (phase 2) |
| 12 | Existing phone screens are not padded for the dock (no `dockSafe`), so the dock can lie over their last button until it hides | A |
| 13 | Dark seen at 1440 (Today, workspace) and 768 detail; reads like the mock's dark frames | none seen |
| 14 | Mock list shows a selected row with a red outline and no left stripe; mine uses a 3 px left stripe and soft fill | B |
| 15 | Part payments in the mock has a green bar and Received / Still to come; mine lists transfers only (seen: "No transfer yet") | A |
| 16 | The bar's sandbox pill shortens to "Sandbox" and the role pill to "3 roles" below 960 | D |
| 17 | Top bar has no `?` button next to New letting (the shortcut list opens with the `?` key only) | A |

## What each test covers (`test/features/web/web_shell_test.dart`, 39 tests, all pass; full suite 291 pass)

- Layout classes: 599, 600, 959, 960.
- Shell by width: 390 keeps the phone bar and My holds (no dock, no top bar); 720, 1024, 1440 show dock with five tabs, search, Sandbox pill, bell and open on Today; the dock goes to its page; a phone-width window sent to `/today` lands on My holds; bell dot while unread.
- Today board per kind with the real JSON shape from `web-api-fields.md`: `resolve_dispute`, `pay_rest`, `lock_bank`, `enter_code`, `test_keys`, `mark_keys_ready` (card, button text, route opened); `accept_invite` with no letting; insight with closest deadline; empty; error with retry.
- Dock: `DockVisibility` rules including typing; a real `ListView` drag at 720 x 500 hides it (with the handle), a drag back or the mouse at the bottom edge shows it.
- Where to?: `/` and Ctrl+K open, Esc closes; an estate search opens `/lettings/MG-KD-0002` with Enter; a screen by name with arrows; a six-digit number matches nothing.
- Keyboard: `g` then `i`; `?` list and Esc; typing in the search field never fires a shortcut.
- Workspace: 1440 two panes with the URL naming the letting; tapping a row changes the URL and keeps the list; detail sections present, next step opens `/lettings/<ref>/checkout`; 720 one pane with a way back; arrow keys and Enter; chip, role and search reach the server as `status`, `role`, `q`; role switcher with two roles.
- Dark: Today card paper colour is `TubaliColors.dark.paper`; dock builds.
- Mutations checked (also split bar stretch and chip alignment, each caught): typing guard in `DockVisibility`, the wide `/holds` to `/today` redirect, the shortcut typing guard, the command bar's lettings search. Each made at least one test fail; files restored and re-run (pass).
- Not covered: URL browser Back button (history is not simulated), scroll position kept across selection, right-click, `Title`, zoom, glass fallback on the dock, Extend click.

## Commits

- `11957dd` shell, dock, command bar, Today, workspace
- `9b342e4` sibling routes for the workspace, compact buttons, dock handle, tests
- `400c8d2` first version of this report
- `a5c7c4f` split bar height, chip at the right edge, shortcuts without focus, capture script
- `c6f28e7` Today columns and tablet dock width follow the mock, pairs script (final; tests: 38 in `web_shell_test.dart`, full suite 291 pass)

## What phase 2 needs

1. Seed a letting with part payments and evidence, then look at those two cards; drive Back, reload on `/lettings/:ref` and keyboard-only use in the browser.
2. Padding for existing single-pane screens so the dock never lies over their primary button, or hide the dock on screens with a fixed bottom button.
3. Dock shadow, full pill corners, Lettings count badge from `/today` `counts`.
4. Server: a `kind` on each `/lettings` row; Today detail lines; "waiting on someone else".
5. The screens listed as not in phase 1: Explore grid with filter sidebar, Flat detail, Post a flat, New letting, Check quote, landlord/agent/resolver workspaces, Inbox two-pane, Settings.

Skipped or not checked: the browser Back button and deep link reload, keyboard navigation in the browser, real-device zoom, the Extend click, a letting with part payments and evidence (the seeded lettings had none, so those two cards were seen empty), the 1024 dark and 768 light detail views. Risk: the dock lies over the last button of existing single-pane screens until it hides.
