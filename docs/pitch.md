# Warden + Kobo

**A Laravel starter kit for apps where money must only move when the exact agreed thing
happens.**

Kiroween 2026 · Skeleton Crew · one shared package, two separate apps built on it

## The skeleton

Any app that holds money for other people has the same hard problems:

- money must never appear or vanish, even when a payment notification arrives twice;
- a payment split between several people must happen all at once or not at all;
- what gets paid must be exactly what was approved, even if something changes afterwards;
- money held for a deal must always end up with someone, with a deadline on every step.

Most teams solve these again in every app, and get them wrong in production. Warden + Kobo
solves them once, in one package with three parts:

- **Kobo**, the ledger. Money is kept in whole kobo, never decimals. Every movement is
  recorded on both sides, and records are never edited. It can hold money, split it between
  several people in one step, freeze it and refund it. A retried action never counts twice.
- **Warden**, the approval gate. Someone proposes a deal, and someone else approves *that
  exact deal*. Warden fingerprints it, then checks the fingerprint and the live conditions
  again at the moment money moves. If anything changed, nothing is paid.
- **Escrow**, the deal flow. Deal states with a deadline on each one: release and reject
  codes, automatic refunds and releases when time runs out, and a person who decides real
  disputes. Every state has a way out.

The package uses neutral roles: buyer, seller, carrier, origin, destination and resolver.
Each app names them in its own words.

## Two apps, two very different jobs

### App 1: WaybillSafe, safe buying from strangers on WhatsApp

**The problem:** a buyer in Kaduna wants a ₦150,000 laptop from a vendor in Lagos. Neither
will go first. The buyer fears an empty carton, and the vendor fears a buyer who disappears.
The carton travels with a motor-park driver, who only cares about the ₦5,000 waybill fee.

**How it works:**
1. The vendor sends a WaybillSafe link in the WhatsApp chat. The buyer approves the exact
   deal and pays ₦155,000 into a hold.
2. The vendor hands the carton to a park driver and uploads proof that it was sent.
3. At the destination park, the buyer opens the carton in front of the driver and gives one
   of two codes:
   - **Release:** the vendor gets ₦147,750, the driver ₦5,000 and the platform ₦2,250.
   - **Reject:** the driver is still paid for the trip. The ₦150,000 stays locked until the
     carton is back at the origin park, then the buyer is refunded.

**Why it's different:** the driver is paid either way, so they want the buyer to open the
box. If a buyer keeps the goods and types Reject anyway, the carton never gets back, so the
refund never comes and the vendor is paid.

### App 2: InputRun, an AI agent that buys farm supplies

**The problem:** AI agents are starting to buy things for people. A farmer who lets an agent
buy feed needs to know it pays the supplier and the amount they approved, and not whatever
a malicious message talked it into afterwards.

**How it works:**
1. The farmer types "get me 10 bags of layer feed under ₦190,000".
2. The agent searches a supplier catalog and drafts an order: 10 bags at ₦18,200 plus ₦5,000
   delivery, ₦187,000.
3. The farmer approves that exact order, and the money is held.
4. The truck delivers to the farm gate. The farmer gives the release code, and the feed
   mill and the driver are paid. Damaged or short? The Reject code sends it back, the same
   way as in WaybillSafe.

**Why it's different:** if anything changes after the farmer approves, the payment refuses
to run. That covers a new price, a different supplier, or a bank account swapped in by a
prompt injection.

### Same skeleton, both apps

| Skeleton part | WaybillSafe | InputRun |
|---|---|---|
| Warden: propose, then approve the exact deal | Vendor proposes, buyer approves | AI agent proposes, farmer approves |
| Kobo: hold and split | Vendor, driver, platform | Feed mill, truck driver |
| Escrow: codes, deadlines, resolver | Parcel at a motor park | Feed at a farm gate |

Neither app writes to the ledger itself. Both go through the package, and a Kiro hook blocks
any code that tries otherwise.

## The 30-second moment

Press **Break It** in either app. A naive wallet and Warden + Kobo sit side by side, and both
are hit with a duplicate payment notification, two releases at the same instant, and a price
changed after approval. The naive balance goes wrong. Warden + Kobo stays exact to the kobo.
Every number on screen comes from real database rows.

## Built with Kiro

- Specs for the package and for each app.
- **Property tests:** across thousands of random sequences, money is never created or lost,
  a repeated action changes nothing, and a tampered deal never pays.
- **Blocking hooks:** no decimal money anywhere, and neither app may touch the ledger except
  through Warden.
- Steering docs, plus a small read-only MCP server so the agent can read any deal's ledger.

## Try it

Each app has its own live URL. Each judge gets a private demo with a role switcher (buyer,
seller, driver, park, resolver), an on-screen SMS inbox, and a time machine (+24h, +48h,
+72h). There's nothing to install and no Nigerian phone number needed.

## Honest limits

- Runs on a sandbox payment driver. No real money moves.
- Holding customer funds in production needs a CBN-licensed escrow or trustee partner.
  This is the ledger and approval layer that would sit on top of one.
- A dispatch photo proves the parcel entered transit, not what's inside. Inspection at the
  destination does that.
- On a rejected parcel, the ₦5,000 return trip comes out of the refund (₦145,000 back). In
  production, vendors would lock a small return bond instead.
- InputRun's prices and suppliers are a labelled sample catalog.
