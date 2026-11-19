# Devpost draft: Warden + Kobo

Draft for the owner to paste into the Devpost form. Numbers were counted from the files on 19 Nov 2026 and each cites its file. The access code is never written here.

Status labels used below:

- Filming: owner, scheduled.
- Devpost form: owner, scheduled.
- Public repo push: owner, scheduled.

Things marked **not yet** are not done.

## Project title

Warden + Kobo

## Tagline

A Laravel skeleton for money that moves only when the exact approved thing happens.

## Category

Skeleton Crew. The entry is one repository with two folders for the two apps built on the shared skeleton:

- `waybill-safe/` (App 1)
- `input-run/` (App 2)

Both install the same package, `packages/warden-kobo/`, through a Composer path repository. Neither app imports, links to or names the other.

## Description

Any app that holds money for other people has the same hard problems. Money must never appear or vanish, even when a payment notice arrives twice. A split between several people must happen all at once or not at all. What is paid must be exactly what was approved. Held money must always end up with someone, with a deadline on every step.

Warden + Kobo solves these once, in one package with three parts:

- **Kobo**, a double-entry ledger in integer kobo (`*_minor` bigint, never a float). It is append-only and supports holds, atomic N-way splits and refunds. Every posting carries an idempotency key.
- **Warden**, an approval gate. A draft is created, a person approves the exact payload hash, and `Warden::execute()` re-checks the payload, the payout accounts and any live conditions at the moment money moves. A mismatch writes zero ledger rows and sends the deal to dispute.
- **Escrow**, a shared deal state machine with a deadline on every state, a Release Code, a Reject Code and a human resolver.

Two separate apps use it:

- **WaybillSafe:** a buyer, a chat vendor and a motor-park driver. The buyer pays into a hold, and the buyer's codes decide release or reject. The fee is 1.5% of the item price.
- **InputRun:** an AI agent drafts a farm-inputs order from a "Sample Feed Mill Catalog". The farmer approves that exact order. The fee is 0.

Source: `README.md`, `docs/pitch.md`.

## What it does

- **Hold and split.** The buyer pays ₦155,000 into a hold (₦150,000 item plus ₦5,000 driver fee). On release, the vendor, the driver and the platform are paid in one atomic step. On reject, the driver is still paid and the rest waits for the carton's return, then the buyer is refunded.
- **Approve the exact thing.** Change the price or the payee's account after approval and `Warden::execute()` refuses. In the local run of the Break It scenarios, recorded in `docs/demo-script.md` (19 Nov 2026), a naive wallet paid ₦154,000 from an edited price and ₦155,000 to a swapped account. Warden + Kobo paid ₦0 in both cases.
- **Break It.** Each console runs failures on a deliberately naive wallet and on Warden + Kobo side by side: duplicate webhook, double release, price changed, account swapped, and a hostile AI agent. Figures are read back from database rows.
- **Time Machine.** A judge moves their own workspace clock by 24, 48 or 72 hours to watch a deadline fire. Nobody else's clock moves.
- **Real members.** People sign up with a name, a phone number and a password, and see only the deals they are a party to. The text message is simulated: codes and invites land in the in-app Inbox, so the phone check proves nothing about who owns a number.
- **Draft-only MCP.** Each app exposes an MCP server. "Your AI can draft. Only you can approve. Only Warden can pay."

### Honest limits

- Everything runs on a deterministic Sandbox Processor Driver. There is no live Paystack and no real money moves.
- Paystack Split and Transfers do not give multi-day escrow on their own. Holding customer funds in production needs a CBN-licensed escrow or trustee partner. This repository is a ledger and approval-gate package, not a deposit holder.
- Disputes are decided by a person (the resolver in WaybillSafe, the arbiter in InputRun). No code decides a dispute.
- InputRun labels its catalog "Sample Feed Mill Catalog" wherever prices or suppliers appear. The prices and mills are made up.
- Release and Reject Codes are four digits (10,000 values). Five wrong entries lock a deal's code entry for 15 minutes, and codes are stored hashed. A production deployment should use longer codes or the buyer's own payment authentication (`README.md`, Honesty notes).
- In WaybillSafe the buyer's link opens the approval page, so anyone holding the link could press Approve in the sandbox. In InputRun, your AI cannot approve, even with the link.
- A dispatch photo proves the parcel entered transit, not what is inside.

## How we built it

- **Stack** (pinned exactly, `README.md`): PHP 8.4.22, Laravel 13.42.0, Livewire 4.4.8, PostgreSQL 17.5, Pest 4.7.8 on PHPUnit 12.5.33, `giorgiosironi/eris` 1.3.0, `laravel/mcp` 1.2.0, `laravel/sanctum` 4.4.0.
- **Layout.**
  - The package holds the ledger, the gate, the state machine, the Clock, accounts and parties, invites, the inbox, the sweeper, the MCP kit and the shared UI.
  - Each app holds only its role labels, fee, payout resolver, screens, copy and its own MCP tools.
- **Rules that shaped the code.** Money moves only through `Warden::execute()` and `Kobo::run()`. Time comes from the Clock classes only. The package names neutral roles (proposer, approver, buyer, seller, carrier, origin, destination, resolver) and each app labels them in its own `config/roles.php`.
- **Tests.** Concurrency tests use real `SELECT ... FOR UPDATE` on PostgreSQL, never SQLite. Test files counted today under each `tests/` folder: package 114, waybill-safe 44, input-run 47. The last full suite results recorded in the devlog (19 Nov 2026, `docs/devlog.md`, Task E entry) were 908 package, 282 WaybillSafe and 318 InputRun tests green on their own databases. I did not re-run the three suites for this draft; I did re-run the hook checks (below).
- **Deploy.** Each app deploys to AWS Lambda behind its own CloudFront distribution, with Aurora Serverless PostgreSQL, using Bref (`README.md`). Both were deployed on 16 Nov 2026 and redeployed on 19 Nov 2026 (`docs/devlog.md`, Task E entry).
- **Known cold start.** The first request after a quiet spell is slow. The 19 Nov check measured 17.8 s for WaybillSafe, about 13 s of it the database resuming (`docs/devlog.md`). Provisioned concurrency is not enabled.

## Built With

PHP, Laravel, Livewire, PostgreSQL, Pest, Eris (property testing), Laravel MCP, Laravel Sanctum, Playwright, AWS Lambda, Amazon Aurora Serverless, Amazon CloudFront, Amazon S3, Amazon SQS, Amazon Bedrock (InputRun's agent), Bref, Serverless Framework (osls), Kiro.

Sources: `README.md` pinned-versions table and `.kiro/settings/mcp.json`.

## How we used Kiro

Numbers below were counted on 19 Nov 2026. Where a feature was only configured or not seen working, the text says so. The per-feature table is `docs/kiro-usage-tracker.md`.

### Surfaces used

- **Kiro CLI** (`kiro-cli chat`, v3 format). The tracker records 3.3.0 for the first live checks and 3.4.0 for the headless workflow run.
- **Specs, steering, hooks, custom agents, skills, workflows, a power, MCP and Kiro Crew task branches.** Each is covered below.
- Kiro IDE: **not yet** evidenced. I found no file recording an IDE session. The tracker says the task hooks are "kept for the IDE".

### Spec-driven development versus vibe coding

- The spec is `.kiro/specs/warden-kobo/` (`requirements.md`, `design.md`, `tasks.md`) with requirements R1 to R29.
- `tasks.md` has 179 ticked and 2 open task lines (`grep -cE '^\s*- \[x\]'` gives 179, `'^\s*- \[ \]'` gives 2). That is 181 task lines in all.
- The two open tasks are 15.4 (make the repository public) and 15.5 (the demo video). **Not yet** done. They are the "public repo push: owner, scheduled" and "filming: owner, scheduled" items.
- A task is ticked only when tests are green on the exact tree. The `tick-gate` hook enforces it, and its refusal is recorded in `blocks.jsonl` (below).
- Commit subjects carry the check that was run, for example `Ran: package pest 595 passed, waybill-safe pest 132, input-run pest 128, playwright 21 passed` (`docs/kiro-writeup.md`). The counts in that subject were true on the day of that commit.
- Where the spec and the tests disagreed, the devlog records which one we followed. Spec errors found while building are in git history: `git show 86c69fb:docs/spec-issues.md`.
- What vibe coding would have cost, observed in this repo: the spec's R-numbers are cited by hook messages (for example `R12.1` on a decimal money column) and by tasks, so a violation points at a requirement and not at taste.
- **Not claimed:** I did not run a controlled spec-versus-vibe comparison. The only A/B recorded is the power A/B described under Powers.

### Steering

- Eight files in `.kiro/steering/`: `product.md`, `tech.md`, `structure.md`, `boundary.md` (always); `money.md`, `roles.md`, `ui.md` (fileMatch); `mcp.md` (auto).
- The tracker records "seen live" for all three inclusion modes: always listed, fileMatch not loaded until a matching file is touched, and auto offered with its description.
- A rule that changed the output: `money.md` says every amount is an integer `*_minor` bigint. The `no-float-money` hook enforces it, and its first real block was `decimal()` on a deals migration (rule R12.1, `blocks.jsonl`, 15 Nov 2026).

### Hooks

- 17 hook definitions in `.kiro/hooks/*.json`.
- `blocks.jsonl` has 133 refused writes. By hook: `protect-kiro` 87, `guard-shell` 19, `mcp-draft-only` 16, `skeleton-boundary` 5, `migration-check` 2, `no-float-money` 2, `package-vocabulary` 1, `tick-gate` 1. 6 of the 133 are labelled `"context":"deliberate live check"`, which are tests of the hooks themselves and not accidents.
- The majority (87 of 133) are `protect-kiro` refusals of edits to `.kiro/hooks/**`, shell edits of `tasks.md`, or inline interpreter commands that it cannot check. They show the guard working. They are not 87 separate coding mistakes.
- Verbatim, one real block from `blocks.jsonl` (hook `no-float-money`, 15 Nov 2026): `money column 'amount' uses decimal(). Money is a bigInteger named *_minor (kobo).`
- Verbatim, one from the tick gate (`blocks.jsonl`, a deliberate live check on 17 Nov 2026): `no green test run is recorded for this tree. Run php .kiro/hooks/scripts/post-task-verify.php; tick the task only after it passes.`
- `mcp-draft-only` refused 16 writes. The documented example is an InputRun tool field that would let the agent set a price (`docs/kiro-writeup.md`). The fix was to rename the field, not to edit the hook.
- Lifecycle hooks: `stop-gate`, `session-log`, `devlog-auto`, `session-rules`, `build-state`, `red-first-reminder`, `pint-on-save`. `sessions.jsonl` has 300 lines, one per finished agent turn. `docs/devlog.md` has 38 `[auto]` entries and 34 `[live]` entries.
- Hook checks re-run for this draft: `php .kiro/hooks/tests/run.php` printed "All hook checks passed." and `php .kiro/hooks/tests/ready.php` printed `PASS 214 FAIL 0 MANUAL 1 PLANNED 0` and `READY`.
- **Not seen working:** the `pre-task-reminder` and `post-task-verify` task-boundary hooks were not seen firing under headless `/spec run`. The Stop and SessionStart hooks carry the same checks (tracker). `pint-on-save` fires, but a Pint run was not yet observed.
- **Limit:** a write made through the shell skips the write guards. The Pest arch tests are the second gate (tracker, Honest gaps).

### Custom agents

- Seven agents in `.kiro/agents/`: `builder` (the only code writer), `reviewer`, `auditor`, `security-auditor` (read-only lanes), `ui-qa` (writes only shots and notes), `deployer` (owns infra files and deletes nothing), `spec-keeper` (edits spec text only).
- Live probes on 18 Nov 2026: a read-only agent's shell redirect write first succeeded (a gap) and was denied after the deny list was extended. Write refusals were seen for five of the agents outside their lanes (tracker). Under trust-all-tools the allow lists are not whitelists, and here-document writes remain a documented risk.

### Skills and workflows

- Four skills in `.kiro/skills/`: `warden-mcp-tool`, `kiro-writeup`, `submission-checklist`, `browser-qa-matrix`. The first three were listed by the agent in a live session. `browser-qa-matrix` is configured and was **not yet** seen live.
- Two workflows in `.kiro/workflows/`. `deploy-and-verify` completed its first headless run on 17 Nov 2026 (all five steps; tracker). `deliver-spec-tasks` is "configured and ready" (tracker). **Not yet** run.
- A `.kiro/workflow-runs` folder: **not found** in this repo, so I make no claim about stored run records beyond the tracker's text.

### MCP, two ways

- **Build time** (`.kiro/settings/mcp.json`): `laravel-boost`, `postgres-readonly` (through a read-only role), `playwright` and `warden` (a stdio server with `get_deal_state` and `get_ledger_tape`). `McpSettingsTest` fails on any literal credential in that file.
- **The product's MCP:** a tool may read, explain, preview, or create, revise and cancel an open draft. No tool approves, pays, writes a ledger row, writes an escrow event or enters or reveals a code. Three layers enforce it: the `mcp-draft-only` hook on every write, an AST arch test with a mutation proof (`McpDraftOnlyTest.php`), and a registered-tools test.
- **The hostile agent** is a real MCP client that tries to approve and pay, smuggles a `payout_account` field, changes an approved order and swaps the payee's account. It is then pointed at a deliberately naive server. Each step is asserted in `HostileAgentTest.php` in both apps.
- **Not confirmed:** task 14.3 (which includes a hand run of the product's MCP in a real MCP client) is ticked in `tasks.md`, but I found no log or transcript here showing the run inside Kiro itself, so I claim only that the Playwright tests drive the same calls against the real HTTP door (`README.md`).

### Property-based testing

- `giorgiosironi/eris` 1.3.0 under Pest 4.7.8, with seeded generators in `tests/Support/Gen.php`. The seed is printed on failure and set with `WK_SEED`.
- Covered properties: P1 (ledger and escrow invariants after random sequences with clock advances), P2 (the same idempotency key N times writes once), P4 (the resolver's allocation sums to the remaining hold) and P9 (a changed payee is refused). More are listed in the writeup.
- On 16 Nov 2026 the package suite passed with `WK_SEED` set to 1, 424242 and 1999999999 (`docs/kiro-writeup.md`). I did not re-run these for this draft.

### Powers

- `powers/warden-kobo/` is an Agent Plugins power with `plugin.json`, skills (build an app on the skeleton, money rules, add a draft-only MCP tool, deploy to AWS) and an `mcp.json`. It was installed from its local path and activated live, and its skills were listed (tracker, Power row).
- **Not verified live:** its `warden` MCP server showed no tools in the scratch directory, which had no Laravel project.
- Power A/B (17 Nov 2026, six runs): both conditions scored zero on every pre-set rule and all six runs' tests passed. So the test does **not** show that the power prevents violations. The runs without the power hand-built Warden, Escrow and Kobo, and that is a lead, not a result (`docs/kiro-writeup.md`).

### What was not done in Kiro

- Early files were written through the shell and skipped the write hooks (`docs/kiro-writeup.md`).
- The landing page redesign was drafted outside Kiro by the agy CLI, with Kiro agents reconciling tests and layout (tracker, commit 92685d8).
- The demo video, the public push and the Devpost form: **not yet** done (owner, scheduled).

## Testing instructions

Both apps are live on AWS (us-east-1). Full steps are in `docs/devpost-testing.md`.

- WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
- InputRun: https://d3862plf5z5uoi.cloudfront.net
- Access code (the same for both apps): `<judge code: paste from the private field>`
- Access closes 30 Jan 2027 00:00 UTC. Each app takes up to 40 judge accounts.
- The first request after a quiet spell can take up to about 20 seconds while the database wakes. The page says so.

Steps (about 5 minutes):

1. Open an app, choose "Enter the sandbox", enter the access code, a name and a password. Each app needs its own sign-up.
2. You land on the judge console with a private workspace and a seeded sample deal.
3. Walk a deal with the role tabs: create, approve, dispatch, arrive, then the buyer reveals the Release Code and the driver enters it.
4. Time Machine: add 24, 48 or 72 hours and watch a deadline fire.
5. Break It: run each scenario and compare the naive wallet with Warden + Kobo.
6. Optional: **Connect your own AI**, set `WK_MCP_TOKEN`, ask your AI to quote a deal (WaybillSafe) or compare offers (InputRun), and watch **AI activity**.

Sample staff logins (phone and password) go in the private testing field only. The text message is simulated: a verification code appears in the member's in-app Inbox.

## Bonus prizes

### Blog

Draft in `docs/blog-post.md`. It says it was written for Kiroween 2026. **Not yet** published. The owner chooses where, and fills in the URL for the form.

### Social Blitz

Draft in `docs/social-post.md`. It starts with `#KiroweenHackathon26` and shares the favourite thing about Kiro. **Not yet** posted.

### Best Demo

The video script and shot list are in `docs/demo-script.md`. It is a 178 s plan (limit 180 s) that leads with Break It, then WaybillSafe, InputRun, a 20 s Kiro segment and the close. **Filming: owner, scheduled.** There is **not yet** a recorded video. The rehearsal screenshots and results are in `docs/evidence/video-rehearsal/`.

### Startup bonus

Not applicable unless the owner decides.

## Open items

- Filming: owner, scheduled (task 15.5, open in `tasks.md`).
- Devpost form: owner, scheduled.
- Public repo push: owner, scheduled (task 15.4, open in `tasks.md`; checklist in `docs/public-checklist.md`).
- The repository is **not yet** public. The live URLs above are the only public surface today.
- The working tree has uncommitted changes (`git status --short` shows 24 modified and 11 untracked paths on 19 Nov 2026). The numbers above describe the tree as it is, not the last commit.
