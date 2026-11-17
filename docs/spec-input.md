# Spec-builder input: Warden + Kobo

Paste everything below the line into the spec builder. Spec type: **feature**.
It writes `requirements.md`, `design.md` and `tasks.md` under `.kiro/specs/`.

---

New public GitHub repo `warden-kobo` (MIT), Kiroween 2026 Skeleton Crew entry. All code is
new (written after 30 Oct 2026). Write the spec for the whole entry: one shared Laravel
package plus two separate Laravel apps built on it.

## Goal
A Laravel skeleton for "money that moves only when the exact approved thing happens":
- Kobo: a double-entry integer ledger with holds, atomic multi-party splits and refunds.
- Warden: draft -> approve the exact payload hash -> re-check at commit time.
- Escrow: a deal state machine with deadlines, release/reject codes and a human resolver.

Two distinct apps prove the skeleton: WaybillSafe (WhatsApp vendor -> motor-park driver ->
buyer escrow) and InputRun (an AI agent buys farm inputs; the farmer approves the exact order).

## Repo layout
Rule: "Your repo must contain 2 separate repo folders for the 2 separate applications."

```
warden-kobo/
  .kiro/                  specs, steering, hooks, custom agents, MCP config
  LICENSE                 MIT
  README.md               architecture, honesty notes (see below)
  packages/warden-kobo/   the shared package (namespace WardenKobo\), Composer path repo
  waybill-safe/           App 1 (standalone Laravel app, requires the package)
  input-run/              App 2 (standalone Laravel app, requires the package)
```

(Superseded 19 Nov 2026 by the owner: the apps are independent entries and do not link to or name each other.)

## Stack
Laravel 12, PHP 8.4, PostgreSQL (row locks with `SELECT ... FOR UPDATE` are part of the
concurrency proof, so not SQLite), Pest. Livewire for UI (default; change only with reason).
Property tests: a PHP property-testing library (e.g. giorgiosironi/eris) or seeded
generators in Pest; pin exact versions.

## Package: neutral roles only
proposer, approver, buyer, seller, carrier, origin, destination, resolver. No app words
(vendor, park, feed mill) inside `packages/`. Each app maps roles to labels in its own config:

| role        | waybill-safe              | input-run            |
|-------------|---------------------------|----------------------|
| proposer    | WhatsApp Vendor           | AI Buying Agent      |
| approver    | Buyer                     | Farmer               |
| seller      | WhatsApp Vendor           | Feed Mill            |
| carrier     | Motor Park Driver         | Haulage Truck Driver |
| origin      | Origin Motor Park         | Feed Mill Depot      |
| destination | Destination Motor Park    | Farm Gate            |
| resolver    | Platform Dispute Resolver | Platform Arbiter     |

## Kobo (ledger)
- All money is integer minor units (bigInteger, kobo). No float/double/decimal anywhere.
- Double-entry: every posting writes balanced debit/credit rows; append-only, never edited.
  Reversals and refunds are new postings.
- Holds: place, capture (split), release, freeze, refund. `available + held == total`.
- Atomic N-way split: one DB transaction; all legs or none.
- Every operation carries an idempotency key; a repeat returns the original result and
  writes nothing.
- Fees are per-app config (waybill-safe: 1.5% of item price; input-run: 0).

## Warden (approval gate)
- A draft stores a canonical JSON payload (amounts, parties, payout accounts, terms) and its
  SHA-256 hash.
- The approver approves a specific hash. Approval and funding (Kobo hold) are one atomic step.
- `Warden::execute()` recomputes the hash at commit time and re-checks live conditions (hold
  active, not expired/disputed, payout recipients unchanged; input-run also checks budget cap
  and supplier allowlist). Any mismatch throws `WardenTamperException` and writes zero
  ledger rows.
- Apps never write ledger tables directly; all money movement goes through `Warden::execute()`.
- Drafts expire after 24h unapproved.

## Escrow state machine (shared; every state has an exit)
Money example (waybill-safe): buyer funds 155,000 = item 150,000 + carrier fee 5,000.
Release split: seller 147,750 + carrier 5,000 + platform fee 2,250.

```
drafted
  -> funded                 approver approves exact hash; hold placed
  -> cancelled              rejected, or 24h with no approval
funded  [24h dispatch clock]
  -> dispatched             seller logs dispatch proof (waybill ticket photo + sealed parcel + carrier phone)
  -> cancelled_refunded     buyer cancels before dispatch: 100% refund
  -> expired_refunded       24h, no dispatch: 100% refund
dispatched  [72h transit clock]   (buyer can no longer cancel)
  -> arrived                carrier logs arrival at destination; arrival SMS queued
  -> disputed_pending_resolution   72h, no arrival; carrier NOT paid automatically
arrived  [48h pickup clock, starts at sms_delivered_at -- an event, not a state]
  -> completed_released     buyer gives Release Code; carrier enters it; full split
  -> completed_auto_released 48h after sms_delivered_at, no code, no dispute; full split;
                            UI states the uncollected parcel stays at destination at buyer's risk
  -> rejected_in_return_transit    buyer gives Reject Code at inspection; carrier's 5,000
                            outbound fee paid now; 150,000 item hold frozen
  -> disputed_pending_resolution   buyer opens dispute; carrier's 5,000 outbound fee paid at
                            that moment, because delivery happened
rejected_in_return_transit  [72h return clock]
  -> return_at_origin       origin or carrier logs the parcel back at origin
  -> completed_not_returned 72h, never back at origin: 147,750 seller + 2,250 fee
                            (buyer or carrier kept the goods)
return_at_origin  [48h seller collection clock]
  -> completed_returned_refunded   seller confirms, or 48h with no contest:
                            5,000 return fee to carrier + 145,000 refund to buyer
  -> disputed_pending_resolution   seller contests within 48h
disputed_pending_resolution  (all clocks stop; only the resolver acts)
  -> resolved               resolver enters an integer kobo amount per party (buyer, seller,
                            carrier, platform). Refused unless the amounts sum EXACTLY to the
                            remaining hold. No percentages.
```

Release and Reject codes: 4-digit, single-use, sent to the buyer only, hashed at rest,
entered by the carrier, rate-limited with lockout.

Return-fee rule (state it verbatim in README and UI): "To keep deal creation frictionless
(no upfront deposit from the seller), the ₦5,000 return haulage fee on a rejected parcel is
taken from the ₦150,000 item hold (₦145,000 refunded to the buyer, ₦5,000 to the carrier on
return to origin). In production with vetted merchants, sellers would lock a ₦5,000 return
bond at deal creation so the buyer gets the full ₦150,000 back."

input-run uses the same machine: hold 187,000 = feed mill 182,000 + haulage 5,000, fee 0;
on reject the refund is 177,000.

## Clock and deadlines
A package `Clock` interface; deadlines are stored timestamps swept by a scheduled job. The
judge Time Machine shifts the clock offset for the judge's own demo workspace only.

## Property tests (required, in `packages/warden-kobo/tests/Property`)
1. Conservation: for any random sequence of fund/dispatch/arrive/release/reject/return/
   expire/dispute/resolve/cancel, debits == credits, available + held == total, and every
   deal that reaches a terminal state has hold == 0 (the money always ends somewhere).
2. Idempotency: any operation repeated N times with the same key == the same ledger state
   as once.
3. Tamper: mutating any byte of an approved payload -> `WardenTamperException` and zero rows.
4. Resolver: any allocation not summing exactly to the remaining hold is refused.
5. Concurrency: two simultaneous releases (or release + reject) produce exactly one outcome
   (Postgres row locks; run against real Postgres).

## Kiro hooks (PreToolUse, blocking)
- no-float-money: blocks float/double/decimal for money columns or money properties.
- skeleton-boundary: blocks app code that writes ledger tables, bypasses `Warden::execute()`,
  re-implements ledger/gate/state logic, or imports the other app.
- migration-check: money columns are bigInteger `*_minor`; codes stored hashed.

Plus steering docs, a spec per part, and a small read-only MCP server exposing a deal's
state + ledger tape to the agent.

## App 1: waybill-safe
Vendor creates a deal link (item, price, carrier fee, origin/destination park) to drop into
WhatsApp. Buyer approves and funds. Vendor uploads dispatch proof (labelled "Dispatch proof:
shows the parcel entered transit, not what is inside"). Driver logs arrival; buyer inspects,
then gives the Release or Reject Code.

## App 2: input-run
Farmer types a request ("10 bags of layer feed under ₦190,000"). The AI agent searches a
catalog labelled "Sample Feed Mill Catalog" and drafts a purchase order via Warden. The
farmer approves the exact draft; same hold/deliver/release/reject flow at the farm gate.
Prompt-injection attempts to change supplier, price or payout account after approval must
fail at `Warden::execute()`. Per-workspace rate limit on AI calls; if no AI key is
configured, the app says so plainly and offers no fake agent output.

## Judge console (both apps, one screen at 1366x768)
- Each judge gets an isolated demo workspace (own deals, own clock); judges never see or
  affect each other.
- Left: the role view. Role switcher: Buyer | Seller | Carrier | Origin | Resolver (app labels).
- Right: live ledger tape, Warden approval inspector (draft payload + hash), deal state with
  deadlines.
- Simulated SMS inbox drawer (records `sms_delivered_at`). No real SMS.
- Time Machine: +24h, +48h, +72h.
- "Break It" drawer: runs a real `NaiveWalletService` (plain `UPDATE balance = balance - ?`)
  beside Warden+Kobo, firing duplicate signed sandbox webhooks, a simultaneous double
  release, and post-approval tampering. Every number shown comes from real DB rows.
- Currency toggle labelled "Fixed display rate: ₦1,400 = $1".

## Honesty notes (README + UI footer)
- Runs on a deterministic Sandbox Processor Driver; no live Paystack.
- Paystack Split/Transfers do not provide multi-day escrow on their own; holding customer
  funds in production needs a CBN-licensed escrow or trustee partner. This repo is a ledger
  and approval-gate package, not a deposit holder.
- Disputes are decided by a person (the resolver).

## Out of scope
Partial deliveries, live payment APIs, real SMS/WhatsApp sending, vehicle tracking,
production KYC.

## Deliverables beyond code
A live URL for each app that stays up until at least 30 Jan 2027 00:00 UTC (judging ends 29 Jan 2027 1:00 pm PT), a demo video under 3 minutes, and
the Kiro write-up (specs, hooks, steering, MCP, property tests).
