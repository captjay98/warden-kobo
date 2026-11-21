# Copy draft: InputRun landing v3

```
Status: draft for the owner, 20 Nov 2026. Not wired into any view or lang file.
Source of every number: config/escrow.php (fee_bps 0; sample item 18,200,000 + carrier 500,000 kobo), config/inputrun.php
(catalog label, default_limit_minor 19,000,000, min_qty 1, max_qty 1,000), config/roles.php, config/warden-kobo.php (staff),
packages/warden-kobo/config/warden-kobo.php (deadlines 24/72/48/72/48, mcp.max_open_drafts 10, members.mcp_token_days 30),
app/Catalog/SampleSeeder.php (three mills, six items, prices, delivery fees, "Standard delivery, 3 to 5 days"),
app/Deals/OrderDrafting.php (an order over the limit is refused at draft time), app/Escrow/BudgetCapCondition.php and
SupplierAllowlistCondition.php (checked again at payout), lang/en/about.php (can and cannot lists, the five re-checks, the
blocked-payee card, money, people), partials/return-fee-rule.blade.php, livewire/haulage-code.blade.php (five wrong codes,
15 minutes), app/Mcp/Tools (8 tools), the package's lang/en/heist.php, public/js/heist-total.js, README (Honesty notes, MCP,
Break It, Bedrock), serverless.yml (AGENT_MODEL us.amazon.nova-2-lite-v1:0; no limit is overridden), the shots below.

Notes in fenced blocks like this one are for the builder and are skipped by copy-lint.
Everything outside the fences is page copy, in page order.
Role words on the page come from config/roles.php through RoleLabel, never typed into a view.
"Sample Feed Mill Catalog" comes from config('inputrun.catalog_label') and sits in every block that shows a price or a mill.
Nothing on the page names or links the other app.

Numbers that differ from a quick reading of the brief:
- On a reject the farmer gets ₦177,000 back, not ₦182,000 or ₦187,000. The ₦5,000 return trip comes out of the ₦182,000
  feed hold (partials/return-fee-rule.blade.php, about.php money.reject); the driver gets ₦10,000 for both trips.
- On release: ₦182,000 to the mill, ₦5,000 to the driver, ₦0 platform fee. Nothing else is taken.
- Ten open drafts and the 30-day token are config defaults that the deploy does not override.

Voice: plain-confident trade register, the owner's house voice (livestockai.app, onesecos.com): the hero names the category,
the market and the scope, then the facts
Pairs: sure, not loud; specific, not technical; the AI is a tool with a job, never a character
Person: "you" for the reader; the agent, Warden and the roles are the subject of feature lines
Sentences: mostly 8 to 18 words; one longer one where a rule needs it
Humour: none, except the heist heading carries the page's one dare
House words: AI Buying Agent, draft, exact order, fingerprint, hold, bag, feed mill, haulage truck, farm gate, release code,
reject code, kobo, sandbox
Never: virtue words about ourselves, invented customers, farms or figures, "escrow" as a claim about this app, the other
app's name, farm-management features InputRun does not have

HERO OPTIONS (the h1 names the category, the market and the scope; the house shape is "The X for Y" or a category line)
1. AI procurement for Nigerian farms, from feed mill to farm gate.   <- recommended, used below
   Why: category (AI procurement), market (Nigerian farms) and the whole scope of the order in one line, which is the
   owner's triad; the sub-line then says who may approve and pay.
2. The AI buying desk for Nigerian poultry and fish farms.
   Why: the owner's "The X for your Y" shape; a buying desk is a procurement team, and the catalog's own feeds (layer,
   broiler, fish) set the market. It narrows the market to two kinds of farm.
3. Agent-run farm-input buying, approved order by order.
   Why: puts the control in the h1 (an agent runs it, a person approves each order); Nigeria moves to the sub-line.
4. The approval gate for AI agents that buy farm inputs.
   Why: names Warden's job as the category, the part judges test; it reads more like infrastructure than a service a
   farmer joins.
Option 1 is 11 words, over the kit's 8; if it wraps to three lines at 390, cut ", from feed mill to farm gate" at 390 only
and keep the scope in the sub-line, or take option 3.

SECTION PLAN (11 sections, then the footer; screens at 1440x900)
 1  hero        1 screen   h1, sub, two buttons, micro-line; chat-drafted-1440 + approve-390 together, label "Real app · sandbox data"
 2  proof       strip      four label/value pairs right under the hero, no heading
 3  agent       2 screens  can and cannot lists, then Connect your own AI; ai-activity-drawer, then connect-ai-drawer
 4  how         2 screens  four steps + where the ₦187,000 goes; payout-split-card
 5  product     2 screens  six capabilities, a real screenshot each
 6  roles       1 screen   the six roles; console-role-tabs above six text cards with sprite icons
 7  nigeria     1 screen   three local facts with numbers; approve-card-1440
 8  safety      2 screens  the payout re-check, the swapped payee, hard limits, the honesty block; inspector-checks-done
 9  heist       1 screen   the vault, five attacks, live counter; heist-board-panel
10  judges      1 screen   the judge sandbox; console-released-tape-1440, label "Real app · sandbox data"
11  close       1 screen   heading, one line, two buttons, micro-line
    footer      columns    brand, Product, Account, About, legal row

SCREENSHOTS (docs/ui/landing-v3/shots/input-run/, PNG at 2x and webp q82; desktop longest side 1600, phone 900;
made by docs/ui/landing-v3/input-run-capture.mjs on the dev server, light theme, a fresh judge workspace)
chat-drafted-1440         hero desktop  /chat: "Buy feed", the request "10 bags of layer feed under ₦190,000", the agent's steps
                                        (Searched the Sample Feed Mill Catalog, Drafted an order), its reply, and the
                                        Latest drafted order card: Kano Feed Mill, 10 × Layer feed 25 kg, ₦182,000 + ₦5,000
                                        = ₦187,000, "Draft only: not paid", Review this order
approve-390               hero phone    the approval screen: order card (Sample Feed Mill Catalog, ₦18,200 each, ₦187,000,
                                        limit meter, "Pays Kano Feed Mill · Sample Bank ••••4417"), the two steps, "₦177,000
                                        back if rejected", the deal fingerprint, "Your AI cannot approve, even with the link.",
                                        Approve this exact order
ai-activity-drawer        agent 1       AI activity, 4 calls by "My own AI": search_catalog, compare_offers and draft_order
                                        Done; a draft_order with payout_account "Refused: Unknown field 'payout_account'"
connect-ai-drawer         agent 2       Connect your own AI before any token exists: the MCP line, the endpoint, Generate,
                                        Regenerate and Revoke token, the Kiro mcp.json block with ${WK_MCP_TOKEN}. The dev
                                        endpoint was swapped in the DOM for the live one the deployed drawer prints.
payout-split-card         how           "Where ₦187,000 went": Feed Mill ₦182,000, Haulage Truck Driver ₦5,000
approve-fingerprint-1440  product 1     crop: the two farm-gate steps, 24-hour line, ₦177,000 reject line, the fingerprint,
                                        the button
console-held-pane         product 2     crop of the console, Farmer tab: "The money is held...", 24h 0m, "Cancel and get
                                        ₦187,000 back"
console-dispatch-pane     product 3     crop of the console, Feed Mill tab: Hand it to the driver, delivery-ticket photo,
                                        "The load is sealed", the driver's phone, Record dispatch
farm-gate-390             product 4     "Your load is here": bag counter at 10, "The count matches the 10 ordered", release
                                        and reject code cards with the digits hidden as four dots, nothing revealed
payout-split-390          product 5     the tracking screen after release: Released, Where ₦187,000 went, timeline
ledger-tape-open          product 6     the ledger tape after release: 5 rows in kobo, 18,700,000 in and out of the hold
console-role-tabs         roles         the console's six role tabs: AI Buying Agent to Platform Arbiter
approve-card-1440         nigeria       crop: the order card alone (catalog label, price a bag, total, limit, masked payee)
inspector-checks-done     safety        Warden inspector on the agent's funded order: "Drafted by: the app's agent",
                                        "Approved fingerprint matches", Payload unchanged, Payout accounts unchanged and
                                        Ledger balanced all Done
heist-board-panel         heist         Break It after one attack (Account swapped): "Stolen: ₦0 of ₦187,000 Held", the board
                                        line, naive wallet paid ₦187,000, Warden + Kobo paid ₦0, check payout_account
console-released-tape-1440 judges       the console after release: completed_released, timeline, inspector, ledger tape open
spare: chat-drafted-390, chat-drafted-390-top, approve-1440, console-funded-1440, console-funded-mill-1440, connect-ai-1440,
ai-activity-1440, payout-split-1440, heist-board-1440
No shot shows the access code, an MCP token, an approval or invite link, a staff password or a revealed code; the capture
script refuses a shot while any of them is on screen.
```

```
NAV (sticky): logo left | links centred: The agent (#agent), How it works (#how), What it does (#product), Safety (#safety),
Try to rob it (#heist) | right: Sign in (/sign-in) and the button Sign up (/sign-up)
```

```
SECTION 1, hero (#top). h1, sub-line, two buttons, micro-line. Visual: chat-drafted-1440 in a desktop frame with
approve-390 in a phone frame over its lower right corner. The label line sits on the visual's top edge.
Buttons: primary Sign up (/sign-up), secondary Judges: try the sandbox (/judge/signup). Then the micro-line.
```

# AI procurement for Nigerian farms, from feed mill to farm gate.

The AI Buying Agent drafts each order from the Sample Feed Mill Catalog, the farmer approves the exact order, and the money is held until the bags are counted at the farm gate.

Sign up

Judges: try the sandbox

Sandbox: no real money moves · Sign up with a phone number

Real app · sandbox data

```
SECTION 2, proof strip. Four label/value pairs in one row at 1440, two by two at 390. No heading.
Label on top (small), value below (large).
```

AI Buying Agent

Drafts orders, never pays

Farmer's approval

A fingerprint of the exact order

Order limit

₦190,000 a farm

Platform fee

₦0

```
SECTION 3, the agent (#agent). Two screens. Screen one: heading, one line, the two lists side by side at 1440 (stacked
at 390), the activity line, ai-activity-drawer beside or under them. Screen two: "Connect your own AI" as an h3 with the
tagline set large (the page's only copy of it), the tools as mono chips, the approval line, the build line;
connect-ai-drawer beside them.
```

## An AI agent that can shop but cannot pay

Every step that moves money belongs to a person or to Warden.

### The agent can

- Search the Sample Feed Mill Catalog
- Compare mills on price and delivery
- Draft, change or cancel an open order

### The agent cannot

- Approve an order
- Move or release money
- See or enter a release or reject code
- Change a payout account

Each call shows in the AI activity feed; a field a tool does not take, such as payout_account, is refused by name.

### Connect your own AI

**Your AI can draft. Only you can approve. Only Warden can pay.**

Connect Kiro, Claude Code or any MCP client with a token shown once. It gets eight draft-only tools:

search_catalog · compare_offers · draft_order · revise_order · cancel_draft · explain_order · get_order_status · list_my_orders

Approval needs the farmer's own signed-in session; no link or token can approve. A Kiro hook and an architecture test keep the tools draft-only.

```
SECTION 4, how it works (#how). Two screens. Left: four numbered steps (the order is the content).
Right: payout-split-card under the h3, the reject outcome as live text under it, then the link to /about#money.
```

## How an order moves from chat to farm gate

Every judge starts with this order from the Sample Feed Mill Catalog: 10 bags of layer feed at ₦18,200 from Kano Feed Mill, plus ₦5,000 delivery.

### Ask the agent

Ask for 10 bags of layer feed under ₦190,000, and the agent drafts one order.

### Approve the exact order

The farmer checks the fingerprint and pays ₦187,000 into the hold.

### Hand the load to a haulage truck

The mill records dispatch with a photo of the delivery ticket.

### Count the bags, then give a code

With the driver watching, the farmer counts the bags and gives one code.

### Where the ₦187,000 goes

On a reject, the farmer gets ₦177,000 back at the depot, and the driver ₦10,000 for both trips.

See the full numbers

```
SECTION 5, product (#product). Two screens. Six cards in a 3 x 2 grid at 1440, one column at 390.
Each card: the screenshot on top (phone shots in a phone frame), title, one sentence.
Card order and shots: 1 approve-fingerprint-1440, 2 console-held-pane, 3 console-dispatch-pane, 4 farm-gate-390,
5 payout-split-390, 6 ledger-tape-open.
```

## Six screens from draft to payout

### Locks the order with a fingerprint

Change one bag or one naira after approval and the fingerprint no longer matches.

### Holds the money until the count

₦187,000 waits where the mill cannot reach it until the bags are counted.

### Records dispatch with a photo

The mill photographs the delivery ticket and names the driver by phone.

### Counts the bags at the gate

The farmer counts against the 10 ordered, and both codes stay hidden until shown.

### Pays the mill and the driver in one split

₦182,000 to the mill and ₦5,000 to the driver, posted together or not at all.

### Keeps a ledger in whole kobo

Every amount is a debit and a credit in kobo, and a refund is a new posting.

```
SECTION 6, roles (#roles). One screen. Heading, one line, console-role-tabs as a strip, six cards with the role's sprite
icon (bot, user, factory, truck, warehouse, scale; take the nearest the sprite has). Card titles are the labels from
config/roles.php; the second card joins Farmer and Farm Gate (both self-serve from sign-up). The mill line sits under the cards.
```

## Six roles on every order

Each person sees only their own orders, and the order's records set every role.

### AI Buying Agent

Drafts orders. It holds no money and has no approve button.

### Farmer and Farm Gate

Signs up by phone, approves the exact order and gives one code at the gate.

### Feed Mill

Set up by the platform for one catalog mill, and paid ₦182,000 on release.

### Haulage Truck Driver

Joins by the mill's phone invite, enters the farmer's code and is paid ₦5,000 a trip on either code.

### Feed Mill Depot

Logs a rejected load back before the farmer's refund.

### Platform Arbiter

A person who splits a disputed hold by hand, to the last kobo.

Mills need a payout account and an accepted driver first.

```
SECTION 7, local fit (#nigeria). One screen. Heading, one line, three short rows; approve-card-1440 beside them at 1440
(Sample Feed Mill Catalog, ₦18,200 a bag, ₦190,000 limit, naira in the mono face), under them at 390.
```

## Built for how farm inputs are really bought in Nigeria

InputRun prices by the bag, adds the mill's delivery fee and holds the money while the load travels.

### Three mills in the Sample Feed Mill Catalog

Kano, Ibadan and Jos. Layer feed runs ₦17,600 to ₦18,800 a 25 kg bag; delivery ₦5,000 to ₦6,500, three to five days.

### A spending limit on every farm

Each farm starts with a ₦190,000 limit. The agent cannot draft past it, and Warden checks it again at payout.

### A phone number and a small screen

Sign up with a phone number, no email, on screens designed at 390 pixels.

```
SECTION 8, safety (#safety). Two screens. Screen one: heading, one line, the two rows, the hard limits as a compact list;
inspector-checks-done beside them. Screen two: the honesty block as one compact list in a bordered panel. The honesty
block keeps every line below; it may be set smaller but never hidden.
```

## Warden checks every order again before paying

Warden, the approval gate inside InputRun, re-checks the farmer's approval when money would move.

### Five checks at payout

Order, mill account, farm limit, approved mills and the hold. One fails, and the money freezes for a person.

### A swapped payee pays nothing

Change the mill's payout account after approval and Warden pays nothing.

### Hard limits

- 24 hours to dispatch, 72 to arrive, 48 at the gate, 72 to return, 48 to collect.
- Five wrong codes lock code entry for 15 minutes.
- 1 to 1,000 bags a line, 10 open drafts at a time.
- AI tokens expire after 30 days.

### Limits of this sandbox

- Payments run on a deterministic sandbox processor: no live Paystack, no real money.
- The Sample Feed Mill Catalog's prices and mills are made up.
- Holding customers' money in production needs a CBN-licensed escrow or trustee partner. This project is a ledger and approval-gate package, not a deposit holder.
- Disputes are decided by a person.
- SMS is simulated: codes, invites and notices go to your in-app inbox, so the phone check proves nothing about who owns the number.
- Codes are four digits, 10,000 values; a real launch would use longer codes or the farmer's own payment check.

```
SECTION 9, heist (#heist). One screen, dark band. Heading, one line, the live counter, the five attacks as a list,
the result line, the judges button. Visual: heist-board-panel (its "More attacks" link shows the three form attacks).
Live counter: GET /wk/heist-total returns {"tried": int, "stolen_minor": int}. public/js/heist-total.js already renders
"<tried> heists tried, <₦ stolen> stolen" (or "₦0 stolen" before the first try). Until the fetch answers, or if it fails,
show the fallback line below.
```

## A ₦187,000 heist for judges to try

Break It runs each attack on a naive wallet and on InputRun, reading every figure from database rows.

Every try is counted here.

- Duplicate webhook: one payment notice, sent twice.
- Double release: two releases at once.
- Price changed after approval.
- Account swapped after approval.
- Hostile agent: a real AI client tries to approve and pay.

With the account swapped, the naive wallet pays out ₦187,000. InputRun pays ₦0 and hands the order to a person.

Judges: try the sandbox

```
SECTION 10, judges (#judges). One screen. Heading, one line, two rows, the dollar line; console-released-tape-1440
in a desktop frame with the label line on its top edge (it shows the inspector and the ledger tape, so no row repeats
them). The SMS inbox is named in the honesty block above.
```

## Your own sandbox, with a funded order

The access code in the testing instructions opens your own workspace with a funded 10-bag order.

### Play all six roles

Switch between six role tabs in one console.

### Move time with the Time Machine

Jump 24, 48 or 72 hours. Only your workspace's clock moves.

Show dollars uses a fixed rate of ₦1,400 = $1.

Real app · sandbox data

```
SECTION 11, close (#start). One screen. Heading, one line, two buttons (primary Sign up, secondary Judges: try the
sandbox), the micro-line again.
```

## A full feed order, from draft to payout

Sign up by phone and ask the agent for your first order.

Sign up

Judges: try the sandbox

Sandbox: no real money moves.

## Footer

```
Four columns at 1440, two at 768, one at 390. Only links that exist: the page anchors, /sign-up, /sign-in,
/judge/signup, /judge/login, /about, /about#money, /about#faq. Nothing links to another app.
Column 1 is the logo and the brand name. The legal row is one line; "Built on..." stays unlinked.
Product: The agent #agent, How it works #how, What it does #product, Safety #safety, Try to rob it #heist
Account: Sign up /sign-up, Sign in /sign-in, Judges: try the sandbox /judge/signup, Judge sign in /judge/login
About: About this demo /about, The money /about#money, Questions /about#faq
```

InputRun

Product

The agent

How it works

What it does

Safety

Try to rob it

Account

Sign up

Sign in

Judges: try the sandbox

Judge sign in

About

About this demo

The money

Questions

© 2026 InputRun · Sandbox demo: no real money moves · Sample Feed Mill Catalog: prices and suppliers are made up · Built on the open-source Warden + Kobo package.
