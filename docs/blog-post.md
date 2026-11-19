# Money that only moves when the exact approved thing happens

*Written for Kiroween 2026 (Skeleton Crew). Not yet published: the owner picks the place and the date.*

Two apps, one package, and a lot of Kiro hooks saying no.

## The problem

A buyer in Kaduna wants a ₦150,000 laptop from a vendor in Lagos. Neither will go first. The buyer fears an empty carton. The vendor fears a buyer who vanishes. The carton rides with a motor-park driver who cares about the ₦5,000 waybill fee.

Anything that holds money for other people hits the same four problems. Money must not appear or vanish when a payment notice arrives twice. A split between people must be all or nothing. What is paid must be exactly what was approved. Held money must always end up with someone.

Most teams solve these again in every app. Warden + Kobo solves them once, as a Laravel package with three parts:

- **Kobo** is the ledger. Integer kobo, double entry, append-only, with holds, atomic splits and refunds.
- **Warden** is the approval gate. A person approves the exact payload hash, and Warden checks it again at the moment money moves.
- **Escrow** is the deal state machine. Every state has a deadline and a way out, and a person decides disputes.

## Two apps on one skeleton

**WaybillSafe** lets a vendor, a driver and a buyer deal through a chat link. The buyer's release or reject code decides the outcome. **InputRun** lets an AI agent draft a farm-inputs order from a "Sample Feed Mill Catalog", and the farmer approves that exact order. The prices and mills are made up for the demo.

Neither app writes to the ledger. Neither knows the other exists.

## The 30-second moment

Break It runs the same failure on a naive wallet and on Warden + Kobo, side by side, with every figure read from database rows. In my local run on 19 Nov 2026 (`docs/demo-script.md`), an edited price made the naive wallet pay ₦154,000. A swapped payout account sent ₦155,000 to the wrong place. Warden + Kobo paid ₦0 both times and sent the deal to a person.

## What Kiro did here

I counted these from the repo on 19 Nov 2026.

- **Spec.** `tasks.md` has 179 ticked tasks and 2 open ones. The open ones are the public push and the demo video, and both are the owner's to do.
- **Hooks.** `blocks.jsonl` has 133 refused writes. 87 are `protect-kiro` keeping agents out of the hooks themselves, 19 are the shell guard, 16 are the draft-only MCP guard and 5 are the skeleton boundary. Six were deliberate checks of the hooks.
- **The rule I liked most:** a hook is never edited to get past a block. When `mcp-draft-only` refused an InputRun tool field that would let an agent set a price, I renamed the field.
- **Draft-only MCP.** "Your AI can draft. Only you can approve. Only Warden can pay." A hook, an AST arch test and a registered-tools test all enforce it, and a hostile agent in Break It tries to get around it.
- **Property tests.** Eris generates random sequences, and the invariants (money is never created or lost, a repeated action changes nothing) hold.

Things that did not work: the task-boundary hooks did not fire under headless `/spec run`, and writes through the shell skip the write guards. The Pest arch tests catch what the hooks miss. In a power A/B test with six runs, both conditions scored zero on every pre-set rule, so I can't say the power prevented anything.

## Honest limits

- It runs on a sandbox processor. There is no live Paystack.
- Holding customer funds in production needs a CBN-licensed escrow or trustee partner. This is a ledger and approval-gate package, not a deposit holder.
- Disputes are decided by a person.
- The text messages are simulated and appear in an in-app inbox.

## Try it

WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
InputRun: https://d3862plf5z5uoi.cloudfront.net

Judges use the access code from the Devpost testing field. The repository is MIT-licensed and **not yet** public (public repo push: owner, scheduled). The demo video is **not yet** recorded (filming: owner, scheduled).
