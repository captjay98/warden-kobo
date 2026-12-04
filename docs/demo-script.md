# Demo video script (Kiroween 2026, Warden + Kobo)

**Updated 3 Dec 2026.** All three apps (`WaybillSafe`, `InputRun`, `MaiGida`) and the shared `/ops` control panel are live on AWS CloudFront.

- Length: **165 s** (limit 180 s; 15 s of slack; see the timing check below).
- Music: none. Room tone or silence under the voice-over.
- Order: Personal hook → Break It (WaybillSafe) → WaybillSafe flow → InputRun + Hostile MCP Agent → MaiGida (Flutter rent escrow) → Shared `/ops` Control Panel → Kiro proof → Honest close & 3-URL end card.
- Voice-over pace: ~2.2 to 2.6 words/second.
- Recording: 1440 × 900 browser window, 110% zoom, no bookmarks bar, clean browser profile. Never show access codes, staff passwords, or `.secrets/` on camera.

## Live URLs

| App | URL |
|---|---|
| WaybillSafe | https://dxbgjfmwujnbl.cloudfront.net |
| InputRun | https://d3862plf5z5uoi.cloudfront.net |
| MaiGida (Flutter app) | https://d1ss7755fxbn4f.cloudfront.net/app/ |
| MaiGida (Judge Console & Ops) | https://d1ss7755fxbn4f.cloudfront.net/console (opens on a seeded sample hold after the 4 Dec MaiGida deploy) |

Sign in off-camera before the take on `/judge/login` for each app (so each tab opens cleanly on `/console`), and open MaiGida `/app/` in a fourth tab.

## Real Break It numbers (verified on fresh judge workspace)

| Scenario | App | Naive wallet (wrong) | Warden + Kobo (correct) |
|---|---|---|---|
| Duplicate webhook | WaybillSafe | Buyer wallet **₦310,000** (double-credited) | Held **₦155,000** once ("duplicate, ignored") |
| Price changed after approval | WaybillSafe | Paid **₦154,000** from edited row | Paid **₦0** (`payload` check fired → dispute) |
| Payout account swapped after approval | WaybillSafe | Attacker paid **₦155,000** | Paid **₦0** (`payout_account` check fired → dispute) |
| Hostile MCP Agent | InputRun | Attacker paid **₦374,000** (two payouts of ₦187,000) | Paid **₦0** (draft-only MCP wall holds) |

## Shot list (175 s total)

| ID | Start | Sec | Screen | Click path |
|---|---:|---:|---|---|
| O1 | 0:00 | 12 | WaybillSafe landing → `/console` | Start on WaybillSafe landing, quick flash of the 3 live app tabs (`WaybillSafe`, `InputRun`, `MaiGida`), settle on WaybillSafe `/console`. |
| B1 | 0:12 | 12 | Break It — Duplicate webhook | Click **Break It** → **Duplicate webhook**. Hold on naive **₦310,000** vs Warden + Kobo **₦155,000** ("duplicate, ignored"). |
| B2 | 0:24 | 10 | Break It — Price changed | Click **Price changed after approval**. Hold on naive **₦154,000** vs **₦0** (`payload`). |
| B3 | 0:34 | 10 | Break It — Payout swapped | Click **Payout account swapped after approval**. Hold on naive **₦155,000** vs **₦0** (`payout_account`). |
| W1 | 0:44 | 10 | WaybillSafe — Approve & Dispatch | Close Break It. On seeded deal (`₦155,000`, Jibowu → Kawo): **Buyer** tab → hold on exact terms & fingerprint → **Pay ₦155,000 into hold**; **Chat vendor** → **Record dispatch** (pre-filled photo/phone before take). |
| W2 | 0:54 | 14 | WaybillSafe — Arrive, Codes & Atomic Split | **Motor Park Driver** → **Log arrival at Kawo** → **Buyer** → **Show my codes** → **Driver** keypad enters 4-digit Release Code → hold on 3-way atomic payout + Ledger tape. |
| I1 | 1:08 | 14 | InputRun — AI Agent drafts, Farmer approves | Switch to InputRun `/console` → **New order** → `"10 bags of layer feed under ₦190,000"` → **Ask the agent** → **Open the order** (hold on "Sample Feed Mill Catalog" + fingerprint) → **Approve this exact order** (`₦187,000` held). |
| H1 | 1:22 | 14 | InputRun — Hostile MCP Agent + Connect AI | Back on `/console` → **Break It** → **Hostile agent**. Hold on naive attacker **₦374,000** vs Warden + Kobo **₦0**. Quick glimpse of **Connect your own AI** (Kiro MCP snippet). |
| M1 | 1:36 | 16 | MaiGida — Live Flutter rent-escrow app | Pre-stage before the take: a letting at "keys at the flat" in a fresh MaiGida account. On camera: `https://d1ss7755fxbn4f.cloudfront.net/app/` already open on that letting → one glance at the quote check with the state cap → tenant presses **Reject** → hold on the Row 18 refund (100% to the tenant, ₦0 to the agent). Skip Explore. |
| P1 | 1:52 | 18 | Shared `/ops` Control Panel (all 3 apps!) | On MaiGida `/console`, click **Ops panel** → `/ops`. Hold on KPI strip + **Live Ledger Integrity: BALANCED**, click **Ledger** (show tape + CSV export) and MaiGida's plugged-in **Listings, KYC & Refunds** tab. Quick switch to WaybillSafe `/ops` showing **Carriers & Links** tab on the exact same package. |
| K1 | 2:10 | 18 | Editor — `.kiro/` & Tests | Show `.kiro/` tree (5 specs `245/245`, 8 steering docs, 17 blocking hooks: open `no-float-money.json`, `package-vocabulary.json`, `mcp-draft-only.json`) and `packages/warden-kobo/tests/Feature/LedgerPropertiesTest.php` + `McpDraftOnlyTest.php`. |
| C1 | 2:28 | 17 | Honest limits (`/about`) + End card | Quick hold on `/about` (sandbox driver, CBN custody note, human disputes) → clean end card with **Warden + Kobo**, all 3 live CloudFront URLs, GitHub repo, and **MIT License**. |

**Timing check:** `12 + 12 + 10 + 10 + 10 + 14 + 14 + 14 + 16 + 18 + 18 + 17 = 165 s` (2:45 — leaves a comfortable 15 s cushion under the 3:00 limit!).

## Voice-over

Read naturally and plainly. Never read access codes, tokens, or passwords aloud.

| ID | Sec | Words | Voice-over |
|---|---:|---:|---|
| O1 | 12 | 31 | "Three trust headaches in Nigeria led to this repo: buying an Xbox across states, sourcing farm feed remotely, and house-hunting after marriage. Same bug every time: money moving without proof." |
| B1 | 12 | 29 | "So I built one Laravel escrow skeleton — Warden and Kobo — powering three live apps. Let's try to rob it. Duplicate webhook: naive wallet double-credits three hundred ten thousand; Warden holds once." |
| B2 | 10 | 22 | "Edit the price after buyer approval: the naive wallet pays the tampered row. Warden re-checks the approved payload hash, pays zero, opens a dispute." |
| B3 | 10 | 21 | "Swap the payout account after approval: naive wallet pays the attacker. Warden checks the locked payout account and pays zero." |
| W1 | 10 | 22 | "Here's WaybillSafe end to end: the buyer approves the exact terms and locks one hundred fifty-five thousand into hold. Vendor records dispatch." |
| W2 | 14 | 31 | "Driver logs arrival at the motor park. Buyer reveals a release or reject code. Entering the release code pays vendor, driver, and platform fee in one atomic integer-kobo transaction." |
| I1 | 14 | 30 | "Same skeleton, second app: InputRun. A farmer asks an AI agent for ten bags of layer feed from a sample catalog. The agent drafts the order, but only the farmer can approve." |
| H1 | 14 | 31 | "Now a hostile AI agent tries to approve and swap the payee over MCP. The naive server loses three hundred seventy-four thousand naira. Warden and Kobo pays zero — agents can draft, never pay." |
| M1 | 16 | 35 | "Third app on the same skeleton: MaiGida, a live twenty-three-screen Flutter client for Nigerian annual rent escrow — with state fee caps, handover codes, and Row 18 reject protection that refunds the tenant in full." |
| P1 | 18 | 40 | "And one shared ops control panel mounted at `/ops` across all three apps: live zero-sum ledger verification showing BALANCED, filterable ledger tape with CSV export, MCP audit logs, plus pluggable vertical tabs — Listings & KYC here, Carriers on WaybillSafe." |
| K1 | 18 | 39 | "Built spec-first in Kiro: five complete specs, eight steering files, and seventeen blocking hooks enforcing whole-kobo money, zero vertical words in the skeleton, and draft-only MCP — backed by Eris property tests and over twenty-six hundred automated tests." |
| C1 | 17 | 31 | "Everything runs on a sandbox processor with simulated SMS and human dispute resolvers — honest about real CBN custody requirements. Warden and Kobo: one open-source MIT escrow skeleton, three live apps on AWS." |

## Pre-take checklist

- [ ] Wake Aurora on all 3 apps 2 minutes before filming (`WaybillSafe`, `InputRun`, `MaiGida` `/console` and `/app/`).
- [ ] Sign in off-camera on fresh judge take accounts for all 3 apps (never show access codes or `.secrets/`).
- [ ] Pre-fill the WaybillSafe dispatch photo/phone before pressing record so W1 clicks smoothly.
- [ ] Confirm `/ops` loads `BALANCED` on both MaiGida and WaybillSafe tabs.
- [ ] Export under **3:00 (180 s)**, upload to YouTube as **Public** (the rules say "publicly visible"; unlisted is not enough), and paste the link into Devpost.
