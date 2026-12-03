# Social Blitz post draft

## X post (fits 280 chars with two 23-char URLs)

#KiroweenHackathon26 Buying an Xbox from Lagos, sourcing farm feed & house-hunting after marriage all broke the same way: money moving on trust. Built Warden + Kobo with Kiro — 1 Laravel skeleton, 3 apps. Try to rob it (₦0 stolen): https://dxbgjfmwujnbl.cloudfront.net [VIDEO URL]

## LinkedIn version

#KiroweenHackathon26

Three real trust problems in one year of my life in Nigeria led me to build **Warden + Kobo** for Kiroween 2026:
1. Buying an Xbox from a stranger in Lagos and waybilling it to Kaduna → **WaybillSafe** (live)
2. Sourcing farm inputs from distant mills for my startup without letting an AI get prompt-injected → **InputRun** (live)
3. House-hunting after getting married and running into inflated agent fees and upfront annual rent → **MaiGida** (Laravel API + 23-screen Flutter app, live)

All three run on **one neutral Laravel skeleton** (`packages/warden-kobo/`): an integer-kobo double-entry ledger, an approval gate that hashes the exact deal, and an 18-row escrow state machine. Over MCP, AI agents can quote and draft — never approve or move kobo.

Both live apps include **Try to Rob It (The Heist)** and a **Hostile MCP Agent** that tries to approve, smuggle a payout account, and swap the payee over real HTTP JSON-RPC. On InputRun's live drawer, the naive attacker wallet took **₦374,000**; Warden + Kobo paid **₦0**.

How Kiro built and guarded it:
- **5 specs, 245 ticked tasks** and **17 blocking hooks** (`170` refused writes logged, catching a `decimal()` money column and a price-setting MCP field before they landed)
- **One shared ops panel** at `/ops` in all three apps: live ledger integrity check, escrow timeline, ledger CSV, Warden inspector; each app adds one tab
- **2,188 Pest tests (package 1,109, WaybillSafe 368, InputRun 387, MaiGida 324; 3 Dec) plus 473 Flutter widget tests**
- **Pre-registered Kiro Power A/B test (`p = 0.024`):** Kiro hand-built payment primitives in 4/5 runs without `powers/warden-kobo/` vs. 0/5 with it.

Sandbox money only (no live payments). Try to rob it yourself:
- WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
- InputRun: https://d3862plf5z5uoi.cloudfront.net
- MaiGida: https://d1ss7755fxbn4f.cloudfront.net/app/
- Code (MIT): https://github.com/captjay98/warden-kobo
- Demo video: [VIDEO URL]

---

## Owner notes (delete before posting)
- Must start with `#KiroweenHackathon26`. Replace `[VIDEO URL]` before posting; never paste the judge access code or passwords.
- X post is ~277 chars counting two 23-char t.co URLs — double-check X's counter after pasting.
