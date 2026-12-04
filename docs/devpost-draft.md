# Devpost submission: Warden + Kobo

Paste-ready. Updated 3 Dec 2026 (branch `build`). Every figure below is tied to a real run or file in the repository (`docs/kiro-writeup.md`, `docs/devlog.md`). Access codes, tokens, and staff passwords are never written in this file.

## Field: Project name (3 words)

Warden + Kobo

## Field: Elevator pitch (25 words / 160 chars)

One Laravel escrow skeleton where money only moves on proof — powering three apps born from real Nigerian trust headaches: WaybillSafe, InputRun, and MaiGida.

## Field: Category (38 words)

Skeleton Crew. One shared Laravel package (`packages/warden-kobo/`) and three independent apps built on it: WaybillSafe, InputRun and MaiGida (rent-handover escrow with a Flutter client), all three live on AWS. No app imports, links to, or names another.

## Field: About the project (~930 words)

### Inspiration

I am Jamal Ibrahim Umar, a developer in Nigeria. Three real trust crises in one year of my life led straight to this repo:

1. **Buying an Xbox from Lagos to Kaduna.** I wanted a console from a stranger in Lagos, hundreds of kilometres away. He wanted payment first; I wanted proof it wasn't a brick in a carton. I had to scramble to find a friend in Lagos to go check it before a motor-park driver would carry it north. That became **WaybillSafe**.
2. **Sourcing feed for my startup.** My agritech startup needed farm inputs from distant mills we couldn't visit in person — and I wanted an AI agent to hunt quotes and draft orders without ever being tricked by a prompt injection into paying the wrong supplier or amount. That became **InputRun**.
3. **House-hunting after getting married.** Looking for a home in Nigeria meant dealing firsthand with inflated agency and inspection fees, unverified landlords, and being asked for a full year's rent upfront before even holding working keys. That became **MaiGida**.

Every single time, the failure mode was identical: **money moving on trust instead of proof**, and teams rebuilding the same ledger, approval, and dispute plumbing from scratch — and getting it wrong. So I built the skeleton once.

### What it does

Warden + Kobo is one neutral Laravel package (`packages/warden-kobo/`) built around three core parts — and a hard wall between drafting and paying (agents can quote and draft over MCP, never approve or move kobo):
- **Kobo** — an integer-kobo (`*_minor` bigint, never a float), append-only double-entry ledger with holds, atomic N-way splits, refunds, and idempotency keys.
- **Warden** — an approval gate that hashes the exact draft payload on approval and re-verifies the hash, payout accounts, and live conditions at commit time. Any tamper throws `WardenTamperException`, writes zero ledger rows, and opens a dispute.
- **Escrow** — an 18-row deal state machine with per-deal delivery windows, hashed 4-digit Release/Reject codes (15-minute lock after 5 wrong tries), automatic sweeps, and a human dispute resolver.

| Skeleton capability | **WaybillSafe** (Live) | **InputRun** (Live) | **MaiGida** (Live) |
| :--- | :--- | :--- | :--- |
| **Real-world problem** | Buying from strangers via WhatsApp + motor-park waybill | AI agent buying farm feed from distant mills | Annual rent handover with agent & landlord |
| **Who drafts → approves** | Vendor → Buyer | AI Buying Agent → Farmer | Agent/Tenant → Tenant (after landlord account lock) |
| **Atomic split / refund** | Vendor + Driver (₦5k) + 1.5% fee; reject pays driver, refunds buyer on return | Feed mill + Driver (₦5k), 0% fee | Landlord + capped agent fee (state rule packs); **Row 18 reject refunds 100% to tenant, ₦0 to agent** |
| **Client & MCP** | Blade/Livewire + `/mcp/waybill-safe` | Blade/Livewire + Bedrock Nova 2 Lite + `/mcp/input-run` | Laravel API + **23-screen Flutter app (web & Android)** + `/mcp/mai-gida` |

### Try to rob it (The Heist & Hostile MCP Agent)

All three live apps include **Try to Rob It (The Heist)** right inside the sandbox console. You play the thief against a funded vault and a deliberately naive wallet holding the exact same kobo — firing a duplicate signed webhook, a parallel double-release, a post-approval price edit, a swapped payout account, brute-forced codes, clock manipulation, and a **Hostile MCP Agent** that connects over real HTTP JSON-RPC to try approving, smuggling a `payout_account` field, and swapping the payee.

- On the live **InputRun** drawer (25 Nov), the naive attacker walked away with **₦374,000**; Warden + Kobo paid **₦0**.
- Live `/wk/heist-total` counters (25 Nov): **WaybillSafe** 19 tried, **₦0 stolen**; **InputRun** 14 tried, **₦0 stolen**.
- Every app also includes a **Time Machine** (+24h / +48h / +72h per isolated workspace), **Connect your own AI** (one-time bearer token for Kiro, Claude Code, or any MCP client), and the shared **`/ops` control panel** (`WardenKobo\Ops`) reachable in one click from `/console`.

### How I built it

PHP 8.4, Laravel 13, Livewire 4, PostgreSQL 17.5 (real `SELECT ... FOR UPDATE` concurrency tests, never SQLite), Pest 4 + Eris property testing, Laravel MCP + Sanctum, and Flutter 3.50.1 (for MaiGida). All three apps run on AWS Lambda (Bref) behind CloudFront on a single auto-pausing Aurora Serverless v2 cluster (`us-east-1`).

### Key challenges & fixes

- **17.5 s cold landing page → ~0.9 s:** Aurora auto-pause slowed the first page load. Fixed by edge-caching guest landings on CloudFront, moving guest sessions to cookies, and adding a non-blocking `/health/warm` call while visitors read.
- **Over-explained demo landings → real product pages:** Cut WaybillSafe and InputRun landings from ~1,800–2,100 words down to ~794–927 words, putting the product first and judges into one clean sandbox entry + Heist.
- **Zero-trust MCP boundary:** Enforced draft-only AI across three independent layers: a Kiro PreToolUse hook, a PHP-Parser AST architecture test (with mutation proof), and a registered-tools allowlist test.
- **Scoped AWS IAM deployer:** Replaced initial root deploys with a least-privilege `warden-kobo-deployer` IAM user scoped strictly to `warden-kobo-*` in `us-east-1` plus AWS Budgets ($10 Bedrock / $25 account).

### Accomplishments

- **5 Kiro specs, 245 ticked tasks** (`181` main, `16` heist, `11` edge landing, `14` deal deadlines, `23` MaiGida), guarded by `tick-gate`.
- **2,700+ automated tests across the monorepo:** `2,188` Pest tests (`1,109` package, `368` WaybillSafe, `387` InputRun, `324` MaiGida; 3 Dec), `473` Flutter widget tests (1 Dec), and `123` local Playwright E2E checks.
- **Shared ops control panel, live in all three apps:** `/ops` (`WardenKobo\Ops`) gives staff and judges six sections (Overview with a live ledger integrity card, Escrows, Ledger with CSV export, Warden, People, System). Each app plugs in one tab without touching core code. Plain members and Bearer/MCP tokens get 403.
- **Pre-registered Kiro Power A/B test (`p = 0.024`):** Without `powers/warden-kobo/`, Kiro hand-built `new Warden/Escrow(...)` in **4 of 5** runs; with the power, **0 of 5** (one-sided Fisher exact).

### Honest limits

- **Sandbox money only:** Runs on a deterministic Sandbox Processor Driver (no live Paystack). Holding customer funds in production requires a **CBN-licensed escrow or trustee partner**.
- **Simulated SMS & sample catalog:** Verification codes and invites land in an in-app Inbox (no live SMS); InputRun's feed mills and prices are a clearly labelled **Sample Feed Mill Catalog**.
- **Human dispute resolution:** Code never decides a dispute; a human resolver allocates the held kobo.
- **Code length & approval auth:** 4-digit hashed codes (locked 15 min after 5 wrong tries) are thin for production; live deployments would pair longer codes with buyer payment authentication.
- **MaiGida scope:** Live on AWS since 2 Dec 2026 (Laravel API + 23-screen Flutter web/Android client, listing photos, dispute thread with PDF/photo/video attachments). The iOS build has run only in the simulator against the live API; Android has not been checked against it.

## Field: How I used Kiro (~620 words)

Built end-to-end in **Kiro CLI**, spec-first. Every number below is verifiable in `docs/kiro-writeup.md`, `docs/kiro-usage-tracker.md`, and the committed hook transcripts `.kiro/hooks/logs/live-session-*.txt` (the raw `blocks.jsonl` log is local and not committed).

- **Specs (`.kiro/specs/`):** Five specs (`warden-kobo` R1–R29, `heist`, `edge-landing`, `deal-deadlines`, `mai-gida` MG-R1–MG-R13) with **245 ticked tasks**. The `tick-gate` hook refuses any task tick unless tests passed on that exact git tree.
- **Steering (`.kiro/steering/`):** Eight files across always-on (`product`, `tech`, `structure`, `boundary`), file-match (`money`, `roles`, `ui`), and auto (`mcp`). `money.md` enforced integer `*_minor` kobo across every table and service.
- **17 Blocking Hooks (`.kiro/hooks/`):** Eight fail-closed PreToolUse guards (`no-float-money`, `skeleton-boundary`, `migration-check`, `mcp-draft-only`, `package-vocabulary`, `protect-kiro`, `guard-shell`, `tick-gate`) plus Stop, SessionStart, and file/task hooks. **`blocks.jsonl` logs 170 refused writes** (1 Dec) — including blocking a `decimal()` money column and an InputRun MCP tool field that would have let an AI agent set prices. Rule: fix the code, never weaken the hook.
- **7 Custom Agents, 4 Repo Skills, 3 Workflows:** Dedicated `builder`, read-only `reviewer`, `auditor`, `security-auditor`, `ui-qa`, `deployer`, and `spec-keeper` agents. A live probe caught a read-only agent writing via shell redirect; extending the deny list closed it.
- **MCP (Build-time + Product):** Build-time MCP (`laravel-boost`, read-only Postgres `wk_mcp`, `playwright`, and `warden` stdio). Product MCP keeps AI strictly draft-only (agents can quote and draft, never approve or move kobo) via hook + AST scan + tool allowlist + live Hostile Agent tests.
- **Property-Based Tests (Eris 1.3.0):** Seeded generators (`WK_SEED`) asserting ledger conservation, idempotency, and tamper refusal across random sequences — property `HP5` (seed `1808064821`) caught a real renamed-key bug in the payout planner.
- **Kiro Power (`powers/warden-kobo/`, 5 skills) & Pre-Registered A/B Test:** Tested on a yearly-rent task (5 runs per condition, counters locked before run 1): Kiro hand-built payment primitives in **4/5 runs without the power** vs. **0/5 with it** (one-sided Fisher `p = 0.024`; small sample, one prompt, 101.43 credits).
- **Honest disclosure (not done in Kiro):** Early shell writes bypassed write hooks (caught by Pest arch tests). The first landing draft (18 Nov) was prototyped in another CLI and reconciled by Kiro; MaiGida's bulk domain/screen lanes ran via a Hermes worker board on Azure and were reviewed, tested, and merged in Kiro.

## Field: Built with (31 words)

PHP, Laravel, Livewire, PostgreSQL, Pest, Eris, Laravel MCP, Laravel Sanctum, Flutter, Dart, Playwright, AWS Lambda, Amazon Aurora Serverless, Amazon CloudFront, Amazon S3, Amazon SQS, Amazon Bedrock, Bref, Serverless Framework (osls), Kiro

## Field: Try it out links

- WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
- InputRun: https://d3862plf5z5uoi.cloudfront.net
- MaiGida: https://d1ss7755fxbn4f.cloudfront.net/app/

## Field: Video demo link

[Paste YouTube URL here — under 3 minutes]

## Field: GitHub repository URL

https://github.com/captjay98/warden-kobo (MIT `LICENSE` at root, `.kiro/` committed)

## Field: Testing instructions or credentials (private, judges only)

All three live apps are on AWS (`us-east-1`). Full guide: `docs/devpost-testing.md`.

- **WaybillSafe:** https://dxbgjfmwujnbl.cloudfront.net
- **InputRun:** https://d3862plf5z5uoi.cloudfront.net
- **MaiGida:** https://d1ss7755fxbn4f.cloudfront.net/app/ (Flutter app, use the trailing slash). New here? Open https://d1ss7755fxbn4f.cloudfront.net/app/#/auth/sign-up, or press "New here? Create an account" on the Sign In screen.
- **Judge access code (WaybillSafe & InputRun):** `[OWNER: paste from .secrets/judge-access.md]`
- **MaiGida needs no access code:** sign up in `/app/` with any name, any Nigerian phone number and a password. The verification code lands in the in-app Inbox (the SMS is simulated).
- **MaiGida judge console and `/ops`:** https://d1ss7755fxbn4f.cloudfront.net/console, with the code `[OWNER: paste from .secrets/mai-gida-secrets.txt]`. It opens on your own funded sample hold; the role screens are in `/app/`.
- **Sample staff logins:** `[OWNER: paste from .secrets/judge-access.md and .secrets/mai-gida-secrets.txt]`
- Access open through **30 Jan 2027 00:00 UTC** (up to 200 judge accounts per app). Guest landing loads in ~1 s; first DB action after idle takes ~17–19 s while Aurora wakes (shown on screen).

**5-minute judge tour:**
1. Open either URL → **Judges: try the sandbox** → enter access code, name, and password.
2. Walk the seeded deal across role tabs (approve → dispatch → arrive → reveal Release Code → enter code).
3. Open **Try to Rob It (Break It)** and fire the attacks + **Hostile MCP Agent** — watch the naive wallet bleed while Warden + Kobo stays at **₦0 stolen**.
4. Use **Time Machine** (+24h / +48h / +72h) to trigger an automatic deadline sweep.
5. *(Optional)* Open **Connect your own AI**, mint a bearer token, and test draft-only MCP from Kiro or Claude Code.
6. Press **Ops panel** on the console to open `/ops` for your workspace: the ledger integrity card (BALANCED or DRIFT), the escrow timeline, the ledger tape and CSV export, the Warden inspector, and the app's own tab.

*(MaiGida is live at https://d1ss7755fxbn4f.cloudfront.net/app/: sign up with any Nigerian phone number; the verification code arrives in the in-app Inbox. `docs/devpost-testing.md` has the details.)*

## Additional details (form section)

- **Submitter Country of Residence:** Nigeria
- **Category:** Skeleton Crew
- **Public GitHub repo URL:** https://github.com/captjay98/warden-kobo
- **Working demo URL:** https://dxbgjfmwujnbl.cloudfront.net
- **Pre-existing code disclosure:** All code was written during the Submission Period (first commit 14 Nov 2026) on top of standard Laravel 13 / Flutter 3.50.1 scaffolds and pinned open-source Composer/npm/pub dependencies, plus self-hosted SIL OFL fonts (Barlow, Barlow Condensed, Hanken Grotesk, IBM Plex Mono, JetBrains Mono). No earlier project code was copied in.
- **Bonus Prizes:** Blog Prize (`docs/blog-post.md`), Social Blitz (`docs/social-post.md`), Best Ghost of Kiroween Past (registered for Kiroween 2025: Yes).
- **Submitter Type:** Individual · **AWS Employee:** No · **New skills:** Significantly · **Use Kiro again:** Very likely
