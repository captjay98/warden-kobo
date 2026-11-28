# MaiGida web phase 2 (desktop): Explore, Inbox, Resolver console, Post a flat live check

Code: `mai-gida/mobile`. Local commits, not pushed: `98107a3` Explore, `5efb73d` Inbox, `4ff3380` Resolver console, `63f768b` Post a flat live strip, plus a final commit (dock highlight fix and this report). Written 2026-11-28 by a worker. Everything below is worker-reported; Kiro has not verified it.

## Deviations and unverified (read first)

1. **Only part of the brief is built.** Built: Explore (item 1), Inbox two-pane, Resolver console, Post a flat with the live rule strip. **Not built:** Flat detail two-column layout, multi-step Post a flat (the phone form sits in the left column), New letting desktop (the phone screen stays a centred 390 column with no dock; its existing live check is the 600 ms `/quotes/check`, not `/listings/check`; caretaker fee hiding there is the phone's existing code, untouched), Check quote two-column, Settings desktop sections, landlord lock pane, payout and meter entry points, handover keypad pane, agent/caretaker views. Reason: 150 min budget.
2. **Keypad "never show a code" mutation check not done** (no keypad pane was built, the phone keypad is unchanged).
3. **Dark was captured but only seen for Explore 1440** (the dark Inbox, Post a flat, Resolver PNGs exist in `.tmp/p2out` and were not looked at). Explore 1024 and Inbox 768 were not looked at either (768 Explore and 1024 Inbox were).
4. **Mock pairs inspected** (my capture beside the mock frame): `w08-explore-1440` vs my 1440 light Explore (and 1440 dark Explore alone), `w18-resolver-1440` vs my 1440 light resolver case. My captures looked at without a mock pair: Inbox 1440 and 1024, Explore 768, filtered Explore 1440, Post a flat 1440 live. Not paired: `w19-inbox-1440`, `w10-post-flat-1440`, `w08-explore-1024`, `w08-explore-768`, `w18-resolver-1440-dark`, `w08-explore-1440-dark`.
5. **Opened inbox notice (right pane) never seen in the browser**: my capture script clicked text that did not match, so "inbox-open" shows the "Pick a notice" prompt. The pane is covered by widget tests only.
6. **Dock lit the wrong tab** on `/post-flat` and `/resolver` in the build I captured (Settings was highlighted). Fixed afterwards in `dockIndexFor` (test added); the fix was **not rebuilt or seen in a browser**.
7. **Resolver route change:** on a wide window `/lettings/:ref/resolve` now redirects to `/resolver?ref=:ref` (phone unchanged). One phase 1 test expectation was edited for this (`'/resolve'` to `'/resolver'`).
8. **Post a flat on a wide window** lives at `/post-flat` (redirect from `/explore/post`; phones redirected back) so it sits inside the shell without touching the phone's navigation.
9. **Explore sort reorders the page client-side** (server sends verified first). State "combobox" is a text field plus a list (no ARIA combobox role); the selected state is not scrolled into view in the list.
10. **Server/data:** `wk_p2` is a pg_dump copy of `wk_ws_shell2` (itself a copy of `wk_dev_mai_gida`); seeded flats were 51, mostly "pending verification" with generated titles, so verified chips and lister lines were not seen in the browser (tests cover them). "Landlord Landlord Musa" in cards is seed data ("Landlord Musa") prefixed by the label.
11. Build: clean worktree of `63f768b` (removed afterwards), `flutter build web --release --no-web-resources-cdn --base-href /app/`, served on :8215 (`CACHE_STORE=file`, `DB_DATABASE=wk_p2`), stopped. `mai-gida/public/app` and :8210 not touched. compare-round-7.md existed as a "partial" commit (95a8adb); I did not touch those paths regardless.
12. Phone 390 not re-captured byte-for-byte this phase. The full flutter suite passes (339 tests incl. the phase 1 phone-view tests); `/inbox` and `/explore` at 390 keep the old screens (tested). Not cmp-verified.
13. Keyboard: every control is a standard focusable widget (InkWell, chips, fields) with focus colours; not driven by keyboard in the browser. `SelectionArea`, titles come from the phase 1 shell (`Post a flat`, `Resolve disputes` added).

## What was built

- **Explore** (`explore_workspace.dart`): 300 px filter sidebar (state list with counts from `GET /states?include=counts`, city/estate, bedrooms chips, all-in budget from/to in naira, verified-only, clear) and a card grid (letter tile and "No photo yet", picture tag, tier chip, title, location, all-in total, rent, lister line from `listed_by` and `landlord`, external flats say "not checked by MaiGida"). Count header, sort (verified first, lowest all-in, lowest rent), skeleton, empty (with clear), error (with retry). Tablet: filters fold behind a button. All filters live in the URL (`/explore?state=KD&beds=2&min=&max=&verified=1&sort=`), naira in the link, kobo to the server; junk values are ignored. Command bar jumps: Explore in Kaduna/Abuja/Lagos, verified, 2-bed (phase 1 deviation 12 closed).
- **Inbox** (`inbox_workspace.dart`): list with kind chips (from the kinds seen) and unread count from `unread_count`, detail on the right at 960+, one pane with back on a tablet. A kind filter calls `GET /inbox?kind=` (server marks only those read); All calls plain `/inbox`. Bell count refreshes after a read. Empty and error states. Honesty line "simulated SMS" in the detail.
- **Resolver console** (`resolver_console.dart`, `/resolver`): queue from `GET /lettings?status=disputed&role=resolver`, the case: neutral summary and reasons from the server, split form (tenant, landlord, agent) with live "left to allocate" from the dispute's `remaining_minor`, settle enabled only when the sum is exact and not zero (`canSettle`), result line, record from the timeline. "A person decides, no AI proposes a split" and sandbox labels.
- **Post a flat** (`live_rule_strip.dart`, `post_flat_wide.dart`): phone form left, rule check right (below on a tablet). `POST /listings/check` 400 ms after the last change, whole naira in kobo, stale answers dropped, shows the server's violation labels and `detail` (the "when you opened this listing" tail removed), lines and legal total. Saves nothing.

## Tests (all `mai-gida/mobile/test/features/web/`, real JSON shapes from `web-api-fields.md`)

`explore_url_test.dart` (4), `explore_workspace_test.dart` (16), `inbox_workspace_test.dart` (10), `resolver_console_test.dart` (9), `live_check_test.dart` (10). Widths 390 / 720 / 1024 / 1440 per screen, dark at 1440 for each. Full suite 339 pass.

Mutations, each caught then restored: Explore URL round trip (dropping `beds` from the link; this exposed a weak first test that compared links to links, now compares fields), inbox kind filter (sent a wrong kind), resolver settle rule (`== 0` to `<= 0`), live-check debounce (400 ms to 0: three tests fail). Not mutation-checked: the caretaker fee hiding (existing phone code, untouched) and the keypad rule (not built).

## Mock vs build (A build wrong, B mock wrong or needs a decision, C data or server missing, D deliberate)

| # | Difference | Class |
|---|---|---|
| 1 | Filters are not in a card with a "Filters" heading; they sit on the page ground | A |
| 2 | Card tile is a flat tan block with a letter; the mock has a gradient and a lattice band | A |
| 3 | Mock cards show rent per year as the main figure and a "Verified landlord" / "Agent listing" chip; mine shows the all-in total and a tier chip (all seeded flats are pending) | B |
| 4 | Mock "Post a flat" button in the top bar; mine has "New letting" from phase 1 only | A |
| 5 | Mock's selected state shows a match count in the field ("3 match"); mine filters the list without a count | A |
| 6 | Resolver: mock is three columns (queue, case, allocation and audit trail beside each other); mine is two (queue, case with stacked cards) | B |
| 7 | Resolver: no Open/Settled queue tabs, no due-date pills, no evidence rows with Open buttons, no progress bar | C (no queue-settled endpoint, no due date, evidence has no file URL) |
| 8 | Resolver audit trail shows label and actor, no times or dots | A |
| 9 | Sort control is a plain dropdown (mock: a boxed "Sort:" select) | A |
| 10 | Rail replaced by the dock (phase 1 decision) | D |
| 11 | Dock still lies over the last card row and the form's submit button until it hides | A (known from phase 1) |
| 12 | Inbox mock frame `w19` not paired; layout matches the notes (list left, detail right) by eye | unverified |

## Still missing

Listing photo upload and dispute thread attachments (known later). Plus the unbuilt items in deviation 1, "mark a single notice read" and a deep link to the letting from a notice (server has neither), resolver audit trail times, the Settled queue.

Skipped or not checked: items listed above, the dark views not looked at, real keyboard-only use, browser Back/Forward on `/explore` (covered by widget tests through `go`, not driven in a browser). Risk: the dock overlap on form pages.
