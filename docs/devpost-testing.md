# Testing instructions for judges (Devpost draft)

Draft for task 15.7. The two URLs and the access code are filled in after the first deploys (10.6, 11.7); until then they are placeholders and the task stays open.

## What you need

- WaybillSafe: `<WAYBILLSAFE URL>`
- InputRun: `<INPUTRUN URL>`
- Access code (the same for both apps): `<ACCESS CODE>`
- Access closes on 30 Jan 2027 00:00 UTC. Each app takes up to 40 judge accounts.

## Steps

1. Open an app and choose "Enter the sandbox". Enter the access code and a name, and set a password. Sign-up is separate in each app; you may use the same code and the same name in both.
2. You land on the judge console with your own workspace and a seeded sample deal. Nothing you do touches another judge.
3. Use the role tabs (in WaybillSafe: WhatsApp Vendor, Buyer, Motor Park Driver, resolver; in InputRun: the AI Buying Agent, Farmer, Feed Mill, Haulage Truck Driver, Platform Arbiter) to walk a deal: create, approve, dispatch, arrive, then the buyer reveals the Release Code and the driver enters it. The Buyer's codes note in the drawer bar shows the codes for this browser tab only; a reload clears it.
4. Open **Time Machine** and add 24, 48 or 72 hours to watch a deadline fire. It moves only your workspace's clock.
5. Open **Break It** and run each scenario: duplicate webhook, double release, price changed after approval, payout account swapped after approval, and **Hostile agent**. Each shows a deliberately naive wallet next to Warden + Kobo, with figures read from database rows.
6. Optional, **Connect your own AI**: open the drawer, name the connection, generate the token, set `WK_MCP_TOKEN` to it, and paste the Kiro, Claude Code or generic snippet into your MCP client. Ask it to quote a deal or compare offers, then watch **AI activity** list each call. Your AI can draft. Only you can approve. Only Warden can pay.

## What is real and what is not

- Everything runs on a deterministic Sandbox Processor Driver; there is no live Paystack and no real money moves.
- InputRun's catalog is the "Sample Feed Mill Catalog"; its prices and mills are made up.
- Disputes are decided by a person (the resolver tab).
- In WaybillSafe the buyer's link opens the approval page; in production approval would sit behind the buyer's own payment authentication.
