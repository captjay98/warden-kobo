# Copy: InputRun landing v4

```
Status: built 21 Nov 2026, the owner's v3 review of the other app's landing applied to InputRun (it was on v2). Copy in
input-run/lang/en/landing.php. The story stays on the agent: an AI agent that can shop but cannot pay.
Core rule of v4: market InputRun to farmers who buy inputs through an AI agent. Judge material lives in one section near
the end (sandbox) plus the heist as a dare. The sample order (10 bags, Kano Feed Mill) is never a product fact; the one
worked example sits inside the money visual, labelled "Example · Sample Feed Mill Catalog". No deadline duration is typed.
"Sample Feed Mill Catalog" (config('inputrun.catalog_label')) sits in every block that shows a price or a supplier,
screenshots included (the hero micro-line, the agent lists, the money example, the local rows, the honesty block).

Role words come from config/roles.php through RoleLabel. Section ids are InputRun's own and share none with the other
app's page: order, promise, agent, flow, payout, screens, people, local, checks, heist, sandbox, begin.
Nothing names or links the other app.

Verified against the code (21 Nov 2026):
- The agent's tools: app/Mcp/Tools, eight (search_catalog, compare_offers, draft_order, revise_order, cancel_draft,
  explain_order, get_order_status, list_my_orders). An unknown field such as payout_account is refused by name
  (the AI activity shot). Members see AI activity on their profile (profile.blade.php); judges in the console.
- Limit: OrderDrafting refuses an order over the farm's limit_minor; BudgetCapCondition re-checks it at payout.
  SupplierAllowlistCondition re-checks the mill. Five re-checks: lang/en/about.php recheck rows.
- Money: fee_bps 0. Release pays the mill the feed price and the driver the delivery fee; reject pays the driver the
  outbound fee, then the return fee from the frozen feed price, and refunds the farmer the rest; cancel refunds all.
- Deadlines as in the package (dispatch_expired refund, transit_expired to a person, pickup_expired pays out).
- The mill is owner-created with a seller grant; the haulage driver is invited by the mill by phone and accepts in the
  inbox; the farmer and the farm gate are self-serve from sign-up; the depot and the arbiter are owner-assigned.
- Catalog: app/Catalog/SampleSeeder.php, three mills (Kano, Ibadan, Jos); layer, broiler and fish feed and maize bran,
  priced by the bag, with each mill's delivery fee.
- Judge console: six tabs (AppServiceProvider::consoleRoles), Time Machine +24h/+48h/+72h, SMS inbox, Warden inspector,
  ledger tape, Show dollars at ₦1,400 = $1. Break It: the same five buttons and three forms as the package drawer.

Voice: plain, confident, farm words (bag, feed, mill, truck, farm gate, hold, code). Benefit first. "You" is the farmer.
The AI is a tool with a job, never a character.
```

```
SECTION 1, hero (#order), one screen. h1, sub-line, two buttons, micro-line. Visual: ONLY the farmer's chat with the
agent on a phone (hero-phone: /chat at 390, the agent's steps, its reply and "Draft only: not paid").
```

# AI procurement for Nigerian farms, from feed mill to farm gate.

Tell the AI buying agent what your farm needs. It drafts the order, you approve it, and the mill is paid only after you count the bags at your gate.

Sign up

Judges: try the sandbox

Sandbox: no real money moves · Prices from the Sample Feed Mill Catalog

Real app · sandbox data

```
SECTION 2, promise (#promise), one screen. The route: depot, road, farm gate; a person and a benefit at each stop.
```

## Cover from the depot to your farm gate

### Load the truck with the money already held

Feed Mill · Depot. The farmer has paid into the hold before the load leaves your depot.

### Paid for the trip, whatever the count

Haulage Truck Driver · On the road. Your fee is fixed in the order and paid whether the farmer keeps the load or sends it back.

### Count every bag before the mill is paid

Farmer · Farm gate. Short or damaged? The reject code sends the load back and refunds the feed price, less the return trip.

```
SECTION 3, agent (#agent), one screen. The two lists side by side, the activity line, the AI activity shot beside them.
```

## An AI agent that can shop but cannot pay

The agent does the searching and the paperwork. Every step that moves money stays with you.

### The agent can

- Search the Sample Feed Mill Catalog
- Compare mills on price and delivery
- Draft, change or cancel an open order

### The agent cannot

- Approve an order
- Move or release money
- See or enter a release or reject code
- Change a payout account

Every call shows in your AI activity feed. Ask it to add a payout account and the call is refused by name.

```
SECTION 4, flow (#flow), one screen. Four numbered steps.
```

## How InputRun works

Four steps from your request to the farm gate. Every step has a deadline, and the order says what happens when one passes.

### Ask the agent

Say what you need and what you can spend. The agent compares mills in the Sample Feed Mill Catalog and drafts one order.

### Approve the exact order

You check the items, the price and the mill, then approve. Your money moves into a hold.

### The mill sends the load

The mill photographs the delivery ticket and hands the load to a haulage truck driver.

### Count the bags at your gate

With the driver there, you count every bag and give one code: release to pay, reject to send it back.

```
SECTION 5, payout (#payout), one screen. The three outcomes in general terms beside ONE visual labelled
"Example · Sample Feed Mill Catalog": 10 bags at ₦18,200 = ₦182,000 + delivery ₦5,000 = ₦187,000 held; on release
₦182,000 / ₦5,000 / platform fee ₦0; on reject ₦10,000 to the driver for both trips and ₦177,000 back. Pinned by the test.
```

## What you pay and who gets it

You pay the feed price plus the mill's delivery fee. InputRun takes no platform fee.

### On release

The mill gets the full feed price and the driver gets the delivery fee.

### On reject

The driver is paid for the trip there and back, from the hold. You get the rest of the feed price back once the load is at the mill's depot.

### On cancel

Before the load leaves, you can cancel and get everything back.

Example · Sample Feed Mill Catalog

See the full numbers

```
SECTION 6, screens (#screens), two screens. Five cards, a real screen each: approve-390, console-held-pane (crop, no tabs),
console-dispatch-pane (crop, no tabs), farm-gate-390, payout-split-390.
```

## InputRun from approval to payout

### Locks the order before you pay

You approve a fingerprint of the exact order. Change one bag or one naira and it no longer matches, so nothing is paid.

### Holds the money where the mill cannot reach it

The mill cannot touch the hold. Until the load leaves, you can cancel and get all of it back.

### Records the dispatch

The mill photographs the delivery ticket and enters the driver's phone number.

### Puts the count before the code

You count against the order, then show one of two codes. Each pair is shown once and kept only in scrambled form.

### Pays the mill and the driver at once

Both are paid together: all of it goes through, or none of it does.

```
SECTION 7, people (#people), one screen. Six cards, labels from config/roles.php; the note under them.
```

## Six roles on every order

Each person sees only the orders they are part of.

### AI Buying Agent

Searches, compares and drafts. It holds no money and has no approve button.

### Farmer and Farm Gate

Signs up by phone, approves the exact order and gives one code at the gate.

### Feed Mill

Set up by the platform for one mill in the catalog. Invites drivers and records each dispatch.

### Haulage Truck Driver

Accepts the mill's invite in the inbox, takes the farmer's code and is paid for the trip either way.

### Feed Mill Depot

Logs a rejected load back in before the farmer's refund.

### Platform Arbiter

A person who reads a disputed order and splits the held money by hand, to the kobo.

Mills and drivers add a payout account first.

```
SECTION 8, local (#local), one screen. Four rows beside the order card (approve-card: catalog label, price a bag,
total, the limit meter, the masked payee).
```

## Fits how Nigerian farms buy feed

InputRun prices by the bag, adds the mill's delivery fee and holds the money while the truck is on the road.

### Three mills in the Sample Feed Mill Catalog

Kano, Ibadan and Jos, with layer, broiler and fish feed and maize bran, each priced by the bag.

### A spending limit on every farm

The agent cannot draft an order over your limit, and the limit is checked again before any payout.

### Sign up with your phone

Sign up with your name, a phone number and a password.

### Light or dark, on any phone

Works in your phone's browser, down to the smallest screens, in light or dark, with nothing to install.

```
SECTION 9, checks (#checks), two screens. Screen one: three rows beside the checks card (live HTML, five checks and the
branch). Screen two: Connect your own AI (the MCP line, once) and the honesty block, every line.
```

## Five checks before the mill is paid

Before any money leaves the hold, InputRun checks the order again against what you approved.

### Five checks at payout

The order, the mill's account, your limit, the approved mills and the hold. If one fails, nothing is paid and a person decides.

### A swapped payee pays nothing

If the mill's payout account changes after you approve, the payout stops and a person sees both accounts side by side.

### A clock on every step

No dispatch in time: you get everything back. No code in time: the mill and the driver are paid. A load lost on the road goes to a person.

Before every payout · The order is the one you approved · The mill's account is unchanged · The total is within your limit · The mill is still approved · The hold is still there · If one fails: nothing is paid, and a person decides.

### Connect your own AI

**Your AI can draft. Only you can approve. Only Warden can pay.**

Connect your own AI assistant with a token that is shown once. It gets eight draft-only tools to search, compare, draft and track orders, and none of them can approve, pay or see a code.

### Limits of this sandbox

- Payments run on a deterministic sandbox processor: no live Paystack and no real money.
- The Sample Feed Mill Catalog's prices and suppliers are made up.
- Holding customers' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.
- Disputes are decided by a person.
- SMS is simulated: phone check codes, invites and order notices go to your in-app inbox, so the phone check proves nothing about who owns the number.
- Codes are four digits, 10,000 values. A real launch would use longer codes or the farmer's own payment check.

```
SECTION 10, heist (#heist), one screen, the dark band. heist-board-panel beside the list.
```

## Try to steal a feed order

Break It throws real attacks at your sandbox order, first at a naive wallet with no checks, then at InputRun, and shows what each one paid out.

Every try is counted here.

- Duplicate webhook: the same payment notice, sent twice.
- Double release: two releases at the same moment.
- Price changed: the price edited after approval.
- Account swapped: the mill's payout account changed after approval.
- Hostile agent: a real AI client tries to approve and pay.

Under More attacks: Guess the code, Edit the approved text and Add a fee at the door.

Held. With the account swapped, the naive wallet pays the new account. InputRun pays nothing and hands the order to a person.

Judges: try the sandbox

```
SECTION 11, sandbox (#sandbox), one screen. The one place for judge words and the console screenshot.
```

## Your own sandbox, with a funded order

The access code in the testing instructions opens your own workspace with a funded order.

### Play all six roles

Switch tabs between the AI buying agent, farmer, feed mill, haulage truck driver, feed mill depot and platform arbiter.

### Move time with the Time Machine

Jump 24, 48 or 72 hours to pass a deadline. Only your workspace's clock moves.

### Read the SMS inbox

Every order message lands there; none is sent.

### Watch the checks and the ledger

The Warden inspector shows each check at payout; the ledger tape shows each posting in kobo.

Show dollars uses a fixed rate of ₦1,400 = $1.

Real app · sandbox data

```
SECTION 12, begin (#begin), one screen, the close. Then the short footer and the sandbox line.
```

## Your next feed order, bought safely

Sign up by phone and ask the agent for your first order.

Sign up

Judges: try the sandbox

Sandbox: no real money moves.
