---
inclusion: always
---

# Product

Warden + Kobo is a Laravel skeleton for money that moves only when the exact approved thing happens. Kiroween 2026 Skeleton Crew entry, MIT licence, all code written after 30 Oct 2026.

## Parts

- Kobo: double-entry integer ledger with holds, atomic N-way splits and refunds.
- Warden: approval gate. Draft, approve the exact payload hash, re-check at commit time.
- Escrow: shared deal state machine with deadlines, Release and Reject codes and a human resolver.

## Apps

- WaybillSafe: an online vendor (goods sold online and on social media), a motor-park driver and a buyer. Buyer funds the hold, driver delivers, buyer's codes decide release or reject. Fee 1.5% of item price.
- InputRun: an AI agent buys farm inputs from a "Sample Feed Mill Catalog"; the farmer approves the exact order. Fee 0.

## Who uses it

- Judges (Devpost) sign in with the shared access code and get their own workspace with a seeded sample deal. They use the judge console, the Time Machine, Break It and, optionally, their own AI over MCP.
- Roles are neutral in the package (see roles.md) and labelled per app.

## Honesty rules (never weaken)

- Runs on a deterministic Sandbox Processor Driver; no live Paystack.
- Paystack Split/Transfers do not give multi-day escrow alone; holding customer funds in production needs a CBN-licensed escrow or trustee partner. This repo is a ledger and approval-gate package, not a deposit holder.
- Disputes are decided by a person.
- InputRun labels its catalog "Sample Feed Mill Catalog" wherever prices or suppliers appear.
- MCP: "Your AI can draft. Only you can approve. Only Warden can pay." An AI never approves or executes.

## Members and the live workspace (R21-R27)

- Members sign up with a name, a phone number and a password, no email. They live in the single `live` workspace, on the real clock, and see only the deals they are a party to (My deals / My orders). Judges keep their own sandbox workspaces ("Judge mode") beside it.
- Honesty: the SMS is simulated. A verification code, an invite or a deal notice is written to the member's own in-app inbox and no real message is sent, so in the sandbox the phone check proves nothing about who owns the number. A real SMS provider would replace `SimulatedSmsGateway`; that is what would make the phone binding of invites meaningful.
- Sample staff logins (origin and destination staff, resolver, mill staff, haulage driver, arbiter) exist per environment and are listed only in the private Devpost testing field.
