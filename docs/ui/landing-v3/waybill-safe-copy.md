# Copy draft: WaybillSafe landing v3

```
Status: draft for the owner, 20 Nov 2026. Not wired into any view or lang file.
Source of every number: config/escrow.php (fee_bps 150, sample deal), config/parks.php, config/roles.php,
packages/warden-kobo/config/warden-kobo.php (deadlines 24/72/48/72/48), lang/en/about.php, approve.php,
accounts.php, judge.php, partials/return-fee-rule.blade.php, livewire/code-entry-panel.blade.php,
app/Deals/ShareMessage.php, app/Mcp/Tools (8 tools), README (Honesty notes, MCP, Break It), the shots in shots/.

Notes in fenced blocks like this one are for the builder and are skipped by copy-lint.
Everything outside the fences is page copy, in page order.
Role words on the page come from config/roles.php through RoleLabel, never typed into a view.

One number differs from the brief: on a reject the buyer gets N145,000 back, not N150,000.
The repo is clear (R14.5, partials/return-fee-rule.blade.php, about.php reject_rows, the buyer's codes
screen): the N5,000 return trip comes out of the N150,000 item hold, and the driver is paid N10,000 for
both trips. The copy below uses N145,000.

Voice: plain-confident trade register, the owner's house voice (livestockai.app, onesecos.com): the hero names the category, then the full scope, then the facts
Pairs: sure, not loud; specific, not technical; Nigerian nouns (motor park, waybill, carton, naira, kobo)
Person: "you" for the reader; the product and the roles are the subject of feature lines
Sentences: mostly 8 to 18 words; one longer one where a rule needs it
Humour: none, except the heist heading carries the page's one dare
House words: deal link, hold, release code, reject code, carton, motor park, payout, sandbox
Never: virtue words about ourselves, invented customers or figures, "escrow" as a claim about this app, the other app's name

HERO OPTIONS (the h1 names the category: pay-on-delivery protection for goods sold in a chat, sent through a motor park)
1. Pay-on-delivery protection for motor park parcels.   <- recommended, used below
   Why: names the category and the Nigerian channel in six words; the sub-line adds the chat.
2. Pay-on-delivery for goods sold in a chat.
   Why: starts where the buyer's problem starts (a stranger in a chat); the motor park moves to the sub-line.
3. The pay-on-delivery hold for Nigerian chat sales.
   Why: the owner's own "The X for your Y" shape, with Nigeria in the h1 and "hold", the word every screen uses.

SECTION PLAN (11 sections, then the footer; screens at 1440x900)
 1  hero        1 screen   h1, sub, two buttons, micro-line; console-funded-1440 + buyer-pay-390 together, label "Real app · sandbox data"
 2  proof       strip      four label/value pairs right under the hero, no heading
 3  promises    1 screen   three one-line promises, one per party
 4  how         2 screens  four steps + where the N155,000 goes; payout-split-card
 5  product     2 screens  six capabilities, a real screenshot each
 6  roles       1 screen   the five people; text cards with sprite icons (no screenshot)
 7  nigeria     1 screen   five local facts with numbers; buyer-pay-1440
 8  safety      2 screens  hard limits, Connect your own AI, the honesty block; inspector-checks-done
 9  heist       1 screen   the vault, five attacks, live counter; heist-board-panel
10  judges      1 screen   the judge sandbox; console-released-tape-1440, label "Real app · sandbox data"
11  close       1 screen   heading, one line, two buttons, micro-line
    footer      columns    brand, Product, Account, About, legal row

SCREENSHOTS (docs/ui/landing-v3/shots/, PNG at 2x and webp q82; desktop longest side 1600, phone 900)
console-funded-1440        hero desktop  judge console, Chat vendor tab, funded sample deal, 3 checks Done
buyer-pay-390              hero phone    buyer's pay screen top: waybill ticket, N150,000 + N5,000 = N155,000
buyer-pay-390-button       product 1     pay screen lower half: steps, fingerprint, "Pay N155,000 into hold"
console-funded-buyer-1440  product 2     console, Buyer tab: money held, dispatch countdown, "Cancel and get N155,000 back"
buyer-codes-390            product 3     "Your parcel is here", both codes hidden as four dots
driver-code-entry-390      product 4     Motor Park Driver's copy, empty code box, keypad, 15-minute lock line
payout-split-390           product 5     tracking screen after release: "Where N155,000 went"
ledger-tape-open           product 6     ledger tape, 6 rows in kobo, balanced
payout-split-card          how           the release split card alone
buyer-pay-1440             nigeria       pay screen at desktop: Jibowu to Kawo, Lagos to Kaduna
inspector-checks-done      safety        Warden inspector, three checks Done
heist-board-panel          heist         Break It after one attack, "Stolen: N0 of N155,000", naive wallet N310,000
console-released-tape-1440 judges        console after release, tape open, timeline
spare: payout-split-1440, heist-board-1440
The console draws its own dark board even in the light theme; that is the shipped look, not a dark-mode capture.
```

```
NAV (sticky): WaybillSafe logo | links: How it works (#how), What it does (#product), Who uses it (#roles),
Safety (#safety), Try to rob it (#heist) | Sign in (/sign-in) | button: Sign up (/sign-up)
```

```
SECTION 1, hero (#top). h1, sub-line, two buttons, micro-line. Visual: console-funded-1440 in a desktop frame with
buyer-pay-390 in a phone frame over its lower right corner. The label line sits on the visual's top edge.
Buttons: primary Sign up (/sign-up), secondary Judges: try the sandbox (/judge/signup). Then the micro-line.
```

# Pay-on-delivery protection for motor park parcels.

WaybillSafe holds the buyer's money until the carton is opened at the destination motor park. A release code pays the chat vendor and the driver in one split; a reject code sends the parcel back. Every step has a deadline.

Sign up

Judges: try the sandbox

Sandbox: no real money moves · Sign up with a phone number

Real app · sandbox data

```
SECTION 2, proof strip. Four label/value pairs in one row at 1440, two by two at 390. No heading.
Label on top (small), value below (large).
```

Buyer's money

Held until a code is given

Motor Park Driver

Paid ₦5,000 on either code

Wrong codes

Five tries, then a 15-minute lock

Platform fee

1.5% of the item price

```
SECTION 3, promises (#promises). Heading, then three one-line promises in three columns, each with its role icon.
```

## Three promises on every deal

- The buyer pays into a hold, opens the carton, then decides.
- The chat vendor ships to a stranger with the money already held.
- The driver is paid for the trip whatever the buyer finds in the box.

```
SECTION 4, how it works (#how). Two screens. Left: four numbered steps (the order is the content).
Right: payout-split-card (the release split, a real screenshot) under the h3, the reject outcome as live text
under it, then the link to the return-fee rule (/about#return-fee).
```

## How a deal moves from chat to carton

Every judge starts with this deal: a ₦150,000 item and a ₦5,000 driver fee, Jibowu to Kawo.

### Send the deal link

The chat vendor sets the price, the driver fee and both parks, then shares one link.

### Pay into the hold

The buyer pays ₦155,000. No driver handover in 24 hours, and all of it goes back.

### Hand it to the driver

The vendor records dispatch with a photo of the waybill. The driver has 72 hours to arrive.

### Open the carton, then give a code

With the driver watching, the buyer checks the parcel and gives one of the two codes.

### Where the ₦155,000 goes

On a reject, the buyer gets ₦145,000 once the parcel is back at the origin park, and the driver gets ₦10,000 for both trips.

Read the return-fee rule

```
SECTION 5, product (#product). Two screens. Six cards in a 3 x 2 grid at 1440, one column at 390.
Each card: the screenshot on top (phone shots in a phone frame), title, one sentence or two.
Card order and shots: 1 buyer-pay-390-button, 2 console-funded-buyer-1440 (crop to the role pane),
3 buyer-codes-390, 4 driver-code-entry-390, 5 payout-split-390, 6 ledger-tape-open.
```

## Six parts of every WaybillSafe deal

### Locks the terms with a fingerprint

The buyer sees a fingerprint of the exact terms. Change one naira and it no longer matches.

### Holds the money until a code

₦155,000 waits where the chat vendor cannot reach it. Before dispatch the buyer can cancel for a full refund.

### Gives the buyer two codes

A four-digit release code and reject code, shown once and stored hashed.

### Takes the code on a keypad

The driver enters the buyer's code at the destination park, in front of the buyer.

### Pays everyone in one split

₦147,750 to the chat vendor, ₦5,000 to the driver and the ₦2,250 platform fee, posted together or not at all.

### Keeps a ledger that balances

Every amount is a debit and a credit in whole kobo, and a refund is a new posting.

```
SECTION 6, roles (#roles). One screen. Heading (the page's one two-fragment heading), one line, five cards with
the role's sprite icon (message-square, user, truck, map-pin, scale). Card titles are the labels from config/roles.php;
the park card joins Origin Motor Park and Destination Motor Park. The payout-account line sits under the cards.
```

## Five people. One waybill.

Each person sees only their own deals, and a role comes from the deal's records, never from the phone.

### Chat vendor

Sends the deal link, hands the parcel to a driver in 24 hours and is paid ₦147,750 on release.

### Buyer

Pays ₦155,000 into the hold, opens the carton at the park and gives one code, or opens a dispute.

### Motor Park Driver

Joins by a phone invite, logs arrival, enters the code and is paid ₦5,000 either way.

### Origin and Destination Motor Park

Staff assigned to one park. The origin park logs a rejected parcel back before any refund.

### Platform Dispute Resolver

A person who splits a disputed hold by hand, to the last kobo.

Vendors and drivers add a payout account first.

```
SECTION 7, local fit (#nigeria). One screen. Heading, one line, five short rows; buyer-pay-1440 beside them at 1440
(Jibowu to Kawo, Lagos to Kaduna, naira in the mono face), under them at 390.
```

## Built for how goods really move in Nigeria

WaybillSafe follows a chat sale's trip: a waybill at one motor park, a driver on the road, a buyer at another.

### Six parks in five cities

Jibowu and Ojota in Lagos, Kawo in Kaduna, Utako in Abuja, Naibawa in Kano and Iwo Road in Ibadan.

### Whole kobo, every time

₦155,000 is stored as 15,500,000 kobo, so a three-way split never gains or loses a kobo.

### A phone number, no email

Sign up with a name, a phone number and a password.

### The deal link goes to WhatsApp

Share link opens WhatsApp with the buyer's three steps already written.

### Laid out for small phones

Designed at 390 pixels, checked at 360, buttons at least 44 pixels tall. Nothing to install.

```
SECTION 8, safety (#safety). Two screens. Screen one: heading, one line, two rows, inspector-checks-done beside them.
Screen two: "Connect your own AI" (the tagline set large, one paragraph) and the honesty block as one compact list
in a bordered panel. The honesty block keeps every line below; it may be set smaller but never hidden.
```

## Hard limits on every payout

Warden, the approval gate inside WaybillSafe, checks the approved terms again at the moment of payout.

### Checks three things before paying

Terms and payout accounts must match the approval, and every posting must balance. A change pays nothing and goes to a person.

### Puts a clock on every step

24 hours to dispatch, 72 to arrive, 48 to pick up, 72 to return and 48 to collect, then a refund, a payout or a person.

### Connect your own AI

**Your AI can draft. Only you can approve. Only Warden can pay.**

Eight MCP tools let your AI quote, draft, track and cancel deal links. None can approve, pay or touch a code.

### Limits of this sandbox

- Payments run on a deterministic sandbox processor: no live Paystack and no real money.
- Holding customers' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.
- Disputes are decided by a person.
- SMS is simulated: phone check codes, invites and deal notices go to your in-app inbox, so the phone check proves nothing about who owns the number.
- Codes are four digits, 10,000 values. A real launch would use longer codes or the buyer's own payment check.

```
SECTION 9, heist (#heist). One screen, dark band. Heading, one line, the live counter, the five attacks as a list,
one line on the three extra attacks, the result line, the judges button. Visual: heist-board-panel.
Live counter: GET /wk/heist-total returns {"tried": int, "stolen_minor": int}. Render "<tried> heists tried · <N stolen> stolen"
with the naira form of stolen_minor (N0 today). Until the fetch answers, or if it fails, show the fallback line below.
```

## A ₦155,000 vault judges can try to rob

Break It runs each attack on a naive wallet and on WaybillSafe, and reads every figure back from database rows.

Every try is counted here.

- Duplicate webhook: one payment notice, sent twice.
- Double release: two releases at the same moment.
- Price changed: the price edited after approval.
- Account swapped: the payout account changed after approval.
- Hostile agent: a real AI client tries to approve and pay.

Under More attacks: guess the code, edit the approved text and add a fee at the door.

On a duplicate notice the naive wallet shows ₦310,000 for one ₦155,000 payment. WaybillSafe writes no rows and still holds ₦155,000.

Judges: try the sandbox

```
SECTION 10, judges (#judges). One screen. Heading, one line, four rows, the dollar line; console-released-tape-1440
in a desktop frame with the label line on its top edge.
```

## A private sandbox for every judge

The access code in the testing instructions opens your own workspace with a funded deal.

### Play all five roles

Switch tabs between the chat vendor, buyer, driver, origin park and resolver.

### Move time with the Time Machine

Jump 24, 48 or 72 hours. Only your workspace's clock moves.

### Read the SMS inbox

Every deal message lands there; none is sent.

### Watch the checks and the ledger

The Warden inspector shows each check; the ledger tape shows each posting in kobo.

Show dollars uses a fixed rate of ₦1,400 = $1.

Real app · sandbox data

```
SECTION 11, close (#start). One screen. Heading, one line, two buttons (primary Sign up, secondary Judges: try the
sandbox), the micro-line again.
```

## A full deal, from chat link to payout

Sign up with your phone number to send or pay a deal link.

Sign up

Judges: try the sandbox

Sandbox: no real money moves.

## Footer

```
Four columns at 1440, two at 768, one at 390. Only links that exist: the page anchors, /sign-up, /sign-in,
/judge/signup, /judge/login, /about, /about#numbers, /about#return-fee, /about#faq. Nothing links to another app.
Column 1 is the logo and the brand name. The legal row is one line; "Built on..." stays unlinked.
Product: How it works #how, What it does #product, Who uses it #roles, Safety #safety, Try to rob it #heist
Account: Sign up /sign-up, Sign in /sign-in, Judges: try the sandbox /judge/signup, Judge sign in /judge/login
About: About this demo /about, The numbers /about#numbers, The return fee /about#return-fee, Questions /about#faq
```

WaybillSafe

Product

How it works

What it does

Who uses it

Safety

Try to rob it

Account

Sign up

Sign in

Judges: try the sandbox

Judge sign in

About

About this demo

The numbers

The return fee

Questions

© 2026 WaybillSafe · Sandbox demo: no real money moves · Built on the open-source Warden + Kobo package.
