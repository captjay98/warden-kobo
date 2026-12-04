# Three Apps, One Rule: How I Used Kiro Specs and Blocking Hooks to Ship a 3-Project Kiroween 2026 Portfolio

Across three completely different domains in Nigeria — **2G voice/USSD farm records**, **escrow payments**, and **1913 Hausa folk-horror night tales** — I kept running into the same problem with AI software: **models are great at drafting, and terrible at being the final authority.**

So for Kiroween 2026, I built all three submissions around one shared architectural rule:

> **An AI may draft, but only a person's verified yes makes it real.**

- In **[Kira](https://kira.livestockai.app)** (*Resurrection* & *Best Startup*): an AI drafts livestock mortality, feed, and sales logs over 1990s 2G USSD, SMS, and voice IVR in English, Hausa, and Pidgin — **nothing writes to the ledger until the farmer explicitly confirms**, and that confirmation is stored as consent proof (`0 of 125` unconsented writes across our multilingual eval).
- In **[Warden + Kobo](https://dxbgjfmwujnbl.cloudfront.net)** (*Skeleton Crew*): one neutral Laravel escrow package powers three live AWS apps — **WaybillSafe** (inter-state motor-park waybills), **InputRun** (AI farm-input sourcing), and **MaiGida** (Nigerian annual rent escrow with a 23-screen Flutter client) — plus one shared extensible `/ops` control panel. AI agents can quote and draft over MCP, **never approve or move a single kobo**.
- In **[Tatsuniya](https://tatsuniya.jamalibrahim.dev)** (*Costume Contest*): 1913–1914 public-domain Hausa night folk-horror tales are brought to life with an interactive dragging oil lamp, eerie WebAudio, and Internet Archive page scans beside every beat — and agent-drafted Hausa text stays explicitly marked as a draft until a native Hausa speaker signs off.

Shipping three live, production-shaped systems in three weeks as a solo developer only worked because I treated **Kiro** not as an autocomplete box, but as a **governed engineering system**.

---

## 1. Specs Before Code (and `tick-gate` Keeping Me Honest)

Every major feature across all three repos started in `.kiro/specs/` with `requirements.md`, `design.md`, and `tasks.md`:
- **Warden + Kobo:** 5 complete specs, **245 / 245** tasks ticked.
- **Tatsuniya:** 10 specs, **237 / 281** tasks ticked.
- **Kira:** 257 tracked `.kiro/` files covering consent drafts, multilingual USSD/voice/SMS, and evals.

The secret wasn't writing specs — it was **enforcing them with `tick-gate`**. In both Warden + Kobo and Tatsuniya, a Kiro `PreToolUse` hook physically blocks any edit that checks off a `[x]` task unless the real test suite passed on that exact git tree. No optimistic checkboxes, no "looks good to me."

---

## 2. Blocking Hooks That Enforce Domain Invariants

AI agents forget subtle domain rules over long sessions. Instead of repeating myself in prompts, I turned hard invariants into fail-closed **Kiro hooks** (with their own unit test suites):

- **`no-float-money` (Warden + Kobo):** Immediately blocks any `float`, `double`, or `decimal()` money column or arithmetic. Every naira across all 3 apps is stored as integer `*_minor` kobo.
- **`package-vocabulary` & `skeleton-boundary` (Warden + Kobo):** Physically blocks vertical words (`driver`, `parcel`, `supplier`, `landlord`, `tenant`, `letting`) from ever entering `packages/warden-kobo/`. That is how one package cleanly powers three completely different apps — and how we mounted a shared `/ops` control panel with pluggable vertical tabs (*Carriers & Links*, *Suppliers & Catalog*, *Listings, KYC & Refunds*) in a single afternoon.
- **`mcp-draft-only` (Warden + Kobo):** Blocks any MCP tool from calling approval or payout execution paths, backed by a PHP-Parser AST test and a live 9-move **Hostile MCP Agent** heist where the naive wallet loses **₦374,000** while Warden + Kobo stays at **₦0 stolen**.
- **`protect-kiro` & owner-only write guards (Tatsuniya):** Logged **163 real refusals** in `.kiro/hooks/logs/blocks.jsonl` (and **170+** in Warden + Kobo), preventing agents from weakening hooks, touching live credentials, or silently overwriting human-reviewed Hausa text.

My rule throughout the hackathon was simple: **when a hook blocks a write, fix the code — never weaken the hook.**

---

## 3. Measuring a Kiro Power With a Pre-Registered A/B Test

Does a Kiro Power actually change agent behavior, or is it just extra markdown? On Warden + Kobo, I built `powers/warden-kobo/` (5 skills) and ran a **pre-registered A/B test** on a fresh yearly-rent task (5 runs without the power, 5 runs with it, scoring rules locked before run 1):

- **Without the power:** Kiro hand-rolled its own payment/escrow primitives in **4 of 5 runs**.
- **With `powers/warden-kobo/`:** **0 of 5 runs** (one-sided Fisher exact **`p = 0.024`**).

---

## 4. Separating Builders From Checkers

In Tatsuniya and Warden + Kobo, I split custom agents into **builders** (running on `auto`) and **read-only checkers/auditors** (reviewers, security auditors, tale auditors). No builder ever ticked its own task. Across the three repos, those gates accumulated:
- **Warden + Kobo:** `2,188` Pest tests (real PostgreSQL `SELECT ... FOR UPDATE` + Eris property-based tests) + `473` Flutter widget tests.
- **Tatsuniya:** `1,950` unit tests + `912` Playwright E2E tests + `1,089` script tests + `1,450/1,450` hook checks.
- **Kira:** `125`-case live multilingual eval on Amazon Nova Pro (`0/125` unconsented writes, `3/3` vet triage escalations).

---

## Try All Three Live

- **Warden + Kobo (*Skeleton Crew*, MIT):** [WaybillSafe](https://dxbgjfmwujnbl.cloudfront.net) · [InputRun](https://d3862plf5z5uoi.cloudfront.net) · [MaiGida](https://d1ss7755fxbn4f.cloudfront.net/app/) · [GitHub](https://github.com/captjay98/warden-kobo)
- **Tatsuniya (*Costume Contest*, MIT):** [Live App](https://tatsuniya.jamalibrahim.dev) · [GitHub](https://github.com/captjay98/tatsuniya)
- **Kira (*Resurrection*, Apache 2.0):** [Live App](https://kira.livestockai.app) · [GitHub](https://github.com/captjay98/kira)

*(All three apps use sandbox/simulated payment or telco drivers and clearly disclose their limits on-screen and in their repos. Built with Kiro for `#KiroweenHackathon26`.)*
