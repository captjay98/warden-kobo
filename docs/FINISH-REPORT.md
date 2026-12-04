> Historical snapshot (1 Dec 2026)

# Finish report, 19 Nov 2026 (closing update 1 Dec 2026 first)

## Closing update, 1 Dec 2026 (MaiGida)

Branch `build`, HEAD `cf96fcc` when this update began. Nothing is pushed or deployed by this update. The 19 Nov report below is kept as it was, except for the notes marked "1 Dec" that say what has changed since.

What exists now, from the repo and the reports in `docs/ui/flutter-web/rebuild/`:

- Three apps on the one package: WaybillSafe and InputRun (deployed, unchanged in scope) and MaiGida (`mai-gida/`, a Laravel API plus a Flutter client for web and Android). MaiGida is local sandbox only. Its production deploy (task M4.3) is deferred until after the hackathon; the five deploy blockers (a to e) were fixed in code in `deploy-blockers.md`, but the CloudFront Function was never run on AWS and `/app` without a trailing slash is not rewritten.
- Spec ticks counted on 1 Dec: main 179 (open: 15.4, 15.5), heist 16, edge landing 11, deal deadlines 14, MaiGida 22 (open: M4.3), 242 in all. 15.4 (public repository) and 15.5 (demo video) are done by Jamal himself; `docs/public-checklist.md` and `docs/demo-script.md` prepare them.
- MaiGida fix 10 (server `b619cfb`, Flutter `d6816d4` to `97fc252`): one 72 hour extension for a silent tenant, an arrival question with a Keys received button, an optional arrival photo with no location, a 5 year (1825 day) start limit, and PDF attachments (5 MB) in the dispute thread. Listing photos and the dispute thread came in `e564245` and `63ea327`. A release build refuses an `http://` API base (`8b5c920`).
- MaiGida review: round 9 (`compare-round-9.md`) found no A items. B items fixed afterwards (`closing-fixes.md`, `00e3e04` to `c647792`): UTC where Lagos time is meant, old waybill wording in Inbox copy; an optional arrival video with no location was added (`arrival_video`). The remaining B items were fixed in the next pass (`ui/flutter-web/rebuild/b-items-fix.md`): date format hint, MaiGida header on the dispute thread, the blank area on the carrier screen, a stated reason when a transit window has run out, and the wait time on the rate limit. Still open by choice: desktop uses a top bar plus a bottom dock, not the mock's left rail (`ui/flutter-web/rebuild/post-hackathon-cleanups.md`).
- Not built or not checked: the arrival video has no in-app player (the tenant saves the file); iOS not built; Android with `file_picker` not checked; no device run of a release APK; keyboard tab order (`post-hackathon-cleanups.md`).
- Docs refreshed on this pass: `docs/devpost-draft.md`, `docs/devpost-testing.md`, `docs/kiro-writeup.md` (no longer stale), `docs/kiro-usage-tracker.md` and this file. `docs/devpost-testing.md` lists the sample phones and says where passwords are set; no password, code or token is written in any of them.
- Tests: `php .kiro/hooks/tests/run.php` on 1 Dec reports 2 failures, both `build-state ... kiro-cli session` checks that need `ps`, which the sandbox blocks. MaiGida Pest (316 passed) and Flutter (473 passed) were re-run on 1 Dec after the last fixes; the other Pest suites were not re-run.
- Honesty rules unchanged: SMS simulated, sandbox processor only, no live Paystack, disputes decided by a person, the AI drafts only, holding customer funds in production needs a CBN-licensed partner.

Notes on the 19 Nov text below, as of 1 Dec: the MCP 500 listed as an open defect is reported fixed in `docs/devpost-draft.md` (`UnknownTokenRefused`, 401 on both live apps; I did not re-check it live); the redeploy "BLOCKED on you" was later done (the draft records live checks on 21 and 25 Nov); the test counts in the first table are the 19 Nov counts; the three rehearsal defects in point 5 were not re-checked.


Nothing was committed or pushed by this run. HEAD is `fb1844c` on `build`. Four owner commits came before it, after `54c6429`: `7c35c41`, `86c69fb`, `070a668`, `fb1844c`. Commit `070a668` already holds `docs/devpost-testing.md`, `docs/ui/screens.md` and the two UI mocks, and it removed `docs/spec-issues.md` (read it with `git show 86c69fb:docs/spec-issues.md`). Every command below was run on 19 Nov 2026 unless it says it comes from a file.

## Tests (run now)

| Check | Result |
|---|---|
| `php .kiro/hooks/tests/run.php` | "All hook checks passed." |
| `php .kiro/hooks/tests/ready.php` | PASS 214, FAIL 0, MANUAL 1 (the live Kiro hook run, which spends credits), READY |
| `packages/warden-kobo` `composer test` | 908 passed, 2 warnings (10205 assertions) |
| `waybill-safe` `composer test` | 282 passed, 1 skipped (1663 assertions) |
| `input-run` `composer test` | 318 passed, 1 skipped (1811 assertions) |

The three suites ran one after another on a private database (`DB_DATABASE=wk_finish_run`). On the shared `wk_*_test` databases other kiro-cli sessions collide with the run. Several earlier steps saw red runs for that reason, and each went green on its own database. `wk_finish_run` still exists; the guard hook blocks DROP for agents, so drop it yourself.

## What changed (files, uncommitted: 40 paths in `git status`, before this fix pass)

- Cold start: `waybill-safe/serverless.yml`, `input-run/serverless.yml` (`web` memory 1024 to 1769 MB; the warm-up ping was reverted), `docs/notes/cold-start.md`, `docs/notes/live-checks-18-nov.md` (git-ignored).
- UI defects: `waybill-safe/resources/css/app.css`, `waybill-safe/public/css/app.css`, `waybill-safe/resources/views/livewire/deal-approval.blade.php`, `waybill-safe/resources/views/about.blade.php`, `waybill-safe/lang/en/approve.php`, `input-run/resources/css/app.css`, `input-run/public/css/app.css`, `input-run/resources/views/livewire/orders-page.blade.php`, package views `console`, `break-it-drawer`, plus tests in `ThemeAndLayoutTest`, `MemberPagesTest`, `ConsoleTest`, `BreakItTest`, `DealApprovalTest`.
- Judge start guide: `packages/warden-kobo/resources/views/judge/signup.blade.php`, `lang/en/judge.php` in both apps, `JudgeStartGuideTest` in both apps, (`docs/devpost-testing.md`, `docs/ui/screens.md` and the two mocks were committed in `070a668`.)
- Owner kit and drafts: `docs/public-checklist.md`, `docs/demo-script.md`, `docs/devpost-draft.md`, `docs/blog-post.md`, `docs/social-post.md`, `docs/evidence/video-rehearsal/` (REHEARSAL.md and results.json; the PNGs are git-ignored, and I4.png and W5.png were deleted because they showed a token and codes), `.gitignore`, `e2e/support/video-rehearsal*.mjs`, `README.md`.
- Bookkeeping: `.kiro/specs/warden-kobo/tasks.md` (a note under 15.4 and 15.5, neither ticked), `docs/devlog.md`, `docs/kiro-usage-tracker.md` (there is no `docs/kiro-usage-log.md`; the tracker is the usage log). There is no `docs/traceability*.md`, and no task changed, so none was needed.

## Cold start, before and after

Source: `docs/notes/cold-start.md` and `docs/notes/live-checks-18-nov.md` (measured 18 to 19 Nov). One more first request, run now by curl:

| App | First request after idle | Before (1024 MB) | After (1769 MB, 19 Nov 00:12 UTC) | Now (curl, today) |
|---|---|---|---|---|
| WaybillSafe | total | 17.61 s | 17.84 s | 17.26 s |
| InputRun | total | 4.54 s | 3.90 s | 3.93 s |

Warm requests are about 1 s on both. The memory change cut InputRun's handler time on an awake database (676 to 395 ms) but not the Lambda init (about 1.5 s) or WaybillSafe's first request. About 13 s of that first request is the Aurora resume. That is inferred from the numbers and from CloudWatch showing 0 ACU before the request, not a direct timing of the resume.

## What was deployed or BLOCKED

- Deployed (Task E, 19 Nov, from the dirty working tree): both apps to their existing stacks. WaybillSafe and InputRun got the new `web` memory, new code and assets. "Nothing to migrate", the live workspace and the staff accounts were ready.
- Live checks that passed (from `live-checks-18-nov.md`): plain HTTP 403, parallel requests, the WaybillSafe three-member flow, landing and `/up` 200, MCP 401s and no CORS, concurrency, memory, log retention, two budgets. Today's curl: both landing pages and `/up` return 200.
- Not deployed: everything changed after the deploy (uncommitted paths went from 97 to 118 then; later UI and start-guide work among them). The start guide, D1 to D5 and the demo-script docs are tested locally only. A redeploy is needed to put them live. I could not do that safely here (it needs your go-ahead and the dirty tree makes it unrepeatable). BLOCKED on you.
- Not run live: checks needing the judge access code or the staff passwords. Their local tests pass.
- DEFECT, still open on both apps: an MCP request with an unknown bearer token and no `Accept: application/json` returns a 500 (`Route [login] not defined`). I found no `redirectGuestsTo` in the apps or the package, so it is not fixed. Valid and JSON-asking clients are unaffected. It needs a code fix and a redeploy.

## Visual defects, before and after

Source: `.agents/tasks/finish-2026-11-18/ui-qa.md`. No after-screenshots were saved. The fixes were verified by red-then-green tests and, for D1, a browser measurement (12 px gap between the phones at 1280 and 1440; no sideways scroll at 1024, 1280, 1440). I did not re-run axe after the CSS changes, or measure D3's 44 px target in a browser.

| ID | Before (screenshot) | After |
|---|---|---|
| D1 WaybillSafe landing, driver phone overlaps buyer phone at 1024 | `docs/ui/shots/waybill-safe/QA-landing-1024-fold.png`, `QA-landing-1440-fold.png` | Driver phone only from 1280 px, no negative margin. Test plus browser measurement. No new shot |
| D2 two literal colours in `waybill-safe/resources/css/app.css` | none (code defect) | `var(--wk-danger)` and `var(--wb-board-text)`. Test |
| D3 "Why? See About this demo" in browser blue | `docs/ui/shots/waybill-safe/B1-approve-390.png`, `B1-approve-1440.png` | `var(--wk-ink)`, underlined, 44 px target. Test; not measured in a browser |
| D4 InputRun member walk 360 dark timeout | none | One-off flake, passed on re-run, not reproduced. Left alone |
| D5 InputRun empty My orders shows two "Buy feed" buttons | `docs/ui/shots/input-run/O1-my-orders-empty-390.png`, `O1-my-orders-empty-360.png` | One button; the second shows only with orders. Test |

Start-guide check (task D): `/judge/signup` at 390 and 360 px, both apps, no overflow. Screenshots were saved to `/tmp` and not reviewed by eye. No axe or dark-mode check on S1.

## Submission checklist (the skill, run from the repo and live sites)

- PASS: first commit 2026-11-14 (`git log --reverse`); `git check-ignore -v .kiro/steering/product.md` prints nothing; `LICENSE` exists; tracked env files are only `.env.example` and `.env.testing`; both live URLs and `/up` return 200 over HTTPS; the `JUDGE_ACCESS_UNTIL` is wired through `serverless.yml`.
- PASS by file: the secret scan in `docs/public-checklist.md` (earlier step; not re-run now).
- UNVERIFIED: judge sign-up with the code live, an end-to-end deal live with the code, the InputRun agent live, `JUDGE_ACCESS_UNTIL` value and the cap in production, and the live Devpost rules page, which I did not re-read.
- NOT DONE (owner): 15.4, 15.5, the Devpost form, the blog post and social post being published.
- `docs/kiro-writeup.md` is stale (22 block lines, 173 ticked, 8 open). The current numbers are in `docs/devpost-draft.md`. Task 15.6 should refresh it. (1 Dec: refreshed.)

## Open points for you

1. Provisioned concurrency versus a warm-up ping. Priced from the AWS Lambda pricing data on 19 Nov: about USD 18.66 per app per month at 1769 MB, about USD 37.31 for both (about USD 10.80 per app at 1024 MB). It removes only the about 1.5 s Lambda init, not the 13 s Aurora resume. The 5-minute ping was dropped (R28.6, nothing scheduled more often than hourly). WaybillSafe's first request is still above 8 s (17.84 s measured after redeploy; 17.26 s today). Not enabled. The queued fix in `cold-start.md` is an edge-cached landing plus `/health/warm`; it needs your go-ahead on a CloudFront behaviour.
2. InputRun console theme: undecided. I found no recorded decision and left it as it is. `docs/ui/screens.md` describes the console as near-black panels for WaybillSafe only, so I can't say whether InputRun's console should differ. Your call.
3. History before going public: no secret and no large binary. One item: the 12-digit AWS account id is in `powers/warden-kobo/skills/deploy-to-aws/SKILL.md`, tracked, in 3 commits. It is an identifier, not a credential. Removing it needs `git filter-repo` and isn't required for safety. Your decision. `docs/notes/live-checks-18-nov.md` also names the account but is git-ignored.
4. Live checks after the redeploy: the checks that need no access code passed; the MCP 500 above failed; code-dependent checks were not run.

5. Rehearsal defects, still open (from `docs/evidence/video-rehearsal/REHEARSAL.md`; W6.png and I1.png show the first two):
   - The console Deal state card clips its last transition "release arrived -> completed_released". W6 holds on that card. Fault: package view `packages/warden-kobo/resources/views/livewire/console.blade.php` and the apps' CSS.
   - InputRun `/chat`: the user bubble touches the line above it. Fault: the chat view in `input-run/resources/views/livewire/` and `input-run/resources/css/app.css`.
   - WaybillSafe Record dispatch fails with "The photo field is required." if tapped about 2 s after choosing the photo. When filming, wait for "Chosen: ..." plus a moment. The upload is not awaited before submit.
   I did not fix these. They change what the viewer sees, so they are your call before filming.

## Left for the owner

- Filming the demo (15.5), using `docs/demo-script.md` and `docs/evidence/video-rehearsal/`.
- The three sign-off sittings (10A.7, 11A.7, 12A.4 are already `[x]` in `tasks.md` from the delegated sign-off on 17 Nov, per an earlier step; your own sittings are still yours).
- Committing, merging to `main` and pushing the public repo (15.4), using `docs/public-checklist.md`.
- The Devpost form, from `docs/devpost-draft.md` and `docs/devpost-testing.md`; publish the blog and the social post.
- Redeploy after commit, to put the later UI and start-guide changes live; fix the MCP 500 first if you want it live.
- Drop `wk_finish_run` and the earlier `wk_kiro5e_verify` and `wk_deployer_*` databases; delete `.playwright-mcp/` logs.
