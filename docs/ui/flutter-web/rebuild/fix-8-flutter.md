# Fix 8, Flutter (mai-gida/mobile) and the /app/ rebuild

Written 2026-11-28 by a worker. Worker-reported; Kiro has not verified it.

## Deviations and unverified (read first)

1. **:8210 was not running** (`curl` gave 000, `lsof` showed no listener) when I started and when I finished, so I could not capture from it and did not start it. I served the same `mai-gida/public/app` folder (the new build) with a PHP server on :8216 (`CACHE_STORE=file`, database `wk_p2b`, a copy of `wk_dev_mai_gida` made earlier; Laravel from the main checkout, so it runs the fix 8 server code). :8216 is stopped. Whether :8210 will serve the new folder when it is started is not checked, but it serves the folder.
2. **390 My lettings is not byte-identical, by design.** Sign-in: `cmp` identical. My lettings: differs, and the picture shows why: "Protected rent in hold" went from ₦57,170,000 to ₦16,170,000 because it now counts only lettings with `holds_money`. The rows and layout look the same. A first capture of the new build showed a spinner (taken before the list loaded, my wait was too short); the second, with a 10 s wait, is the one I looked at. I did not diff the pixels outside the total.
3. **Build SHA `2e5b7ba`** (clean worktree, release, `--no-web-resources-cdn --base-href /app/`). Code is the same as `30d4b09`; `2e5b7ba` adds only the capture script. Later commits (this report, the capture wait change) touch no app code.
4. **"Your caretakers" cannot fill from the real server yet.** `GET /agents` sends no `kind` (checked `AgentLinkService`: id, name, is_default). The app reads `kind` when it comes; until then every linked person is under "Your agents". Needs a server field.
5. **Disk:** 7.3 GB free before the build, 7.1 GB after copying the build in, 5.3 GB at the end (other work on the machine). The old build was moved to `~/.Trash/f8-old-app/app` (not emptied, so no disk came back), as was the build worktree. Floor of 4 GB kept.
6. Not run against the live server: New letting inline submit, bank verification mismatch, over-cap listing refusal. These are covered by tests with the real JSON shapes and the real Dio error path, not by a click-through. Captures were taken as Agent Bala (caretaker and landlord); a member with both kinds saw the "Pick the landlord" state on screen.

## What was done (items a to g of the conductor's message; tests are in `mai-gida/mobile/test`)

All seven were built earlier in this session (see `web-phase2b-build.md`, items 11 to 20). Commits: `e998ef4` (N1 repositories), `c46b101` (holds_money, my_role, flat to flat), `e103657` (Caretaker badge and list), `2338281` (no fee chips before the landlord), `4d14a8a` (inline listing), `e66c62b` (bank, no account_name), `a0dfb57` (real Dio path tests, violation detail), `30d4b09` (earlier report), build `2e5b7ba`. Full suite: 419 pass.

- **(a) Inline listing:** `POST /lettings` gets `listing` (never `listing_id` with it). Only a `VALIDATION_ERROR` naming `listing_id` (an old server) falls back to publish then draft. Tested with a fake repository: one draft call, `listing_id` null, no publish; and the old-server fallback.
- **(b) holds_money:** total sums `holds_money ?? is_open`. Tested both ways.
- **(c) caretaker:** Enter Code pill from `my_role`; "Your caretakers" line separate (see deviation 4).
- **(d) fee chips:** a member with both link kinds sees no chips, ₦0, "Pick the landlord to see your fee." until a landlord is chosen; `agency_fee_bps` 0 until then.
- **(e) flat to flat:** per-flat route key on the phone route; tested at 390 and 1440.
- **(f) bank:** no `account_name` in the request body (tested on the real request); the screen shows `fields.next_step` when sent.
- **(g) listing refusals:** violation message plus `detail` shown on Post a flat and New letting; `rent_minor` below 1 shows the server's validation message.
- **Real Dio path:** `real_dio_refusal_screens_test.dart` (New letting, Post a flat, Flat detail, Check quote), `refusal_sentence_test.dart`; with `guardApi` broken 8 tests fail.

## What I saw on /app/ (from :8216, the new build)

Captured with `docs/ui/flutter-web/rebuild/web-phase2b/capture.mjs` (PNGs in `.tmp/ws/out8`, not committed).

- **Looked at:** 390 sign-in old and new (cmp identical); 390 My lettings old and new (total changed, see 2); 1440 light New letting (shows "Pick the landlord to see your fee.", fee ₦0, no 10%/15% chips, rule check strip); 1440 dark My lettings with the keypad pane (Enter Code pill reads **Caretaker**, "You are the caretaker", empty wells); 1440 dark Flat detail.
- **Captured but not looked at:** the rest of the 1440 light and dark set (settings, post flat steps, check quote, lock pane, flat detail light, new letting dark).
- **Not captured:** 390 dark, any 390 screen beyond sign-in and My lettings.

Skipped or not checked: everything under "Not run against the live server", :8210 itself, pixel-level diff of My lettings beyond the total. Risk: the old build is in the Trash; if the new one misbehaves on :8210, restore it from `~/.Trash/f8-old-app/app`.
