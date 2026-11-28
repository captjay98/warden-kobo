# MaiGida web phase 1: responsive shell, dock, Where to?, Today, My lettings workspace

Code: `mai-gida/mobile`, local commits `11957dd` and `9b342e4` (not pushed). Server, `mai-gida/public/app` and the :8210 server were not touched. Written 2026-11-28 by a worker; every claim below is worker-reported, not checked by Kiro.

## Deviations and unverified (read first)

1. **Nothing was built for the web or seen in a browser. No Playwright captures, no pair images, no 390 `cmp` check.** Free disk was 2.5 GB when I reached the build step (`df`: 2.4 to 2.5 GB, the brief's floor is 5 GB), so I stopped as instructed. Everything here is verified by widget tests only. The mock-vs-build table below is from reading my code against the mock frames `d-today-dock-1440-light.png` and `n-dock-lettings-1440-light.png` (the only two I opened), not from a render.
2. **"390 captures byte-identical" is not proven.** What is proven: the phone path through `TubaliAppShell` is the old code, only reached when width is under 600 dp. `TubaliBottomNav` was changed to take optional `items` and `dockWidth`; with neither, it draws the same four tabs from the same geometry (the generalised `_Peaks(w, active, n)` with n = 4). The existing nav tests and the full suite pass (289). A pixel `cmp` of sign-in and My lettings still has to run: baseline worktree of `3dfd97c`, new worktree of the final commit, both served on :8214.
3. **Existing tests changed.** The test window is 800 dp wide, which is now the tablet layout, so four app-level tests (`test/widget_test.dart` x3, `test/features/auth/session_persistence_test.dart` x1) now set a 390 phone window through `test/support/phone_view.dart`. Assertions were not edited.
4. **Test fonts.** Widget tests draw text in Ahem (one em per letter), about twice as wide as Hanken Grotesk, so the new tests scale text by 0.55. Real-font overflow in the top bar was not seen. Around 960 to 1100 dp, with the wordmark, the Sandbox pill, the role switcher and the search bar, the search bar gets the leftover width and could be tight. Not measured.
5. **Roofline fallback not used.** The floating dock was built and tested (hide on scroll down, show on scroll up, pointer at the bottom edge, focus into the dock, ignores scroll while typing). Whether it covers primary buttons at rest in the real pages is not seen; every full-width page keeps 128 px of bottom padding (`Space.dockSafe`) and the single-pane existing screens do not (see C2).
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
| 1 | Dock has square top corners and no shadow; the mock's is a full pill with shadow | A |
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
| 13 | Dark and light are both colour-token driven (`context.tubali`), dark asserted in two tests only; no dark capture | A (unseen) |

## What each test covers (`test/features/web/web_shell_test.dart`, 37 tests, all pass; full suite 289 pass)

- Layout classes: 599, 600, 959, 960.
- Shell by width: 390 keeps the phone bar and My holds (no dock, no top bar); 720, 1024, 1440 show dock with five tabs, search, Sandbox pill, bell and open on Today; the dock goes to its page; a phone-width window sent to `/today` lands on My holds; bell dot while unread.
- Today board per kind with the real JSON shape from `web-api-fields.md`: `resolve_dispute`, `pay_rest`, `lock_bank`, `enter_code`, `test_keys`, `mark_keys_ready` (card, button text, route opened); `accept_invite` with no letting; insight with closest deadline; empty; error with retry.
- Dock: `DockVisibility` rules including typing; a real `ListView` drag at 720 x 500 hides it (with the handle), a drag back or the mouse at the bottom edge shows it.
- Where to?: `/` and Ctrl+K open, Esc closes; an estate search opens `/lettings/MG-KD-0002` with Enter; a screen by name with arrows; a six-digit number matches nothing.
- Keyboard: `g` then `i`; `?` list and Esc; typing in the search field never fires a shortcut.
- Workspace: 1440 two panes with the URL naming the letting; tapping a row changes the URL and keeps the list; detail sections present, next step opens `/lettings/<ref>/checkout`; 720 one pane with a way back; arrow keys and Enter; chip, role and search reach the server as `status`, `role`, `q`; role switcher with two roles.
- Dark: Today card paper colour is `TubaliColors.dark.paper`; dock builds.
- Mutations checked: typing guard in `DockVisibility`, the wide `/holds` to `/today` redirect, the shortcut typing guard, the command bar's lettings search. Each made at least one test fail; files restored and re-run (37 pass).
- Not covered: URL browser Back button (history is not simulated), scroll position kept across selection, right-click, `Title`, zoom, glass fallback on the dock, Extend click.

## Commits

- `11957dd` shell, dock, command bar, Today, workspace
- `9b342e4` sibling routes for the workspace, compact buttons, dock handle, tests

## What phase 2 needs

1. Free disk (about 3 GB), then run the capture step: worktrees of `3dfd97c` and the final commit, `flutter build web --base-href /app/`, :8214 with `CACHE_STORE=file` and a copy database, Playwright at 1440, 1024, 768, light and dark, pair images, 390 `cmp` of sign-in and My lettings.
2. Padding for existing single-pane screens so the dock never lies over their primary button, or hide the dock on screens with a fixed bottom button.
3. Dock shadow, full pill corners, Lettings count badge from `/today` `counts`.
4. Server: a `kind` on each `/lettings` row; Today detail lines; "waiting on someone else".
5. The screens listed as not in phase 1: Explore grid with filter sidebar, Flat detail, Post a flat, New letting, Check quote, landlord/agent/resolver workspaces, Inbox two-pane, Settings.

Skipped or not checked: all browser behaviour and captures (disk), the phone `cmp`, real-font widths, dock overlap on real pages, the browser Back button. Risk: a layout problem that only a real render shows.
