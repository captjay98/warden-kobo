# Testing instructions for judges (Devpost)

## What you need

- WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
- InputRun: https://d3862plf5z5uoi.cloudfront.net
- Access code (the same for both apps): `<judge code: see the private field>`
- Access closes on 30 Jan 2027 00:00 UTC. Each app takes up to 200 judge accounts.
- The first request after a quiet spell can take up to about 20 seconds while the database wakes. The page says so; wait and it continues.

## Judge sandbox (about 5 minutes)

**Start here in 3 steps** (the same three lines sit on the access screen of each app):

1. Enter the access code (`<judge code: see the private field>`).
2. Create your account with a name and a password. Each app needs its own sign-up, with the same code.
3. Click **New deal** (WaybillSafe) or **New order** (InputRun), then open **Break It**.

The full walk-through follows.

1. Open an app and choose "Enter the sandbox". Enter the access code, a name and a password. Each app needs its own sign-up; the same code and the same name work in both.
2. You land on the judge console with your own workspace and a seeded sample deal. Nothing you do touches another judge.
3. Use the role tabs to walk a deal: create, approve, dispatch, arrive, then the buyer reveals the Release Code and the driver enters it. (WaybillSafe: Online vendor, Buyer, Motor Park Driver, resolver. InputRun: AI Buying Agent, Farmer, Feed Mill, Haulage Truck Driver, Platform Arbiter.) The buyer's codes note in the drawer bar is for this browser tab only; a reload clears it.
4. **Time Machine**: add 24, 48 or 72 hours to watch a deadline fire. It moves only your workspace's clock.
5. **Break It**: run each scenario (duplicate webhook, double release, price changed after approval, payout account swapped after approval, Hostile agent). Each shows a naive wallet next to Warden + Kobo, with figures read from database rows.
6. Optional, **Connect your own AI**: open the drawer, name the connection, generate the token, set `WK_MCP_TOKEN` to it and paste the Kiro, Claude Code or generic snippet into your MCP client. Ask it to quote a deal (WaybillSafe) or compare offers (InputRun), then watch **AI activity**. Your AI can draft. Only you can approve. Only Warden can pay.

## The real app with two browsers (members)

On the home page of either app choose Sign up (a name, a phone number and a password; no email). The text message is simulated: your verification code is in your in-app **Inbox**, so open the Inbox and type the code on the verify page.

1. Browser A: sign up as the vendor (WaybillSafe) or the farmer (InputRun). Browser B (a private window): sign up as the buyer in WaybillSafe. In InputRun the farmer asks the agent to draft an order.
2. Draft the deal, copy the buyer link, open it in Browser B, approve the exact terms.
3. The vendor or mill records dispatch; the driver (invited by phone, accepted in their Inbox) logs arrival; the buyer shows the codes and the driver enters the Release Code. "My deals" (WaybillSafe) and "My orders" (InputRun) show each person only their own deals.
4. Members can also use **Connect your own AI** from their profile page.

## Sample staff logins (private testing field only)

| App | Account | Phone | Password |
|---|---|---|---|
| WaybillSafe | Origin park staff (Jibowu) | `<see the private field>` | `<see the private field>` |
| WaybillSafe | Destination park staff (Kawo) | `<see the private field>` | `<see the private field>` |
| WaybillSafe | Dispute resolver | `<see the private field>` | `<see the private field>` |
| InputRun | Sample Feed Mill staff | `<see the private field>` | `<see the private field>` |
| InputRun | Haulage truck driver | `<see the private field>` | `<see the private field>` |
| InputRun | Platform arbiter | `<see the private field>` | `<see the private field>` |

## What is real and what is not

- Everything runs on a deterministic Sandbox Processor Driver; there is no live Paystack and no real money moves.
- Text messages are simulated and appear only in the in-app Inbox, so the phone check proves nothing about who owns a number.
- InputRun's catalog is the "Sample Feed Mill Catalog"; its prices and mills are made up.
- Disputes are decided by a person (the resolver or arbiter).
- In WaybillSafe the buyer's link opens the approval page; in production approval would sit behind the buyer's own payment authentication. In InputRun, your AI cannot approve, even with the link.
