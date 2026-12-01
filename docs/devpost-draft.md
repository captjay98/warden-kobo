# Devpost submission: Warden + Kobo

Paste-ready. Updated 1 Dec 2026 at HEAD cf96fcc (branch `build`) for the MaiGida closing; test counts for WaybillSafe, InputRun and the package are from 25 Nov and were not re-run on 1 Dec, MaiGida figures are from its own reports (dated below), other figures as dated. Covers per-deal delivery windows, the judge console fix, landing v4 with motion and haptics, the judge cap raised to 200, live checks that reuse fixed accounts, and MaiGida, the third app (local sandbox only, not deployed). Every field below is labelled with the Devpost field name and a word count, counted on 1 Dec from the field body for the fields edited then, otherwise as of 26 Nov. The access code, tokens and staff passwords are never written in this file.

The submission checklist (`.kiro/skills/submission-checklist/SKILL.md`) sets no word limit for any field. Devpost's own per-field limits were not re-read for this update, so the only limit I kept is the 200-character cap on the elevator pitch (UNVERIFIED against the live form).

## Field: Project name (3 words)

Warden + Kobo

## Field: Elevator pitch (23 words)

A Laravel skeleton for money that moves only when the exact approved thing happens. Three apps built on it: WaybillSafe, InputRun and MaiGida.

## Field: Category (39 words)

Skeleton Crew. One skeleton (the package `packages/warden-kobo/`) and three separate apps built on it: WaybillSafe and InputRun (both live) and MaiGida (a rent-handover app with a Flutter client, local sandbox only). No app imports, links to or names another.

## Field: About the project (1905 words)

### Inspiration

I am Jamal Ibrahim Umar, a developer in Nigeria. Two ways of paying keep bothering me. One is paying a stranger who sells through a WhatsApp chat: he wants the money first, you want the goods first, and a driver in a motor park carries the box between you. The other is buying farm inputs from a mill far away that you cannot see, so someone else's word is the only proof the bags exist.

Both fail the same way. Money moves on trust, and when something changes after you agreed (a price, an account number, a message that talks an AI into paying someone else), nothing stops it. Most teams rebuild the same fixes in every app and get some of them wrong. I wanted to build them once.

### What it does

Warden + Kobo is one Laravel package with three parts.

- **Kobo** is a double-entry ledger in whole kobo (`*_minor` bigint, never a float). Holds, atomic N-way splits and refunds. A retried payment notice never counts twice.
- **Warden** is an approval gate. A draft is made, a person approves the exact payload hash, and at the moment money moves Warden checks the hash and the payout accounts again. A mismatch writes zero ledger rows.
- **Escrow** is the deal state machine: a deadline on every state, Release and Reject codes, and a person who decides disputes.

**WaybillSafe** (https://dxbgjfmwujnbl.cloudfront.net): a buyer pays ₦155,000 into a hold (₦150,000 item plus ₦5,000 driver fee) for goods from an online vendor. The driver delivers. The buyer's codes decide. On release the vendor gets ₦147,750, the driver ₦5,000 and the platform ₦2,250 (1.5%), all in one step. On reject the driver is still paid, and the buyer is refunded when the carton is back.

**InputRun** (https://d3862plf5z5uoi.cloudfront.net): an AI agent drafts an order from a "Sample Feed Mill Catalog" (10 bags at ₦18,200 plus ₦5,000 delivery, ₦187,000). The farmer approves that exact order. Fee 0.

**MaiGida** (local sandbox only, not deployed; see Honest limits): a tenant checks a rent quote, locks the rent into a hold, and an agent or caretaker hands over the keys. The tenant's Release and Reject codes decide. On release the landlord is paid; if the tenant rejects at the key inspection, 100% of the rent and the agency fee is refunded and the agent gets ₦0 (a new package transition, Row 18). Fee rules come from state rule packs (Kaduna, FCT, Lagos), each labelled as law or as a MaiGida platform rule, so the Kaduna 10% agency cap reads "PLATFORM RULE · NOT LAW". The client is a Flutter app (web and Android) on the same API, with 20 phone screens in light and dark and a desktop web shell. It also has listing photos and a dispute thread with attachments (photos, videos, PDFs up to 5 MB). A silent tenant gets one 72 hour extension, the tenant is asked "Did the keys get handed over?" after arrival, and the agent may attach one optional photo with no location.

Every deal carries its own delivery windows, agreed before anyone pays. In WaybillSafe they follow the route (24 hours in one city, 48 in one region, 96 across the country). Approval copies them onto the deal, and a database trigger refuses any later change.

**Try to rob it.** Each app has a heist. You are the thief, with a funded vault and a naive wallet holding the same kobo. Moves include a duplicate payment notice, a changed price, a swapped payout account, guessing the code (it locks for 15 minutes after five wrong tries), moving the clock, editing the approved text, and adding a fee at the door. The counter reads "Stolen: ₦0 of ₦155,000" for WaybillSafe. In my local run of the old Break It scenarios (`docs/demo-script.md`), the naive wallet paid ₦154,000 from an edited price and ₦155,000 to a swapped account. Warden + Kobo paid ₦0 both times. On 20 Nov the live counters showed 3 heists tried and ₦0 stolen on WaybillSafe, 2 tried and ₦0 stolen on InputRun.

Each app also has a Time Machine (move your own workspace clock by 24, 48 or 72 hours), members with their own deals, and a draft-only MCP server. Your AI can draft. Only you can approve. Only Warden can pay.

### How I built it

PHP 8.4.22, Laravel 13.42.0, Livewire 4.4.8, PostgreSQL 17.5, Pest 4.7.8. The package holds the ledger, gate, state machine, clock, accounts, invites, inbox and MCP kit. Each app holds only its role labels, fee, screens, copy and its own MCP tools. Money moves only through `Warden::execute()` and `Kobo::run()`. Concurrency tests use real `SELECT ... FOR UPDATE` on PostgreSQL, never SQLite. Each app runs on AWS Lambda (Bref) behind CloudFront, with Aurora Serverless PostgreSQL. That holds for WaybillSafe and InputRun. MaiGida is not deployed: its client is a Flutter app (Dart SDK 3.10 or newer, `dio`, `go_router`) built to web and Android, and the Laravel app serves the web build at `/app/`.

### Challenges, and the fix for each

- **A first page that took 17.5 s.** After idle, WaybillSafe's landing took 17.5 s and InputRun's 4.3 s, because Aurora resumes (about 13 s) and sessions were in the database. Fix: serve the landing from the CloudFront cache, put guest pages on cookie sessions, and add a `/health/warm` call that wakes the database while the visitor reads. Now the landing takes about 0.9 s after 6 minutes idle. The first database action after an idle spell (sign-up, sign-in) probably still waits for Aurora. I did not measure it, because that needs the access code.
- **Landings that said too much.** WaybillSafe's landing was 1,752 words, InputRun's 2,103, and they explained the demo to judges instead of the product to its users. Fix: market the product, keep judges to one section plus the heist, move detail to About pages. Now about 794 and 927 words.
- **A judge console that answered 404.** When a judge's newest order was a cancelled or expired draft, the console mounted a deal screen with no deal behind it. The live checks found it. Fix, in the shared package: the console shows "This order was cancelled" or "This draft expired" with a New order link. Both apps had it.
- **Live checks that used up the judge cap.** Each live run signed up a new judge, and WaybillSafe reached its cap of 40, which would have locked real judges out. Fix: the cap is now 200 judge accounts per app, and the live checks sign in as fixed judges and members instead of creating new ones.
- **An MCP door that answered 500.** An unknown bearer token sent without `Accept: application/json` redirected to a missing login route. Fix: `UnknownTokenRefused`, written red first, returns 401 on both live apps.
- **A heist drawer that read workspace 0.** A Livewire update has no current workspace. A browser run caught it, and I fixed the drawer.
- **Deploying as the AWS root user.** Fix: an IAM user limited to `warden-kobo-*` resources in us-east-1. Its key went straight into a local profile and was never printed. Deploys now use it.

### Accomplishments

- Five specs, 242 ticked task lines: main 179, heist 16 of 16, edge landing 11 of 11, deal deadlines 14 of 14, MaiGida 22 of 23 (counted with `grep -cE '^\s*- \[x\]'` on each `tasks.md` on 1 Dec). The three open lines are 15.4 and 15.5 (Jamal does both himself) and M4.3 (MaiGida deploy, deferred until after the hackathon).
- Tests on 25 Nov, on private databases: package 1,044 passed, WaybillSafe 363 passed (1 skipped), InputRun 381 passed (1 skipped), 1,788 Pest tests in all, and every hook check passed. Local Playwright: 123 tests; the full run after the last fix had 122 passing and one load-sensitive timeout that passed alone. Live checks on 21 Nov against both deployed apps: WaybillSafe 12 passed, 0 failed, 9 skipped; InputRun 11 passed, 0 failed, 10 skipped (the skipped ones belong to the other app or are opt-in). MaiGida, from its reports and not re-run on 1 Dec: the full MaiGida Pest suite 310 passed (deploy blockers report), the Flutter suite 463 passed (fix 10 report).
- A pre-registered A/B test of my Kiro power: hand-built Warden/Escrow/Kobo in 4 of 5 runs without the power, 0 of 5 with it (one-sided Fisher p = 0.024). Detail under "How I used Kiro".

### What I learned

A test can come back all zeros and still teach nothing: my first A/B test scored zero on every rule in both conditions. A rule I write before the runs is worth more than one I invent after reading them. And every claim I could not measure had to be said as a lead.

### Honest limits

- Everything runs on a deterministic Sandbox Processor Driver. There is no live Paystack and no real money moves.
- Paystack Split/Transfers do not give multi-day escrow alone. Holding customer funds in production needs a CBN-licensed escrow or trustee partner. This repository is a ledger and approval-gate package, not a deposit holder.
- Disputes are decided by a person (the resolver in WaybillSafe, the arbiter in InputRun). No code decides a dispute.
- The SMS is simulated. A verification code, an invite or a deal notice is written to the member's own in-app inbox and no real message is sent, so in the sandbox the phone check proves nothing about who owns the number. A real SMS provider would replace `SimulatedSmsGateway`; that is what would make the phone binding of invites meaningful.
- InputRun labels its catalog "Sample Feed Mill Catalog" wherever prices or suppliers appear. The prices and mills are made up.
- Release and Reject codes are four digits, stored hashed, with a 15-minute lock after five wrong entries. Production should use longer codes or the buyer's own payment authentication.
- In WaybillSafe the buyer's link opens the approval page, so anyone holding the link could press Approve in the sandbox. In InputRun your AI cannot approve, even with the link.
- The AI drafts only. In every app it can quote, compare or draft and in MaiGida summarise a dispute for the resolver. It never approves, pays or decides.
- MaiGida is not deployed. Production deploy (M4.3) is deferred until after the hackathon, and the CloudFront Function that serves its web build has never run on AWS. `/app` without a trailing slash is not rewritten. It has never called a live Paystack, VTpass, identity-check or WhatsApp adapter: only the sandbox drivers have run.
- MaiGida arrival evidence is one optional photo or one optional video, sent with no location (the video uses its own `arrival_video` purpose, not `live_video`). Both come from the gallery or file chooser, so neither is proven live. The app has no video player: the tenant's "Open the video" saves the file.
- MaiGida iOS is not built, and the Android build with the `file_picker` dependency has not been checked. Independent review round 9 found no A items. The Inbox time zone and the old waybill wording in Inbox copy were fixed afterwards (`closing-fixes.md`). Open B items: no date format hint, a dispute thread screen without the MaiGida header, and a blank area on the carrier screen after send. On a wide window it uses a top bar and a bottom dock, not the left rail of the mock.

### What's next

MaiGida's production deploy, an iOS build and the review items above come after the hackathon (`docs/ui/flutter-web/rebuild/post-hackathon-cleanups.md`).

## Field: How I used Kiro (892 words)

Counted on 19 to 20 Nov 2026 (specs and tasks re-counted 21 Nov); specs, tasks, hook blocks and workflows re-counted 1 Dec 2026. Where something was configured and not seen working, I say so. The per-feature table is `docs/kiro-usage-tracker.md`.

**Specs.** Five specs under `.kiro/specs/` (the main one with requirements R1 to R29, the heist, the edge landing, per-deal deadlines, and MaiGida with MG-R1 to MG-R13). 242 task lines are ticked. The `tick-gate` hook refuses a tick until tests are green on the exact tree, and it has refused once on record. Requirement numbers appear in hook messages, so a blocked write points at a rule, not at taste. I did not run a controlled spec versus vibe comparison.

**Steering.** Eight files in `.kiro/steering/` (product, tech, structure, boundary always on; money, roles, ui by file match; mcp auto). `money.md` says every amount is an integer `*_minor` bigint.

**Hooks that block bad writes.** 17 hook definitions. `.kiro/hooks/logs/blocks.jsonl` has 170 refused writes on 1 Dec: `protect-kiro` 106, `guard-shell` 36, `mcp-draft-only` 16, `skeleton-boundary` 5, `migration-check` 2, `no-float-money` 2, `package-vocabulary` 2, `tick-gate` 1. Six are deliberate checks of the hooks themselves. Most `protect-kiro` blocks are the guard working, not 106 coding mistakes. One real block: `money column 'amount' uses decimal(). Money is a bigInteger named *_minor (kobo).` The `mcp-draft-only` hook stopped an InputRun tool field that would let the agent set a price. The fix was to rename the field, not edit the hook. A write through the shell skips the write guards, so Pest arch tests are the second gate. The hook suite on 1 Dec passes except two `build-state` checks that need `ps`, which the sandbox blocks; I did not edit the hooks.

**Custom agents.** Seven in `.kiro/agents/`: `builder` (the only code writer), `reviewer`, `auditor`, `security-auditor` (read-only), `ui-qa`, `deployer` (owns infra files, deletes nothing), `spec-keeper` (spec text only). A live probe found a read-only agent could write by shell redirect. I extended the deny list and it was refused after that.

**Skills and workflows.** Four repo skills: `warden-mcp-tool`, `kiro-writeup`, `submission-checklist`, `browser-qa-matrix`. Three workflows in `.kiro/workflows/`: `deploy-and-verify` completed a headless run. `deliver-spec-tasks` ran the 19 Nov finish tasks. `mai-gida-watch` is a read-only poller for the MaiGida worker board; `docs/mai-gida/REMAINING.md` (27 Nov) calls it idle, and I did not check its run history. The heist workflow was stopped after its review loop failed on my environment (a full disk, deleted node_modules, hook runs racing on one test database), and I finished that work with single agents.

**MCP.** Build time: `laravel-boost`, a read-only Postgres role, `playwright` and a `warden` server, with a test that fails on any literal credential. In the product: a tool may read, explain, preview, or create, revise and cancel an open draft. No tool approves, pays or writes the ledger. Three layers hold this: the hook, an AST arch test with a mutation proof, and a registered-tools test. A hostile MCP client that tries to approve, smuggle a payout account and swap the payee is asserted in both apps.

**Property tests.** Eris 1.3.0 under Pest with seeded generators that print the seed on failure. They cover ledger and escrow invariants after random sequences, an idempotency key used N times writing once, and a changed payee being refused. The heist's property HP5 (seed 1808064821) found a renamed key that the payout planner rejected before the hash check.

**The power, and an A/B test of it.** `powers/warden-kobo/` is an Agent Plugins power with five skills: build an app on the skeleton, money rules, a draft-only MCP tool, deploy to AWS, and heist, edge landing and planned shapes. I tested it twice.
- *Test 1 (17 Nov, 3 runs each).* Every rule I set was zero in both conditions, so it showed no prevention. As a lead, found after reading the diffs and not pre-registered: all 3 runs without the power built Warden, Escrow and Kobo by hand, and none of the 3 with it did.
- *Test 2 (pre-registered before run 1, 5 runs each, yearly rent through an agent).* Counters written first. Hand-built `new Warden/Escrow(...)`: 4 of 5 runs without the power, 0 of 5 with it, one-sided Fisher p = 0.024. Self-approval: the regex hit 3 runs without the power and none with it, but all three hits matched a helper that reloads a saved draft, so there were 0 real cases. Blocked-event parking: 0 vs 0. Agent paid on a reject: 0 vs 0. Five per condition is small, I tested four counters with no correction, and it is one prompt. Credits: 101.43 in total.
- *A lead:* in all 10 runs the tenant calls `Warden::approve` and the landlord's approval is an app-level check. I added a note to the power's skill that the approver is the payer.
- The harness said the power never activated, because kiro-cli 3.5.0 loads skills with `load_resource`. The session logs show every with-power run loaded its skills.

**Not done in Kiro.** Early files were written through the shell and skipped the write hooks. The first landing redesign was drafted by another CLI, with Kiro agents reconciling tests. MaiGida's first batches of domain code (M1.1 to M1.4) were run as cards on a Hermes board on Azure and then reviewed and merged here (`docs/devlog.md`, 26 Nov); I did not trace which later MaiGida commits were written by which tool. I found no record of a Kiro IDE session.

## Field: Built with (31 words)

PHP, Laravel, Livewire, PostgreSQL, Pest, Eris, Laravel MCP, Laravel Sanctum, Flutter, Dart, Playwright, AWS Lambda, Amazon Aurora Serverless, Amazon CloudFront, Amazon S3, Amazon SQS, Amazon Bedrock, Bref, Serverless Framework (osls), Kiro

## Field: Try it out links (6 words)

- WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
- InputRun: https://d3862plf5z5uoi.cloudfront.net

## Field: Video demo link (7 words)

Paste the YouTube or Vimeo URL here.

## Field: GitHub repository URL (12 words)

https://github.com/captjay98/warden-kobo (MIT `LICENSE` at the root, `.kiro/` committed)

## Field: Testing instructions or credentials (private, judges only)

Both apps are live on AWS (us-east-1). Full steps: `docs/devpost-testing.md` in the repo.

- WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
- InputRun: https://d3862plf5z5uoi.cloudfront.net
- Judge access code (the same for both apps): [OWNER: paste from `.secrets/judge-access.md`]
- Access closes 30 Jan 2027 00:00 UTC. Each app takes up to 200 judge accounts.
- The landing page loads in about a second. The first sign-up or sign-in after a quiet spell takes about 17 to 19 seconds while the database wakes (measured 20 Nov); the form says so while you wait. The next pages take under a second.

Steps (about 5 minutes):

1. Open an app, choose "Judges: try the sandbox", enter the access code, a name and a password. Each app needs its own sign-up.
2. You land on the judge console with a private workspace and a seeded sample deal.
3. Walk the deal with the role tabs: approve, dispatch, arrive, then the buyer reveals the Release Code and the driver enters it. Each deal shows its own delivery windows before you pay. On a phone, each code digit gives a short tap and a wrong code shakes the field; with reduced motion on, nothing moves or vibrates.
4. Try to rob it: open Break It and try the five attacks. The counter stays at ₦0 stolen.
5. Time Machine: add 24, 48 or 72 hours and watch a deadline fire.
6. Optional: Connect your own AI, set `WK_MCP_TOKEN`, ask it to draft, and watch AI activity.

MaiGida, the third app, is not deployed and has no judge access code. It runs locally only; `docs/devpost-testing.md` lists its sample phones and roles and says where the shared local password is set (it is not written in the repo docs). SMS is simulated, the processor is the sandbox, disputes are decided by a person, and the AI only drafts.

Sample staff logins (phone and password): [OWNER: paste from `.secrets/judge-access.md`]. The phones are listed in `docs/devpost-testing.md`; the deployed apps' passwords stay in the private field. The text message is simulated: a verification code appears in the member's in-app Inbox.

## Additional details (form section)

**Submitter Country of Residence:** Nigeria

**Category:** Skeleton Crew

**Public GitHub repo URL:** https://github.com/captjay98/warden-kobo. MIT `LICENSE` at the root, `.kiro/` at the root and not git-ignored, the three apps in three folders: `waybill-safe/`, `input-run/` and `mai-gida/` (MaiGida is not deployed).

**Working demo URL:** https://dxbgjfmwujnbl.cloudfront.net (WaybillSafe). InputRun: https://d3862plf5z5uoi.cloudfront.net (in the testing field too).

**Explain how your project meets the main technology requirement:**

Warden + Kobo was built in Kiro CLI, spec first.
- **Specs:** five specs in `.kiro/specs/` (the main one, R1 to R29; the heist; the edge landing; per-deal deadlines; MaiGida), 242 ticked tasks. A hook refuses a tick until the tests are green on that exact tree.
- **Steering:** eight files in `.kiro/steering/` (product honesty rules, money as integer kobo, neutral roles, the skeleton boundary, UI, tech, structure, MCP).
- **Hooks:** 17 hooks that block bad writes before they land: float money, a decimal money column, an app writing ledger tables, an MCP tool that could approve or pay, a tick without green tests. 170 refused writes are logged (1 Dec).
- **Custom agents:** seven (builder, reviewer, auditor, security auditor, UI QA, deployer, spec keeper), each with its own write limits; the deployer now deploys as a scoped IAM user.
- **Skills and workflows:** four repo skills and three workflows (deliver spec tasks, deploy and verify, and a read-only MaiGida board watcher).
- **MCP:** at build time Laravel Boost, a read-only Postgres role and Playwright; in the product a draft-only MCP server: your AI can draft, only you can approve, only Warden can pay.
- **Property-based tests:** Eris with seeded generators over the ledger, escrow and heist invariants.
- **Powers:** the `warden-kobo` power (five skills). A pre-registered A/B test: without the power Kiro hand-built the package parts in 4 of 5 runs, with it 0 of 5 (one-sided Fisher p = 0.024).

**Disclose any pre-existing code or work you used:**

All code in this repo was written during the Submission Period (first commit 14 Nov 2026). Starting points: the standard Laravel 13 application skeleton for each app, and open-source dependencies installed with Composer and npm at exact versions (Laravel, Livewire, Laravel MCP, Sanctum, Pest, Eris, Playwright, Bref, OSS Serverless). Fonts are self-hosted Barlow, Barlow Condensed, Hanken Grotesk and IBM Plex Mono under the SIL Open Font License. The first landing-page design on 18 Nov was drafted with another CLI (agy, Gemini) and reconciled by Kiro agents; the current landing pages were rebuilt in Kiro on 19 Nov. No other earlier project's code was copied in.

**Which Bonus Prizes are you entering?** [OWNER: confirm] Blog Prize and Social Blitz (once both posts are published), plus Best Ghost of Kiroween Past through the registration question below. Not entering: Startup, Student, Best Kiro Crew App (it needs a separate Kiro Crew repo).

**Social Blitz post URL:** [after posting; the post starts with #KiroweenHackathon26]

**Bonus Blog post URL:** [after publishing; it says it was written for the Kiroween 2026 hackathon]

**Were you registered for Kiroween 2025?** Yes (verified by Devpost against 2025 records)

**Submitter Type:** Individual

**Employee of AWS?** No

**How much did this hackathon help you develop new skills?** Significantly

**How likely are you to use Kiro again?** Very likely

## Field: Bonus prizes (50 words)

- **Bonus Blog Prize:** draft in `docs/blog-post.md`, written during the Submission Period and saying it is for Kiroween 2026. Paste the published URL here once it is posted.
- **Social Blitz:** draft in `docs/social-post.md`, starting with `#KiroweenHackathon26`. Paste the post URL once it is posted.
- **Startup bonus:** not applicable.

## Open items

- The first-person opening line (owner).
- Confirm the bonus prizes (owner).
- Refresh, publish and paste the blog and social post URLs (both drafts predate the heist and landing v2).
- Paste the judge access code and staff logins into the private testing field only.
- 15.4 (public repository) and 15.5 (demo video) are done by Jamal himself and are still open. MaiGida's deploy (M4.3) is deferred until after the hackathon.
- Decide whether MaiGida counts in the entry text, since judges cannot open it; the sections above describe it as local only.

## Verified on 21 and 25 Nov 2026, and 1 Dec 2026 for MaiGida (internal note, do not paste)

- 1 Dec 2026, read from the repo: `tasks.md` tick counts are main 179 (2 open: 15.4, 15.5), heist 16, edge landing 11, deal deadlines 14, MaiGida 22 (1 open: M4.3), 242 in all. `blocks.jsonl` holds 170 lines. `.kiro/hooks/logs` now tracks only the two live-session transcripts. `php .kiro/hooks/tests/run.php` reports 2 failures, both `build-state ... kiro-cli session` checks that need `ps`.
- MaiGida facts above come from `docs/ui/flutter-web/rebuild/` (`fix-10-server.md`, `fix-10-flutter.md`, `photos-thread-release-flutter.md`, `deploy-blockers.md`, `compare-round-8.md`, `compare-round-9.md`, `post-hackathon-cleanups.md`) and were checked against `mai-gida/config/escrow.php`, `mai-gida/config/mai-gida.php` and `mai-gida/mobile/lib/core/config/app_config.dart`. The MaiGida Pest and Flutter figures were not re-run on 1 Dec.
- Tests, re-run on private databases on 25 Nov (current tree, before commit 576ada2): package 1,044 passed, WaybillSafe 363 passed (1 skipped), InputRun 381 passed (1 skipped), total 1,788 Pest tests, hook suite green. (21 Nov: 1,042 / 363 / 381. 20 Nov at 85cc708: 1,003, 308, 343.)
- Local Playwright, 25 Nov: 123 tests. First full run 119 passed, 4 failed (one real regression, a clipped line in the WaybillSafe console from the dispatch-proof status line, fixed; three timeouts that passed on re-run). Second full run after the fix: 122 passed, 1 timeout (`members-waybill-safe`) that passed alone in 21 s; the timeouts appeared while composer suites ran alongside. (21 Nov: 114 of 114, one run.)
- Live checks (`e2e/live/`), 21 Nov, second of two runs in a row per app: WaybillSafe 12 passed, 0 failed, 9 skipped; InputRun 11 passed, 0 failed, 10 skipped (skips are the other app's specs and the opt-in ones: judge sign-up, the three sweep phases, the no-AI check). Both runs per app made 0 judge and 0 member sign-up POSTs (request logging); the checks sign in as fixed judges and members and make a new deal each run. Earlier runs the same day failed on spec bugs with reused accounts (fixed) and on the waking checks when both apps ran at once; the passing pairs ran one app at a time. Judge cap: 200 judge accounts per app.
- Judge sign-up with the access code, live, both apps: sign-up 6.1 s and 6.6 s, console with the sample deal, Break It duplicate webhook "Stolen: ₦0 of ₦155,000" and "₦0 of ₦187,000", sign-out and sign-in again. Judges have no sign-out button (sign-out is a POST).
- First database action after idle, live: WaybillSafe sign-in after about 10 idle minutes 17.1 s and 18.4 s (18 to 19.5 s to the console), next page 0.8 s; InputRun right after on the woken cluster 2.5 s. The sign-in and sign-up forms now show a waking-up line after 1.5 s (added 20 Nov). Aurora's 0 ACU state was inferred, not read (the scoped deploy user cannot read CloudWatch).
- Live counters read from `/wk/heist-total` on 25 Nov: WaybillSafe 19 tried, ₦0 stolen; InputRun 14 tried, ₦0 stolen. Hostile MCP Agent on live InputRun, 25 Nov: naive attacker wallet ₦374,000, Warden + Kobo ₦0 (WaybillSafe: ₦310,000 and ₦0). The judge cap of 200 is set in the deploy config; it could not be observed from outside.
- 220 ticked task lines (179 + 16 + 11 + 14) on 25 Nov, before the MaiGida spec was counted; only 15.4 and 15.5 were open then. The 1 Dec count is the first bullet of this note.
- IAM: `warden-kobo-deployer` exists with the `warden-kobo-deployer` policy and one active key; that user itself is refused `iam:GetUser`, as scoped.
- Blog and social posts: drafts, not published. The social draft starts with `#KiroweenHackathon26`; the blog says Kiroween 2026. Both predate the heist and landing v2 and need a refresh.
- Kiro IDE: no IDE workspace has opened this repo; all work was in Kiro CLI.
- Rules page (kiroween.devpost.com/rules): blog must mention Kiroween 2026 and be published in the Submission Period; Ghost of Kiroween Past is verified against 2025 registration; Best Kiro Crew App needs a separate Kiro Crew repo. Devpost lists no per-field word limits.
- First commit 14 Nov 2026, inside the Submission Period.
- Still the owner's: the first-person opening line.
