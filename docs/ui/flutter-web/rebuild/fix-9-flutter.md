# Fix 9 (Flutter): command bar, live panes, codes confirm, pane bodies, keyboard, landing, C items

Owner of `mai-gida/mobile` only. Local commits, nothing pushed. Build SHA **3e0048a** (clean worktree `.tmp/f9/wt`, release, `--no-web-resources-cdn --base-href /app/`), copied into `mai-gida/public/app`; the old build is in `~/.Trash/f9-old-app/app`; :8210 was not restarted. Kiro has not verified these claims.

## NOT DONE (read first)

1. **Three of the six pairs show no data, so they are not a real comparison.** On :8210 `GET /api/v1/listings` returns 500 and letting detail fails: `laravel.log` at 01:00 and 01:01 on 29 Nov says `SQLSTATE[42703] column "listing_id" does not exist`. The server commit 643bf48 (listing photos, server lane) needs a migration that has not been run on the dev database. I did not run it, because the server and database are outside my lane. So **Explore, Flat detail and My lettings with pane** show "Could not reach MaiGida" / "Could not load flats". Re-capture those three after the migration with `F9_LIVE=1 node docs/ui/flutter-web/rebuild/fix-9/pairs.mjs`.
2. **Pairs other than the six were not captured:** Post a flat step 2, New letting, Check quote, Resolver, Inbox light, and everything in dark except Inbox.
3. **N4 is partial.** The pane screens (lock, pay, keypad, codes, receipt) and New letting drop the phone's red title band and start at the top of the pane (`PaneScope`). The "Draft ready" strip scrolls into view after Send. They are **not rebuilt as web-native card layouts** like w04, w14 and w16. They are still the phone bodies, now top-aligned, and the keypad and codes still sit in a bottom dock inside the pane.
4. **N6 is partial.** The skip link, labelled top bar and dock, focus rings on every `InkWell` (`RingInkWell`) and on Filled, Outlined and Text buttons, and card buttons that name their flat are all built. In the real browser (`fix-9/tab-path.mjs`), **Tab still starts on the page's first card button, not on the skip link**. The dock items are not reached in the first 24 stops. Chromium repeats a stop when a card scrolls into view: on Today the 7th and 8th stops are the same button, and on My lettings each list row takes several stops on the list container. The `FocusTraversalOrder` I added did not change the browser order, because the Flutter web engine tabs through DOM semantics nodes in tree order. Not fixed.
5. **C items not done:** the dock covering the Check quote button at the top scroll position, and the Post a flat step tabs crowding the heading. Done: Settings active section marker, and the Flat detail status word (picture tag and chip use the same word; the landlord strip says "Meter verified").
6. **The 390 phone sign-in byte-identical capture was not run.** Phone code paths changed only behind `PaneScope` and `isWide`, except: sign-in now lands on My lettings (`/holds`) on a phone instead of Explore (N7, as asked), and the codes screen now needs a tap (N3).
7. **N2 was not checked in a real browser.** It is covered by widget tests only.
8. **The full Flutter suite was not run** (only `test/features/web`: 169 passed). An earlier run of `test/features` and `test/core` passed before the last two commits. `test/features/settings` does not exist as a folder, which is the one "failure" in the last run.

## What changed (commits on top of f56598c)

| Item | Commit | Proof |
|---|---|---|
| N1 command bar takes typed text | first fix-9 commit | `fix-9/command-bar.mjs`, real Chromium `keyboard.type` against the live :8210 build 3e0048a: PASS for `/` then type, Enter navigates, Ctrl+K then type, Escape closes, arrows+Enter, click trigger then type |
| N2 refresh after every action, 20 s poll | N2 commit | `refreshLetting()` invalidates letting, detail, board, today, holds, inbox, inbox views and the unread count; wired into lock, keys ready, keypad submit and keys confirm, extend, pay (when funded), reveal, resolve (phone and console), receipt. `fix9_live_panes_test.dart` (poll at 20 s, no spinner on reload, stops when terminal; refresh re-reads all four). Mutations: removing the terminal stop and removing `todayProvider` each turned a test red |
| N3 codes never revealed on open; a second reveal asks first | N3 commit | `revealCodes(confirmReplace:)` sends `confirm_replace: true`. "Show my codes" button on first reveal; "You opened your codes at HH:mm. Show them again?" when `codes_revealed_at` is set; confirm sheet with the server sentence; a 422 `codes_already_revealed` becomes the same question. `codes_confirm_test.dart` (3 tests); mutation skipping the confirm turned a test red |
| N4 (partial) | N4 commit | `fix9_panes_native_test.dart`; the mutation that turned off top alignment turned all 3 tests red |
| N5 skeletons, keep last data | N5 commits | `LettingSkeleton` and `ListSkeleton` on the first frame; `skipLoadingOnReload` on detail and Today |
| N6 (partial) | N6 commit | `fix-9/tab-path.mjs` log, see NOT DONE 4 |
| N7 landing | N7 commit | `landingPath()`: Today at 600 dp and wider, My lettings on a phone; sign-in and OTP tests for both |
| C: Settings marker, Flat status word | 9833b5d, 3e0048a | `settings_wide_test.dart` "marks where you are" |

## Pairs inspected (1440, mock left, build 3e0048a right; images in `.tmp/f9/out/pair-*.png`, not committed)

| Pair | Mock | Verdict |
|---|---|---|
| Today light | `d-today-dock-1440-light.png` | B: same structure (insight, three columns of cards, dock). Card style matches. The mock has a "Waiting on someone else" section and a `?` button in the title row; the build has neither. The build's dock has a zigzag rule and sits over the third row of cards. Data differs. |
| My lettings with pane light | `w01-lettings-1440.png` | Not comparable: the detail shows "Could not reach MaiGida" (server 500, NOT DONE 1). The mock is the rail variant (left sidebar); the build is the dock variant (D, a chosen design). The list rows match in shape. |
| Explore light | `w08-explore-1440.png` | Not comparable: "Could not load flats" (server 500). The filter column matches in parts (states, city, bedrooms, budget, verified switch). |
| Flat detail light | `w09-flat-detail-1440.png` | Not captured: Explore had no cards to open, so the capture shows Explore. |
| Settings light | `w20-settings-1440.png` | B: section list with the active marker on Account (new) and cards on the right match. Appearance is a full-width segmented control (mock: three small chips). The build has no Language row; the mock does. The dock covers the "Sound and haptics" card mid-page. |
| Inbox dark | `w19-inbox-1440.png` (light mock; no dark inbox mock exists) | B: two panes, list on the left, "Pick a notice to read it here" on the right; the mock opens with the first notice selected. The build has a "Nothing new" heading above the filter chips while the list has notices. C: the filter chips differ (All, Disputes, Invite, Locked against All, Unread, Money, Disputes). |

## Disk

17 GB free at the start of this turn, 23 GB before the build, 23 GB after copying the build in. My scratch under `.tmp/f9` (old build folder, backups) was removed before the build. The build worktree is `.tmp/f9/wt` (registered as a git worktree; not removed).

## Scripts (committed)

`docs/ui/flutter-web/rebuild/fix-9/lib.mjs` (serves `.tmp/f9/web` by route interception, or the live :8210 with `F9_LIVE=1`), `command-bar.mjs`, `tab-path.mjs`, `dom-order.mjs`, `pairs.mjs`.
