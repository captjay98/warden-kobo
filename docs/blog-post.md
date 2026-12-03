# An Xbox, a Feed Mill, and a Newlywed House Hunt: What 170 Kiro Hook Blocks Taught Me Building a Money Skeleton

*Written for the Kiroween 2026 hackathon (Skeleton Crew). I am Jamal Ibrahim Umar, a developer in Nigeria, and the project is Warden + Kobo.*

Three different trust crises hit me in the same year.

First, I bought an Xbox from a stranger in Lagos and needed it waybilled north to Kaduna. He wanted the money first; I wanted proof it wasn't a brick in a carton — so I ended up scrambling to find someone in Lagos to inspect it before a motor-park driver would carry it. Second, my agritech startup needed farm feed from distant mills we couldn't visit, and I wanted an AI agent to hunt quotes without ever being prompt-injected into paying the wrong account. Third, right after getting married, I went house-hunting in Nigeria and ran straight into inflated agency fees, unverified landlords, and paying a full year's rent upfront before even holding working keys.

Every time, the underlying engineering problem was the same: **money moving on trust instead of proof.** Instead of rebuilding escrow and ledger logic three times — and getting edge cases wrong — I built one shared Laravel skeleton (`packages/warden-kobo/`) and built three independent apps on it: **WaybillSafe** (live), **InputRun** (live), and **MaiGida** (Laravel API + 23-screen Flutter app, live).

## One skeleton, hard wall between drafting and paying

The skeleton has three parts (and over MCP, agents can quote and draft — never approve or move kobo):
- **Kobo:** an integer-kobo (`*_minor` bigint, never a float), append-only double-entry ledger with atomic N-way splits and idempotency keys.
- **Warden:** an approval gate that hashes the exact draft on approval and re-verifies the hash and payout accounts when money moves. Any tamper writes zero ledger rows.
- **Escrow:** an 18-row deal state machine with per-deal deadlines, hashed Release/Reject codes, and a human dispute resolver.

To prove it isn't just slides, both live apps ship **Try to Rob It (The Heist)** and a **Hostile MCP Agent** right inside the sandbox console. You attack a funded vault and a naive wallet side by side — duplicate webhooks, parallel double-releases, post-approval price edits, swapped payout accounts, and a real MCP client trying to approve and smuggle a `payout_account` field. On InputRun's live drawer (25 Nov), the naive attacker walked away with **₦374,000**; Warden + Kobo paid **₦0**. Live counters read **19 tried / ₦0 stolen** on WaybillSafe and **14 tried / ₦0 stolen** on InputRun.

All three apps also inherit one shared **ops control panel** at `/ops` (`WardenKobo\Ops`): a live ledger integrity card that re-verifies every deal, the escrow timeline, the ledger tape with CSV export, the Warden inspector and a manual deadline sweep. Each app adds one tab of its own without touching the core. Judges open it from the console; plain members and Bearer/MCP tokens are refused.

## What Kiro's hooks actually caught

I built the repo spec-first in Kiro CLI across **5 specs (245 ticked tasks)**, **8 steering files**, **7 custom agents**, and **17 hooks**. As of 1 Dec, `.kiro/hooks/logs/blocks.jsonl` logs **170 refused writes** (six deliberate tests; most are `protect-kiro` keeping agents from editing the hooks themselves). Two real catches stood out:

```text
money column 'amount' uses decimal(). Money is a bigInteger named *_minor (kobo).
```

And `mcp-draft-only` blocked an InputRun MCP tool field that would have let an AI agent set a price instead of reading it from the catalog. The rule in `.kiro/steering/boundary.md` was strict: **fix the code, never weaken the hook.** Because shell writes bypass PreToolUse hooks, every rule is backed by a second gate in Pest architecture tests (including an AST scan with a mutation proof).

## Testing my own Kiro Power (with a real p-value)

I packaged the skeleton's rules into a Kiro Power (`powers/warden-kobo/`, 5 skills) and ran a pre-registered A/B test on a yearly-rent prompt (5 runs per condition, counters locked before run 1):

- **Hand-built `new Warden/Escrow(...)` instead of using the skeleton:** **4 of 5** runs without the power vs. **0 of 5** with it (one-sided Fisher exact, `p = 0.024`).

Five runs per condition is small and it was one prompt, so I don't oversell it — but my first un-registered test taught me that a counter written before run 1 beats any post-hoc story.

## What broke along the way

- **A 17.5-second first page:** Aurora Serverless auto-pause stalled the landing page. Caching guest landings on CloudFront and firing a non-blocking `/health/warm` call brought it down to **~0.9 s** (first sign-in after idle still takes ~17–19 s and tells you while Aurora wakes).
- **Over-long landings:** WaybillSafe and InputRun started at 1,752 and 2,103 words explaining the hackathon instead of the product. Rewriting them for real users cut both roughly in half.
- **Root AWS deploys:** I started deploying as root, caught it, and switched to a scoped `warden-kobo-deployer` IAM user with AWS Budgets ($10 Bedrock / $25 account).

## Honest limits & try it live

Everything runs on a deterministic sandbox processor (no live Paystack; production requires a CBN-licensed escrow or trustee partner), SMS is simulated in an in-app inbox.

- **WaybillSafe (live):** https://dxbgjfmwujnbl.cloudfront.net
- **InputRun (live):** https://d3862plf5z5uoi.cloudfront.net
- **MaiGida (live):** https://d1ss7755fxbn4f.cloudfront.net/app/
- **Tests:** 2,188 Pest tests (package 1,109, WaybillSafe 368, InputRun 387, MaiGida 324; 3 Dec) plus 473 Flutter widget tests.
- **Code (MIT, `.kiro/` included):** https://github.com/captjay98/warden-kobo
- **Demo video:** [VIDEO URL]

---

## Owner notes (delete before posting)
- Recount `blocks.jsonl` and `/wk/heist-total` right before publishing; replace `[VIDEO URL]`. Never paste the judge access code or staff passwords.
