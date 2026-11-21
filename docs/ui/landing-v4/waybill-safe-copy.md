# Copy: WaybillSafe landing v4

```
Status: built 21 Nov 2026 from the owner's line-by-line review of v3. Copy in waybill-safe/lang/en/landing.php.
Core rule of v4: market the product to online vendors, buyers and drivers in Nigeria. Judge material lives in one section
near the end (judges) plus the heist as a dare. The sample deal is never stated as a product fact; the one worked
example sits inside the money visual, labelled "Example". No deadline duration is typed in the copy (they are config,
packages/warden-kobo/config/warden-kobo.php `deadlines`, and some trips take longer); the copy says every step has a
deadline and what happens when it passes. The Time Machine's +24h/+48h/+72h buttons are button labels, not deadlines.

Role words come from config/roles.php through RoleLabel (the seller and proposer label is now "Online vendor").
Section ids stay as v3 where the idea stayed (top, promises, how, product, roles, nigeria, safety, rob, judges) and
`money` is new (rule 8 gave the split its own block). Nothing names or links the other app; WhatsApp is not named.

Verified against the code (21 Nov 2026), every claim below:
- Fingerprint: Warden hashes the canonical payload (amounts included) and re-checks it at payout; a mismatch blocks the
  payment and freezes the hold for a person (TransitionTable row 17, WardenTamperException). Change one naira, new hash.
- Cancel before dispatch: event `cancel`, actor buyer, from `funded` only; PayoutPlanner::refundAll pays back item + driver fee.
- No handover in time: `dispatch_expired` -> refundAll. Lost on the road: `transit_expired` -> disputed, a person decides.
  No code given in time: `pickup_expired` -> payAll (vendor, driver, fee). Not collected after a return: `collection_expired`
  -> buyer refunded the item price less the return fee.
- Reject: `reject_parcel` (actor carrier) captures the driver's fee and freezes the item; once logged back at the origin
  park (`return_logged`, actor origin or carrier) and confirmed by the vendor (or the collection deadline), the driver gets the
  return fee and the buyer the item price less it.
- Codes: CodeIssuer stores an HMAC with a per-code salt; CodeReveal sends the plaintext once in a browser event; after that
  only "Get new codes", which revokes the old pair. Codes exist only while the deal is `arrived`.
- The driver enters the code: events `release` and `reject_parcel` have the carrier as the only actor (deals.code).
  Five wrong tries lock entry for 15 minutes (CodeEntry::MAX_FAILURES, LOCK_MINUTES).
- One posting: Kobo::run wraps the split in one DB transaction; the ledger is append-only, so a refund is a new posting.
- Dispatch: deals.dispatch takes a photo of the waybill ticket, "the load is sealed" and the driver's phone (dispatch-proof).
- Driver invite: CreateDeal and DriversPage call CarrierLinks::invite with a phone number; the driver accepts it in the
  in-app inbox. Park staff: owner grants scoped to one park; VisibleDeals shows a park's staff the deals for that park; the
  origin park logs a return; the arrive event is the driver's only. Resolver: ResolverPanel splits the remaining hold in
  naira and the engine refuses a split that does not add up.
- Share link: ShareMessage::text, the deal link and the buyer's three steps, prefilled (not the phone's share sheet: v3 was wrong).
- Parks: config/parks.php, six parks in five cities. MCP: app/Mcp/Tools, eight tools (quote, draft, share, explain, track,
  list, list parks, cancel). Judge console: five tabs (AppServiceProvider::consoleRoles), Time Machine +24h/+48h/+72h,
  SMS inbox, Warden inspector, ledger tape, Fx::LABEL "Fixed display rate: ₦1,400 = $1". Break It: five buttons and three
  forms under More attacks (break-it-drawer.blade.php, wk::heist).

Voice: plain, confident, Nigerian market words (vendor, buyer, motor park, waybill, carton, driver, hold, code). Benefit
first, mechanism second. "You" is the buyer in the hero; the cards name the person they speak to.
Never: a demo amount in a heading or claim, the demo route as the product, a typed deadline, invented customers or figures.
```

```
SECTION 1, hero (#top), one screen. h1, sub-line, two buttons, micro-line. Visual: ONLY the buyer's pay screen on a phone
(hero-phone, the real screen at 390), the tag line on its top edge. No proof strip: the owner found it weird.
```

# The trust layer for Nigeria's online trade.

Your money waits in a hold while the parcel travels by motor park. The online vendor is paid only after you open the carton and say it's right.

Sign up

Judges: try the sandbox

Sandbox: no real money moves · Sign up with a phone number

Real app · sandbox data

```
SECTION 2, promises (#promises), one screen. A route across the section: three stops (origin park, on the road,
destination park), a dashed road between them, each stop a person, a benefit set large and one line under it.
At 390 the road runs down the left.
```

## Every side of the sale is covered

### Ship to a buyer you have never met

Online vendor · Origin park. The money is already in the hold before you hand the parcel to a driver.

### Get paid for every trip

Motor Park Driver · On the road. Your fee is fixed in the deal and paid whether the buyer keeps the parcel or sends it back.

### See the goods before anyone is paid

Buyer · Destination park. Open the carton at the park. Wrong or broken? The reject code sends it back and refunds the price, less the return trip.

```
SECTION 3, how (#how), one screen. Four numbered steps in a row at 1440, stacked at 390.
```

## How WaybillSafe works

Four steps from the chat to the carton. Every step has a deadline, and the deal says what happens when one passes.

### Send a deal link

The vendor sets the item price, the driver's fee and the two parks, then sends one link in the chat.

### Pay into the hold

The buyer checks the exact terms and pays. If the parcel is not handed to a driver in time, all of it goes back.

### Hand it to the driver

At the origin park the vendor photographs the waybill and names the driver. The driver logs arrival at the other end.

### Open the carton, then give a code

With the driver there, the buyer checks the parcel and gives one code: release to pay, reject to send it back.

```
SECTION 4, money (#money), one screen. Left: the three outcomes in general terms. Right: ONE visual, a waybill-style
card labelled "Example" (the only amounts on the page outside screenshots): item ₦150,000 + driver ₦5,000 = ₦155,000
held; on release ₦147,750 / ₦5,000 / ₦2,250; on reject ₦10,000 to the driver for both trips and ₦145,000 back.
The figures are pinned to PayoutPlanner by MarketingLandingTest.
```

## Where the money goes

The buyer pays the item price plus the driver's fee. Nothing leaves the hold until the deal ends.

### On release

The vendor gets the item price less a 1.5% platform fee. The driver gets the full fee.

### On reject

The driver is paid for the trip there and back, from the hold. The buyer gets the rest of the price back once the parcel is at the origin park.

### On cancel

Before the parcel is handed over, the buyer can cancel and get everything back.

Example

Item price · Driver's fee · Buyer pays into the hold · On release: vendor, driver, platform fee · On reject: driver for both trips, back to the buyer

Read the return-fee rule

```
SECTION 5, product (#product), two screens, three cards a screen. Each card a real member screen (no console chrome):
1 product-pay (pay screen, fingerprint and the pay button), 2 product-hold (the buyer's tracking at 390: money held,
Cancel), 3 product-dispatch (the vendor's Hand it to the driver), 4 product-codes (Your parcel is here, codes hidden),
5 product-keypad (the driver's code entry), 6 product-split (Released, where the money went).
```

## What WaybillSafe does on every deal

### Locks the terms before payment

The buyer pays against a fingerprint of the exact terms. Change one naira and it no longer matches, so nothing is paid.

### Keeps the money out of reach

The vendor cannot touch the hold. Until the parcel is handed over, the buyer can cancel and get all of it back.

### Records the handover

The vendor photographs the waybill at the origin park and enters the driver's phone number.

### Gives the buyer two codes

A release code and a reject code appear when the parcel reaches the park. Each pair is shown once and kept only in scrambled form.

### Takes the code on the driver's phone

The driver types the buyer's code at the destination park. Five wrong tries lock entry for 15 minutes.

### Pays everyone in one go

The vendor, the driver and the platform fee are paid together: all of it goes through, or none of it does.

```
SECTION 6, roles (#roles), one screen. Five cards, labels from config/roles.php; the note under them.
```

## Five people. One waybill.

Each person sees only the deals they are part of.

### Online vendor

Invites drivers by phone, sends the deal link, hands the parcel over at the park and is paid on release.

### Buyer

Pays into the hold, opens the carton at the destination park and gives one code, or asks for a person to decide.

### Motor Park Driver

Accepts the vendor's invite in the inbox, logs arrival, takes the buyer's code and is paid for the trip either way.

### Origin and Destination Motor Park

Park staff see only the parcels for their own park. The origin park logs a returned parcel back in.

### Platform Dispute Resolver

A person who reads a disputed deal and splits the held money by hand, to the kobo.

Vendors and drivers add a payout account first.

```
SECTION 7, nigeria (#nigeria), one screen. Five rows beside the vendor's New deal form at desktop (nigeria-create:
item, price, driver fee and the two park pickers).
```

## Built for how goods really move in Nigeria

WaybillSafe follows the real trip: a sale made online, a waybill at one motor park and a buyer waiting at another.

### Six motor parks today

Jibowu and Ojota in Lagos, Kawo in Kaduna, Utako in Abuja, Naibawa in Kano and Iwo Road in Ibadan.

### Naira to the last kobo

Every amount is kept in whole kobo and every entry balances, so a split never gains or loses a kobo.

### A phone number, no email

Sign up with your name, a phone number and a password.

### A link made for the chat

Share link writes the message for you: the deal link and the buyer's three steps.

### Made for small phones

Works in your phone's browser, down to the smallest screens, with big buttons and nothing to install.

```
SECTION 8, safety (#safety), two screens. Screen one: the two rows beside the checks card (live HTML: three checks, then
the branch "If one fails"). Screen two: Connect your own AI (the MCP line, the page's only copy) and the honesty block,
every line, compact, in a bordered panel.
```

## Checks before every payout

Before any money leaves the hold, WaybillSafe checks the deal again against what the buyer approved.

### Checks the terms at payout

The terms and the payout accounts must match what the buyer approved, and the money must add up to the kobo. If anything changed, nothing is paid and a person decides.

### Puts a deadline on every step

No handover in time: the buyer gets everything back. No code in time: the vendor and the driver are paid. A parcel lost on the road goes to a person.

Before every payout · The terms match the approval · The payout accounts are unchanged · The money adds up · If one fails: nothing is paid, and a person decides.

### Connect your own AI

**Your AI can draft. Only you can approve. Only Warden can pay.**

Let your own AI assistant quote prices, draft deal links, track them and cancel them. It cannot approve, pay or see a code.

### Limits of this sandbox

- Payments run on a deterministic sandbox processor: no live Paystack and no real money.
- Holding customers' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.
- Disputes are decided by a person.
- SMS is simulated: phone check codes, invites and deal notices go to your in-app inbox, so the phone check proves nothing about who owns the number.
- Codes are four digits, 10,000 values. A real launch would use longer codes or the buyer's own payment check.

```
SECTION 9, rob (#rob), one screen, the dark band. Heading (the page's one dare), one line, the live counter
(GET /wk/heist-total; fallback line of the same height), the five attacks as on the Break It buttons, the More attacks
line, the result, the judges button; heist-board beside them.
```

## Rob this deal if you can

Break It throws real attacks at your sandbox deal, first at a naive wallet with no checks, then at WaybillSafe, and shows what each one paid out.

Every try is counted here.

- Duplicate webhook: the same payment notice, sent twice.
- Double release: two releases at the same moment.
- Price changed: the price edited after approval.
- Account swapped: the payout account changed after approval.
- Hostile agent: a real AI client tries to approve and pay.

Under More attacks: Guess the code, Edit the approved text and Add a fee at the door.

Held. A repeated payment notice doubles the naive wallet's balance. WaybillSafe writes nothing new and holds the payment once.

Judges: try the sandbox

```
SECTION 10, judges (#judges), one screen. The one place for judge words and the console screenshot (judges-console).
```

## A private sandbox for every judge

The access code in the testing instructions opens your own workspace with a funded deal.

### Play all five roles

Switch tabs between the online vendor, buyer, motor park driver, origin motor park and platform dispute resolver.

### Move time with the Time Machine

Jump 24, 48 or 72 hours to pass a deadline. Only your workspace's clock moves.

### Read the SMS inbox

Every deal message lands there; none is sent.

### Watch the checks and the ledger

The Warden inspector shows each check at payout; the ledger tape shows each posting in kobo.

Show dollars uses a fixed rate of ₦1,400 = $1.

Real app · sandbox data

```
SECTION 11, the close and the footer (#start), one dark screen, as v3.
```

## Your next online sale, paid safely

Sign up with your phone number to send or pay a deal link.

Sign up

Judges: try the sandbox

Sandbox: no real money moves.

© 2026 WaybillSafe · Sandbox demo: no real money moves · Built on the open-source Warden + Kobo package.
