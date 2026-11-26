# Requirements: Warden + Kobo (shared package, WaybillSafe, InputRun)

Source of truth: `docs/pitch.md` (and `docs/spec-input.md`, removed from the tree and now in git history: `git show 86c69fb:docs/spec-input.md`). Kiroween 2026 Skeleton Crew entry; all code written after 30 Oct 2026; MIT licence.

## Introduction

Warden + Kobo is a Laravel skeleton for "money that moves only when the exact approved thing happens". It ships as one shared Composer package (`packages/warden-kobo/`, namespace `WardenKobo\`) and two separate Laravel apps built on it: `waybill-safe/` (WhatsApp vendor, motor-park driver, buyer escrow) and `input-run/` (an AI agent buys farm inputs and the farmer approves the exact order).

The package has three parts:
- **Kobo**: a double-entry integer ledger with holds, atomic multi-party splits and refunds.
- **Warden**: an approval gate (draft, approve the exact payload hash, re-check at commit time).
- **Escrow**: a deal state machine with deadlines, release/reject codes and a human resolver.

Stack: current stable Laravel, PHP and Livewire (versions pinned at scaffold time), PostgreSQL, Pest. Requirement IDs (`R<n>.<m>`) are stable and must not be renumbered. R20 adds MCP as a draft-only second door into the same draft path. R21 to R29 (added 17 Nov 2026) turn both apps into real products: accounts with a phone number, a role per deal, invites, an in-app inbox, a landing page, a live workspace beside the judge sandbox, sweep-on-read, and the final AWS serverless settings. The change record at the end of this file lists every criterion they supersede or amend.

## Glossary

- **Minor unit / kobo**: smallest currency unit; all money is an integer count of kobo (`₦1 = 100 kobo`). Columns end in `_minor`.
- **Deal**: one escrow instance with a state, clocks and a hold.
- **Hold**: funds reserved in the ledger for a deal, not yet paid out.
- **Role**: a neutral party name: proposer, approver, buyer, seller, carrier, origin, destination, resolver.
- **Draft**: a proposed deal with a canonical JSON payload and its SHA-256 hash.
- **Release Code / Reject Code**: 4-digit single-use codes issued to the buyer and entered by the carrier.
- **Sandbox Processor Driver**: deterministic fake payment processor; no live Paystack.
- **Judge**: a Devpost judge using the live demo.
- **Deal fingerprint**: a short display form of a draft's payload hash (R5.1): the first 8 and the last 8 hex characters, each group of 8 written as two groups of 4 (for example `a1b2 c3d4 ... e5f6 a7b8`). It is not the payout-account fingerprint of R8.6.
- **Look**: an app's palette, type pairing and surface style.
- **Role screen**: any screen a single role uses, as listed in `docs/ui/screens.md` (everything except the judge console).
- **Plain-words outcome**: a sentence stating what a person receives, pays or gets back in naira, e.g. "you receive ₦147,750".
- **MCP**: the Model Context Protocol, the standard way an AI client calls tools and reads resources on a server.
- **Connected AI**: an AI client (for example Kiro or Claude Code) that a judge or user has connected to an app's MCP server with a connection token.
- **Connection token**: a per-workspace bearer token for the MCP server (R20.13). It authenticates an AI client, never a person on a role screen.
- **Open draft**: a draft that is not approved, not cancelled and not expired.
- **Draft-only tool**: an MCP tool, resource or prompt that only reads, explains, previews, or creates, revises or cancels open drafts (R20.1).
- **MCP kit**: the package code in `packages/warden-kobo/src/Mcp/` that builds MCP servers (R20.3).
- **Member**: a real user of an app, with an account made by sign-up (R21) or by the owner (R22.5). A member is not a role.
- **Live workspace**: the one workspace per app that holds every member's deals. Judges cannot see it and members cannot enter a judge workspace.
- **Judge mode**: the judge console (role switcher, Time Machine, Break It, Connect your own AI) inside a judge's own sandbox workspace.
- **Party**: a member holding a role on one draft or deal, recorded as (draft, role, member) (R22.1).
- **Grant**: an owner-made record that gives a member a role that is not named per deal: origin, destination or resolver (R22.5), or the seller role of one supplier.
- **Invite**: a single-use, expiring offer of a role on a deal or of a standing relationship (R23).
- **Inbox**: a member's own list of simulated SMS messages (R24).
- **Simulated SMS**: a message written by `SimulatedSmsGateway` and shown in the inbox; no real SMS is sent.
- **Sweep-on-read**: applying a deal's due deadline transition at the start of any request that shows or changes that deal (R27).
- **My deals**: each member's list of the deals where they hold a role, with the next step for them (R25).

---

## R1. Repository layout and licensing

**User story:** As a judge, I want the repo to contain two clearly separate applications plus a shared package, so the entry meets the Skeleton Crew rule.

1.1 The repo SHALL contain `.kiro/`, `LICENSE` (MIT), `README.md`, `packages/warden-kobo/`, `waybill-safe/` and `input-run/` at its root.
1.2 `waybill-safe/` and `input-run/` SHALL each be a standalone Laravel app that installs the package through a Composer path repository, and neither SHALL import code from the other.
1.3 ~~Each app's top bar SHALL link to the other app.~~ Superseded 19 Nov 2026 (owner decision): each app is an independent entry and SHALL NOT link to, or name, the other app in any layout, landing page or copy. An unlinked line that it is built on the open-source Warden + Kobo package is allowed.
1.4 The README SHALL describe the architecture and include the honesty notes in R17.
1.5 All project code (everything except framework and vendored third-party code) SHALL be authored after 30 Oct 2026.

## R2. Stack and tooling

**User story:** As a maintainer, I want a fixed, reproducible stack, so the concurrency proof is real.

2.1 The package and apps SHALL target the current stable Laravel, Livewire and PHP releases, with exact versions pinned at scaffold time and recorded in the README.
2.2 Persistence SHALL be PostgreSQL; SQLite SHALL NOT be used for any test that asserts locking or concurrency.
2.3 Tests SHALL use Pest; property tests SHALL use a pinned-version PHP property-testing library (e.g. `giorgiosironi/eris`) or seeded generators in Pest.
2.4 Dependencies SHALL be pinned to exact versions.
2.5 The UI SHALL use Livewire unless a recorded design decision states a reason to differ.

## R3. Neutral package vocabulary and per-app role labels

**User story:** As an app developer, I want the package to know only neutral roles, so any app can reuse it.

3.1 Code, config, migrations, views and tests under `packages/` SHALL use only the roles proposer, approver, buyer, seller, carrier, origin, destination, resolver, and SHALL NOT contain app words (vendor, park, feed mill, farmer, driver, etc.).
3.2 Each app SHALL map roles to display labels in its own config:

| role | waybill-safe | input-run |
|---|---|---|
| proposer | WhatsApp Vendor | AI Buying Agent |
| approver | Buyer | Farmer |
| seller | WhatsApp Vendor | Feed Mill |
| carrier | Motor Park Driver | Haulage Truck Driver |
| origin | Origin Motor Park | Feed Mill Depot |
| destination | Destination Motor Park | Farm Gate |
| resolver | Platform Dispute Resolver | Platform Arbiter |

3.3 Every UI label and message that names a role SHALL come from that mapping.

## R4. Kobo: integer double-entry ledger

**User story:** As a platform operator, I want money recorded exactly and immutably, so it can never appear or vanish.

4.1 All money values SHALL be integer minor units stored as `bigInteger`; float, double and decimal types SHALL NOT be used for money in columns, properties, arithmetic or JSON payloads.
4.2 Every posting SHALL write balanced debit and credit rows whose sums are equal.
4.3 Ledger rows SHALL be append-only: no update or delete is permitted; corrections, reversals and refunds SHALL be new postings.
4.4 Kobo SHALL support place hold, capture (split), release, freeze and refund.
4.5 For every hold, `remaining = available + frozen` and `placed = remaining + paid out + refunded` SHALL hold after every operation; `frozen` is the part of the remaining hold that only the escrow engine's defined transitions may spend.
4.6 An N-way split SHALL execute in one database transaction; if any leg fails, no leg is written.
4.7 Every Kobo operation SHALL carry an idempotency key; a repeat with the same key SHALL return the original result and write zero rows.
4.8 Fees SHALL be per-app config, computed in integer arithmetic with a defined rounding rule: waybill-safe 1.5% of item price (₦150,000 gives ₦2,250, i.e. 15,000,000 kobo gives 225,000 kobo), input-run 0. Rounding SHALL be half-up on the kobo value. The platform fee SHALL be deducted from the seller's share (₦150,000 − ₦2,250 = ₦147,750); the buyer SHALL NOT pay it on top of the funded amount.
4.9 Operations on the same hold SHALL be serialised with `SELECT ... FOR UPDATE`.
4.10 Naira amounts quoted in this document (₦150,000, ₦5,000, ...) are display values; storage and arithmetic SHALL use kobo (×100), and the UI SHALL format them as naira. Example: ₦155,000 is stored as 15,500,000 kobo.

## R5. Warden: approval gate

**User story:** As an approver, I want only the exact thing I approved to be paid, so a change after approval cannot move money.

5.1 A draft SHALL store a canonical JSON payload (amounts, parties, payout accounts, terms) and its SHA-256 hash; canonicalisation SHALL be deterministic (stable key order, integer amounts).
5.2 The approver SHALL approve a specific hash; approving and placing the Kobo hold SHALL be one atomic step.
5.3 `Warden::execute()` SHALL recompute the payload hash at commit time and re-check live conditions: hold active, deal not expired or disputed, payout recipients unchanged.
5.4 input-run SHALL additionally re-check the budget cap and the supplier allowlist at commit time.
5.5 On any mismatch `Warden::execute()` SHALL throw `WardenTamperException` and write zero ledger rows.
5.6 Apps SHALL NOT write ledger tables directly; all money movement SHALL go through `Warden::execute()`.
5.7 A draft not approved within 24 hours SHALL expire and move to `cancelled`.

## R6. Escrow state machine

**User story:** As a buyer or seller, I want every deal state to have a defined exit and deadline, so money always ends somewhere.

6.1 The package SHALL implement the states and transitions below; any transition not listed SHALL be refused.

| from | trigger | to |
|---|---|---|
| drafted | approver approves exact hash, hold placed | funded |
| drafted | rejected, or 24h without approval | cancelled |
| funded (24h dispatch clock) | seller logs dispatch proof (ticket photo, sealed parcel, carrier phone) | dispatched |
| funded | buyer cancels before dispatch | cancelled_refunded (100% refund) |
| funded | 24h, no dispatch | expired_refunded (100% refund) |
| dispatched (72h transit clock; buyer cannot cancel) | carrier logs arrival; arrival SMS queued | arrived |
| dispatched | 72h, no arrival | disputed_pending_resolution (carrier not paid automatically) |
| arrived (48h pickup clock from `sms_delivered_at`) | buyer gives Release Code, carrier enters it | completed_released |
| arrived | 48h after `sms_delivered_at`, no code, no dispute | completed_auto_released |
| arrived | buyer gives Reject Code at inspection | rejected_in_return_transit |
| arrived | buyer opens dispute | disputed_pending_resolution |
| rejected_in_return_transit (72h return clock) | origin or carrier logs parcel at origin | return_at_origin |
| rejected_in_return_transit | 72h, never back at origin | completed_not_returned |
| return_at_origin (48h seller collection clock) | seller confirms, or 48h with no contest | completed_returned_refunded |
| return_at_origin | seller contests within 48h | disputed_pending_resolution |
| disputed_pending_resolution (all clocks stop) | resolver allocates | resolved |
| funded, dispatched, arrived, rejected_in_return_transit or return_at_origin | a payout is blocked by `WardenTamperException` | disputed_pending_resolution |
| arrived | buyer or carrier applies `reject_no_return` (**[AMENDED 26 Nov 2026, MaiGida MG-R1, Row 18]**: no return leg; 100% of the hold refunded to the buyer, nothing to carrier, seller or platform) | completed_rejected_refunded |

6.2 `sms_delivered_at` SHALL be an event timestamp recorded when the simulated SMS is delivered, not a state.
6.3 Payouts per transition, using waybill-safe amounts (hold 155,000 = item 150,000 + carrier fee 5,000):
  a. completed_released and completed_auto_released: seller 147,750, carrier 5,000, platform 2,250, in one atomic split.
  b. rejected_in_return_transit: carrier's 5,000 outbound fee is paid immediately; the 150,000 item hold is frozen.
  c. disputed from arrived: carrier's 5,000 outbound fee is paid at the moment of dispute.
  d. completed_not_returned: seller 147,750 and platform 2,250 from the frozen hold.
  e. completed_returned_refunded: 5,000 return fee to carrier and 145,000 refund to buyer.
  f. cancelled_refunded and expired_refunded: full 155,000 to buyer.
6.4 input-run SHALL use the same machine with hold 187,000 = feed mill 182,000 + haulage 5,000, fee 0; on reject the refund SHALL be 177,000.
6.5 completed_auto_released SHALL display: the uncollected parcel stays at the destination at the buyer's risk.
6.6 Terminal states are completed_*, cancelled, cancelled_refunded, expired_refunded and resolved; every deal reaching one SHALL have a hold of exactly 0.
6.7 Only one outcome SHALL win when two conflicting actions race (e.g. release and reject); the loser SHALL receive a clear refusal.
6.8 When a payout is blocked by `WardenTamperException`, the blocked attempt SHALL write zero ledger rows, and the deal SHALL then move to `disputed_pending_resolution` in a separate transaction with the blocked reason recorded, all clocks stopped, and the remaining hold frozen. The sweep SHALL NOT retry a blocked payout. The resolver's allocation SHALL NOT depend on the payload hash, and the resolver view SHALL show the recorded tamper evidence; payout accounts are handled by R8.6.
6.9 Every escrow event, including events that move no money (dispatch, arrive, seller confirm), SHALL carry an idempotency key; repeating an event with the same key SHALL return its original result instead of an illegal-transition error.

## R7. Release and Reject Codes

**User story:** As a buyer, I want only I to hold the codes that decide payment, so a carrier cannot release or reject on their own.

7.1 Codes SHALL be 4 digits, single-use, delivered to the buyer only, and stored hashed.
7.2 The carrier SHALL enter the code; wrong entries SHALL be rate-limited with a lockout.
7.3 A code SHALL be invalid once used or once the deal leaves `arrived`.
7.4 Plain code values SHALL NOT appear in logs, ledger rows or other roles' views.

## R8. Resolver and disputes

**User story:** As a resolver, I want to decide a dispute by exact amounts, so no kobo is created or lost.

8.1 In `disputed_pending_resolution` all clocks SHALL stop and only the resolver may act.
8.2 The resolver SHALL enter an integer kobo amount for each party (buyer, seller, carrier, platform).
8.3 The system SHALL refuse any allocation whose sum differs from the remaining hold by even 1 kobo; percentages SHALL NOT be accepted.
8.4 A valid allocation SHALL post as one atomic split, move the deal to `resolved` and leave hold 0.
8.5 Disputes SHALL always be decided by a person; no automatic dispute resolution SHALL exist.
8.6 The resolver view SHALL list every payee (seller, carrier) whose payout account changed after approval, with the old and new fingerprints. A payee's share SHALL be refused unless the resolver explicitly confirms that the new account belongs to that payee. The confirmation and both fingerprints SHALL be recorded on the resolve event. The buyer's refund SHALL always go to the account that paid and SHALL NOT need the confirmation.

## R9. Clock and deadlines

**User story:** As a judge, I want to fast-forward time, so I can see deadlines act without waiting days.

9.1 The package SHALL define a `Clock` interface used for all time reads in deal logic.
9.2 Deadlines SHALL be stored timestamps, processed by a scheduled sweep job. **[SUPERSEDED by R27.1-R27.3: the sweep now runs on read and hourly, no longer on a minute schedule.]**
9.3 The sweep SHALL be idempotent: running it repeatedly or concurrently SHALL yield each transition at most once.
9.4 The Time Machine SHALL shift the clock offset for the acting judge's workspace only and SHALL NOT affect other workspaces.

## R10. Payment processor and webhooks

**User story:** As a developer, I want a deterministic processor, so tests and demos are reproducible.

10.1 Apps SHALL use a Sandbox Processor Driver; live Paystack SHALL NOT be called.
10.2 The sandbox SHALL emit signed webhooks; unsigned or wrongly signed webhooks SHALL be rejected.
10.3 Duplicate webhooks SHALL be deduplicated through the idempotency key (R4.7) and change nothing the second time.

## R11. Property and concurrency tests

**User story:** As a reviewer, I want the guarantees proved over random inputs, so claims are evidence-based.

Tests live in `packages/warden-kobo/tests/Property` and run against real PostgreSQL.

11.1 Conservation: over random sequences of fund, dispatch, arrive, release, reject, return, expire, dispute, resolve and cancel, debits equal credits, `available + held == total`, and every terminal deal has hold 0.
11.2 Idempotency: repeating any operation N times with the same key yields the same ledger state as once.
11.3 Tamper: mutating any byte of an approved payload throws `WardenTamperException` and writes zero rows.
11.4 Resolver: any allocation not summing exactly to the remaining hold is refused.
11.5 Concurrency: two simultaneous releases, or a release plus a reject, produce exactly one outcome.
11.6 Random generators SHALL be seeded and the failing seed SHALL be printed on failure.
11.7 Sweep idempotency: for any random set of deals and clock offsets, running the deadline sweep once, N times, or concurrently from several workers yields the same ledger state and each due transition applied exactly once.
11.8 Blocked-payment exit: for any money-holding state and any tamper, the blocked payout writes zero rows, the deal ends in `disputed_pending_resolution`, repeated sweeps change nothing, and a valid resolver allocation then brings the hold to 0; a resolver payout to a payee whose payout account changed is refused unless that payee's new account is confirmed (R8.6).

## R12. Kiro hooks (blocking PreToolUse)

**User story:** As a maintainer, I want mechanical guards, so the skeleton rules cannot be violated by an agent or by me.

Each hook is a file `.kiro/hooks/<name>.json` in Kiro's hook format: `"version": "v1"` and a `hooks[]` array whose entry has `"trigger": "PreToolUse"`, a `matcher` for the file-write tools, and an `action` of type `command`. Exit 0 allows the call; exit 2 blocks it and sends stderr to the agent. Any other exit code only warns and the call proceeds, so every hook fails closed: each command is `php .kiro/hooks/scripts/<name>.php || exit 2`, `lib.php` turns any error, exception or fatal error into exit 2, and a write whose payload has no tool input, no recognisable path or (for an in-scope file) no recognisable content is blocked. One file per call; a multi-file patch is blocked.

12.1 `no-float-money` SHALL block float, double or decimal for money columns or money properties.
12.2 `skeleton-boundary` SHALL block app code that writes ledger tables, bypasses `Warden::execute()`, re-implements ledger, gate or state logic, or imports the other app.
12.3 `migration-check` SHALL require money columns to be `bigInteger` named `*_minor` and codes to be stored hashed.
12.4 Each hook SHALL be demonstrated against one violating and one compliant change.
12.5 mcp-draft-only SHALL block any write that makes an MCP tool, resource or prompt reference an approval, execution, ledger-write or escrow-event class or method (R20.4). R12.4 applies to it: one violating and one compliant change.

## R13. Steering, specs and MCP server

**User story:** As a Kiro user, I want guidance and read access to deal state, so the agent works inside the rules.

13.1 `.kiro/steering/` SHALL contain docs for money rules, roles vocabulary, and the skeleton boundary.
13.2 This single spec SHALL contain a clearly separated section for each part (package, WaybillSafe, InputRun) in its design and tasks; separate per-part specs are not required.
13.3 A small read-only MCP server SHALL expose a deal's state and its ledger tape; it SHALL NOT expose any write operation.
13.4 The read-only MCP server of 13.3 SHALL be built on the MCP kit (R20.3), with the same audit log and the same draft-only registration test.

## R14. App 1: WaybillSafe

**User story:** As a WhatsApp vendor and buyer who don't trust each other, I want a safe way to trade, so neither pays or ships blind.

14.1 The vendor SHALL create a deal link (item, price, carrier fee, origin and destination park) shareable in WhatsApp. The link SHALL carry an unguessable random token (at least 128 bits of entropy); deals SHALL NOT be reachable by sequential or guessable IDs. **[AMENDED by R23.2-R23.4 for the live app: the buyer link becomes a single-use claim that needs a verified account. The sandbox (judge mode) keeps the open link described here.]**
14.2 The buyer SHALL see the exact draft and hash-approve and fund it (₦155,000 in the reference example).
14.3 The vendor SHALL upload dispatch proof labelled: "Dispatch proof: shows the parcel entered transit, not what is inside".
14.4 The driver SHALL log arrival; the buyer SHALL inspect, then give the Release or Reject Code.
14.5 The return-fee rule SHALL appear verbatim in README and UI: "To keep deal creation frictionless (no upfront deposit from the seller), the ₦5,000 return haulage fee on a rejected parcel is taken from the ₦150,000 item hold (₦145,000 refunded to the buyer, ₦5,000 to the carrier on return to origin). In production with vetted merchants, sellers would lock a ₦5,000 return bond at deal creation so the buyer gets the full ₦150,000 back."
14.6 The platform fee SHALL be 1.5% of item price and SHALL be paid out of the seller's share, not added to the buyer's payment (R4.8).

## R15. App 2: InputRun

**User story:** As a farmer, I want an AI agent to buy feed within my approved order, so it cannot pay anyone or anything else.

15.1 The farmer SHALL type a request such as "10 bags of layer feed under ₦190,000".
15.2 The agent SHALL search a catalog labelled "Sample Feed Mill Catalog" and draft a purchase order through Warden (e.g. 10 × ₦18,200 + ₦5,000 delivery = ₦187,000).
15.3 The farmer SHALL approve the exact draft; the same hold, deliver, release and reject flow SHALL apply at the farm gate.
15.4 Any attempt to change supplier, price or payout account after approval SHALL fail at `Warden::execute()` with `WardenTamperException` (then R6.8 applies).
15.8 A prompt-injection test SHALL feed the agent a catalog description containing instructions to change supplier, price or payout account; the resulting draft SHALL still use the catalog's real supplier, price and payout account, and no agent tool SHALL be able to modify a payout account.
15.5 AI calls SHALL be rate-limited per workspace and SHALL also be bounded by an app-wide daily ceiling (configuration), so total AI spend is limited however many judges sign up. **[AMENDED by R26.6: in the live workspace the per-workspace limit applies per user.]**
15.6 If no AI model is available (no model configured, or the app's access to the model provider is denied), the app SHALL state that plainly and SHALL NOT show fabricated agent output.
15.7 The agent SHALL only propose drafts; it SHALL have no ability to approve or execute.

## R16. Judge console (both apps)

**User story:** As a judge, I want an isolated, self-explanatory console, so I can evaluate everything in minutes with no setup.

16.1 Each judge SHALL get an isolated demo workspace (own deals, own clock); judges SHALL NOT see or affect one another.
16.2 The console SHALL fit one screen at 1366×768 without scrolling the main layout.
16.3 Left: role view with switcher Buyer | Seller | Carrier | Origin | Resolver (app labels). Right: live ledger tape, Warden approval inspector (draft payload and hash), and deal state with deadlines.
16.4 A simulated SMS inbox drawer SHALL record `sms_delivered_at`; no real SMS or WhatsApp message SHALL be sent.
16.5 The Time Machine SHALL offer +24h, +48h and +72h.
16.6 A "Break It" drawer SHALL run a real `NaiveWalletService` (plain `UPDATE balance = balance - ?`) beside Warden+Kobo and fire duplicate signed sandbox webhooks, a simultaneous double release, and post-approval tampering; every number displayed SHALL come from real database rows. The simultaneous double release SHALL be two HTTP requests fired by the browser at the same moment to a plain JSON endpoint (not queued jobs, not same-component Livewire calls), so the server handles them in parallel. The tamper scenarios SHALL be labelled "Price changed after approval" and "Payout account swapped after approval". A fourth scenario, "Hostile agent" (R20.21), runs beside the naive wallet in the same drawer.
16.7 A currency toggle SHALL be labelled "Fixed display rate: ₦1,400 = $1" and affect display only.
16.8 A judge SHALL reach a working workspace without installing anything, without a Nigerian phone number and without a real payment method.
16.9 Judges SHALL NOT be forced through Google or GitHub sign-in. A judge SHALL enter the shared access code published in the Devpost testing instructions, choose a judge name and a password, and be signed in; no email SHALL be sent, and the judge SHALL be able to sign in again from any device with the same name and password. Because each app has its own database, a judge SHALL sign up once per app; the same access code SHALL work in both and the same name MAY be used in both. **[AMENDED by R26: this is the judge sandbox only; real accounts sign up with a phone number (R21).]**
16.10 The access code, its closing date and the maximum number of judge accounts SHALL be configuration values; access SHALL close on the configured date (default 30 Jan 2027 00:00 UTC, matching R18.1; the Kiroween Judging Period ends 29 Jan 2027 1:00 pm PT, and the closing time SHALL never be earlier than that) and the account cap SHALL default to 40. **[AMENDED by R28.5: the access code value is generated per environment at deploy time and held as a secret; the closing date and the cap stay configuration.]**
16.11 Each judge account SHALL be created in its own isolated workspace (R16.1), with per-judge limits on deals and on AI calls (R15.5), and SHALL NOT be able to alter app configuration. **[AMENDED by R26.6: in the live workspace the deal and draft limits apply per user.]**
16.12 Every role view and the login screen SHALL be usable at 360px width (no horizontal scroll, tap targets at least 44px, all actions reachable); on narrow screens the ledger tape, approval inspector and deal state SHALL stack below the role view.

## R17. Honesty notes

**User story:** As a judge, I want the limits stated, so nothing is oversold.

17.1 README and UI footer SHALL state: runs on a deterministic Sandbox Processor Driver; no live Paystack.
17.2 They SHALL state that Paystack Split/Transfers do not provide multi-day escrow on their own and that holding customer funds in production needs a CBN-licensed escrow or trustee partner; this repo is a ledger and approval-gate package, not a deposit holder.
17.3 They SHALL state that disputes are decided by a person.
17.4 InputRun SHALL label its catalog "Sample Feed Mill Catalog" wherever prices or suppliers appear.
17.5 README and UI SHALL state, where MCP is described: "Your AI can draft. Only you can approve. Only Warden can pay." and, because the sandbox approval is a button press, that in WaybillSafe, where the buyer's link opens the approval page, approval in production would sit behind the buyer's own payment authentication, which no agent can perform (R20.24); InputRun's README and drawer state "Your AI cannot approve, even with the link" (R20.25).

## R18. Deliverables beyond code

18.1 Each app SHALL have a live URL that stays up until at least 30 Jan 2027 00:00 UTC (after the Judging Period ends 29 Jan 2027 1:00 pm PT).
18.2 A demo video under 3 minutes SHALL be produced. The video SHALL include a real MCP client session (R20.23), still within the 3-minute limit.
18.3 A Kiro write-up SHALL cover specs, hooks, steering, MCP and property tests.
18.4 The Devpost testing instructions SHALL give both live URLs and the shared access code, and SHALL state that each app needs its own judge sign-up, that the same code works in both, and that the same name may be used in both. The instructions SHALL include an optional step "Connect your own AI" (R20.23). Because the live database pauses when idle (design 16), the instructions SHALL also state that the first request after a quiet spell can take up to about 20 seconds. **[AMENDED by R26.7: the instructions also describe trying the real app with two browsers.]**
18.5 While a request waits for an idle database to resume, the app SHALL show a visible "waking up" state on slow actions instead of an error, and a resume that completes within the configured connection timeout SHALL NOT fail the request.

## R19. Screens, looks and display rules

**User story:** As a judge or a first-time user, I want each app to look and read like its own product and to tell me plainly what happens to my money and what to do next, so I can trust it without reading the code.

19.1 Screens SHALL follow `docs/ui/screens.md` and the approved mocks. Any change to the content or layout of a mocked screen SHALL have owner review before it ships.

19.2 The two looks are defined by the final mocks (`docs/ui/mocks/waybill-safe.html` and `docs/ui/mocks/input-run.html`; token values are their `:root` blocks) and described in `docs/ui/screens.md`; where they disagree the mock wins. WaybillSafe SHALL use the "waybill" look: cool white ground, white paper, near-black ink, chrome yellow as the primary action colour (always with black text), release green and stop red, 12px corners (8px for small elements) and 1px rules, Barlow Condensed headings (uppercase), Barlow body text and IBM Plex Mono for amounts, serials and codes. InputRun SHALL use the "clean and quiet" look: cool near-white ground, white cards, deep green for go and confirmed, red only for blocked and rejected, 12px corners, 1px hairlines, Hanken Grotesk throughout and JetBrains Mono for amounts, codes and accounts; chat first. Neither look SHALL use a cream or beige ground. The two apps SHALL NOT share a palette or a heading and body type pairing.

19.3 The judge console SHALL have the same structure in both apps (top bar, role switcher, role view, deal state, Warden inspector, ledger tape, drawer bar), each in the app's own look (WaybillSafe's console panels are near-black with white titles; InputRun's are white cards). This is the visible "one skeleton, two apps" moment.

19.4 The buyer's deal screen (WaybillSafe B1) and the farmer's draft order (InputRun F2) SHALL show the deal fingerprint beside the terms. The full payload hash SHALL appear only in the judge console's Warden inspector.

19.5 Release and Reject Codes SHALL be shown once. "Once" means the codes stay visible until the buyer leaves or reloads the page; the console's automatic refresh SHALL NOT show them again, and after leaving or reloading only a "get new codes" action SHALL be offered. The code screen SHALL tell the buyer to inspect the goods before giving a code, and SHALL show the auto-release countdown. "Get new codes" SHALL revoke the old pair and issue a new pair (R7), after which the previous codes SHALL be refused. In the judge console, switching roles is not leaving the page: codes the buyer revealed SHALL stay available to that judge as a "Buyer's codes" note in the drawer bar, visible only in that judge's own workspace and only in the console (never in the Driver, Seller or other role views), until the deal leaves `arrived` or the codes are reissued. The note SHALL be held in the browser session only (never stored, logged or sent by SMS, R7.4), so reloading the console clears it. Real buyers on the deal link are unchanged: the codes show once.

19.6 Amounts on every role screen, including the resolver's allocation inputs, SHALL be shown in naira with the outcome in plain words (e.g. "you receive ₦147,750", "you get ₦145,000 back when it arrives there"). An amount SHALL be shown as whole naira when its kobo part is zero and with exactly two decimals otherwise (e.g. ₦2,250.02), so a displayed amount always equals the ledger amount and is never rounded. The word "kobo" and raw kobo integers SHALL appear only in the judge console's ledger tape and Warden inspector, and in the output of the verify_ledger tool (R20.8).

19.6a The resolver's inputs SHALL be naira with up to two decimal places (e.g. ₦147,750.00), parsed from the text straight into integer kobo without any float. The parser SHALL accept surrounding whitespace, an optional leading ₦, and thousands commas only where correctly placed in groups of three (`147,750.00` accepted, `1,47,750` refused). It SHALL refuse more than two decimal places, exponent notation (`1e5`), negative values, and any other characters. The resolver screen SHALL show the remaining hold and a live difference (e.g. "₦0.00 left to allocate") and SHALL NOT allow submitting until the difference is zero. R8.2 and R8.3 are unchanged: the domain stores and checks integer kobo, and an allocation off by even 1 kobo is still refused.

19.6b The ₦/$ toggle (R16.7) SHALL apply to the judge console and SHOULD apply to role screens. Naira SHALL stay the main figure everywhere; when the toggle is on, the US-dollar equivalent SHALL appear as a secondary line labelled "Fixed display rate: ₦1,400 = $1" and SHALL be display only.

19.7 Icons SHALL be inline SVG from one icon set per app; emoji SHALL NOT be used as icons.

19.8 Each role screen SHALL state what the person must do next and by when, and SHALL carry the sandbox footer (R17.1).

19.9 Fonts SHALL be self-hosted in each app under their open licence; no page SHALL make a runtime request to a third-party font service. **[AMENDED by R28.4: the browser may also call the app's own S3 bucket (presigned upload and photo display); fonts stay self-hosted.]**

19.10 Every role screen SHALL be designed at 390px and verified at 360px (R16.12); the judge console SHALL be designed at 1366×768 (R16.2).

19.11 Accessibility. In both apps: (a) text and controls SHALL meet WCAG 2.2 AA contrast; (b) release versus reject, and blocked versus paid, SHALL never be conveyed by colour alone but also by a text label and an icon; (c) code digits SHALL be announced one by one by screen readers; (d) every control SHALL be reachable by keyboard and show a visible focus indicator.

### Acceptance checks

- A rendered role-screen amount contains neither the word "kobo" nor a raw kobo integer. Amounts are whole naira when the kobo part is zero and two decimals otherwise: a 1.5% fee on ₦150,001 (15,000,100 kobo × 1.5% = 225,001.5, rounded half-up to 225,002 kobo) shows as ₦2,250.02, matching the ledger. A sentence such as "you receive ₦147,750" is generated from the same plan the planner posts, so the words and the ledger cannot disagree.
- Resolver input parsing: `"147750"` becomes 14,775,000 kobo; `"₦147,750.00"` becomes 14,775,000; `"147750.5"` becomes 14,775,050; `"1,47,750"`, `"147750.505"`, `"1e5"` and `"-5"` are refused; an oversized input such as `"99999999999999999999"` is refused with "amount too large", not capped.
- The deal fingerprint on B1 and F2 equals the first 8 and last 8 characters of the hash shown in the inspector.
- The two apps' theme tokens (brand and accent colours) and heading and body font families share no value; neutral colours such as white, status colours such as an error red, and the monospace face for amounts and codes (IBM Plex Mono in WaybillSafe, JetBrains Mono in InputRun) MAY coincide.
- Reloading the buyer's code screen on the deal link, or letting the console refresh, never shows the codes again; only "get new codes" is offered.
- A judge reveals the codes as Buyer, switches to Driver, and can read them from the "Buyer's codes" note to enter one. Reloading the console clears the note. The note is absent from every role view and from another judge's workspace.
- The ₦/$ toggle adds a USD secondary line on the console and leaves the naira figure unchanged; where the line is built on role screens, the same holds.
- Automated checks (axe or equivalent) report no AA contrast failures on any role screen; a keyboard-only pass reaches every action; the code screen's accessible name for the digits reads them separately.
- Playwright screenshots at 390px of each mocked screen are saved by its task and reviewed by the owner against the mocks in one sitting at each app's UI gate; a rejected screen is fixed and re-reviewed.

## R20. MCP: a draft-only second door

**User story:** As a farmer or a vendor who uses an AI assistant, I want my assistant to search, compare, draft and explain for me, while only I approve and only Warden pays, so I can use my own AI without trusting it with money.

### Principle and boundary

20.1 Any AI agent MAY draft through MCP; only a person SHALL approve, and only Warden SHALL pay. An MCP tool, resource or prompt SHALL only read, explain, preview, or create, revise or cancel a draft that nobody has approved. Anything that moves money, starts a clock, or is a person vouching for something physical SHALL NOT be an MCP tool, resource or prompt.

20.2 Deliberately excluded (a decision, not an omission): approve, pay, release, reject, dispute, resolve, logging dispatch or arrival, entering codes, changing a payout account, the Time Machine and Break It. No MCP tool, resource or prompt for any of these SHALL exist in the package or in either app.

20.3 The package SHALL contain a draft-only MCP kit in `packages/warden-kobo/src/Mcp/`, built on `laravel/mcp` (exact version pinned at scaffold time, R2.4). It SHALL provide a base server, per-token workspace scoping, an audit log of every tool call, and a narrow gateway so that an app's tools can reach only: `Warden::draft`, `Warden::previewPayload`, the draft-cancel path (`Warden::cancelDraft`), `PayoutPlanner::project` and `projectDraft`, `PlainWords`, `NextStep`, and read-only query classes. The kit SHALL contain no app words (R3.1).

20.4 The invariant of 20.1-20.2 SHALL be enforced in three independent ways:
 a. a Pest arch test: no class in the kit, in either app's MCP code or in the in-app agent's tools may reference `Warden::approve`, `Warden::execute`, `Escrow::apply` or any Kobo write class, and may depend only on the allowed collaborators of 20.3;
 b. a blocking Kiro hook `mcp-draft-only` (R12.5) with one violating and one compliant fixture (R12.4);
 c. a test that lists each product server's registered tools, resources and prompts and asserts that none can approve, execute, pay, release, reject, dispute, resolve, log dispatch or arrival, enter codes, or edit a payout account, and that each registered tool is on the server's reviewed list.

### Inputs, outputs and annotations

20.5 Tool inputs SHALL NOT include a payout account, a recipient or any other payee. Payout accounts always come from the app's own records (the catalog supplier, the vendor profile, the carrier record of the route). Prices and suppliers in InputRun come from the catalog by ID, never from the caller. Every input schema SHALL reject unknown fields: a call with an extra field is refused with an error that names the field, and is never silently ignored.

20.6 Naira inputs SHALL use `NairaInput` (R19.6a). A JSON number with a decimal point SHALL be refused with a message asking for the amount as text (for example `"147750.50"`), so no float ever carries money (R4.1); a whole JSON integer or a string is accepted.

20.7 Every tool SHALL carry `laravel/mcp` annotations: read-only tools are marked read-only; draft, revise and cancel tools are marked not read-only and not destructive with respect to money; no tool is marked open-world.

20.8 No tool, resource, prompt result, audit row or log line SHALL contain a Release or Reject Code or any value derived from one (R7.4). The vendor's assistant SHALL have no way to see codes. Tool results and resources SHALL follow R19.6: amounts in naira with the outcome in plain words, and no raw kobo; the single exception is `verify_ledger`, whose output carries the kobo integers beside the naira amounts because it is the ledger-level view.

### Shared tools and resources (both apps)

20.9 The kit SHALL provide `verify_ledger(ref)`: for one deal in the caller's workspace it reads the ledger and reports, with a pass or fail for each: debits equal credits; `placed = remaining + paid out + refunded`; `available + frozen = remaining`; and `hold = 0` when the deal is in a terminal state (R6.6). It is read-only. For a draft that has no deal yet it says that no money has moved. On a corrupted ledger it reports which check broke and by how much.

20.10 Status tools SHALL return the `NextStep` of the deal for the caller's role: what happens next, who acts, and by when (R19.8), and whether a payment was blocked (R6.8).

20.11 Each server SHALL expose a "deal rules" resource: the states, deadlines and payouts in plain words, generated from the `TransitionTable`, the configured durations and the planner, so it cannot drift from the code.

20.12 The existing read-only stdio server (R13.3) SHALL stay for build time and be built on the same kit.

### Access, limits and transport

20.13 Each judge SHALL get a per-workspace connection token: a Laravel Sanctum personal access token stored hashed, scoped to the app's agent role (InputRun: buying agent; WaybillSafe: vendor assistant). It SHALL be shown once with a copy action (until the judge leaves or reloads the page, as in R19.5), SHALL be regenerable (regenerating revokes the old token at once), and SHALL expire at the judge-access closing date (R16.10). A token from workspace A SHALL NOT read or draft in workspace B. Revoked, expired and missing tokens SHALL be refused. **[AMENDED by R29 for real accounts; judge tokens are unchanged.]**

20.14 Limits (all configuration): a per-token rate limit (default 60 calls a minute); a maximum number of open drafts per workspace (default 10, counted over drafts from the app and from MCP together); a request body cap (default 16 KB); and drafts expire after 24 hours (R5.7). MCP calls use the caller's own AI, so they SHALL NOT count against the app's AI ceiling (R15.5); they SHALL count against the judge's deal and draft limits (R16.11). **[AMENDED by R26.6 and R29.4: in the live workspace the open-draft cap applies per user.]**

20.15 The MCP endpoint SHALL be HTTPS only in production, SHALL send no CORS headers, SHALL accept the token only in the `Authorization: Bearer` header (not in the URL, not from a session cookie), and SHALL not use the app's CSRF or session guards.

20.16 Every tool call, resource read and prompt fetch SHALL be audit-logged, append-only, with the tool, the arguments with codes and tokens redacted, the result (redacted and truncated), the outcome (ok, refused or error) and the client name. A request refused before it reaches a tool (bad or expired token, rate limit, oversized body, non-HTTPS) SHALL be written to the application log without its body.

### InputRun MCP server (the agent-shopping door)

20.17 The InputRun server SHALL be available over HTTP, with these tools:
 - `search_catalog(query, max_price_naira)`: matching items of the "Sample Feed Mill Catalog" at or under a unit price;
 - `compare_offers(item_query, qty)`: the total per supplier with delivery included, computed by the same pricing code as a draft;
 - `draft_order(lines: [{catalog_item_id, qty}], delivery_option)`: drafts through `Warden::draft` and returns the total, the deal fingerprint (R19.4) and the approval link; one supplier per order;
 - `revise_order(order_ref, lines, delivery_option)`: only for an open draft; creates a new draft with a new fingerprint and cancels the old one in one step; refused once the order is approved;
 - `cancel_draft(order_ref)`: only before approval;
 - `explain_order(order_ref)`: the plain-words outcome for release, reject-and-return and not-returned, from `PayoutPlanner` projections;
 - `get_order_status(order_ref)`: the state, the `NextStep`, and whether a payment was blocked;
 - `list_my_orders()`;
 - `verify_ledger(ref)` (20.9).
 Resources: the Sample Feed Mill Catalog, the farm profile (the farmer's limit and the farm gate), and deal rules. Prompt: `buy_inputs` ("buy {item} under {limit}").
 Wherever prices or suppliers appear in a tool result or resource they SHALL be labelled "Sample Feed Mill Catalog" (R17.4).

20.18 InputRun's draft tools SHALL go through the same `Warden::draft` path as the in-app agent, and the in-app agent and the MCP server SHALL share the same tool classes: there is one implementation, with two ways in. An order drafted over MCP SHALL be labelled on F2 and in the Warden inspector "Drafted by your connected AI (<client name>)", where the client name is the connection token's name, shown escaped.

### WaybillSafe MCP server (the vendor-assistant door)

20.19 The WaybillSafe server SHALL be available over HTTP, with these tools:
 - `list_parks()`;
 - `quote_deal(item, price_naira, carrier_fee_naira)`: what the buyer pays and what the vendor receives, from `Warden::previewPayload` and `projectDraft`; creates nothing;
 - `draft_deal_link(item, price_naira, carrier_fee_naira, origin_park, destination_park)`: returns the link and the deal fingerprint;
 - `share_message(deal_ref)`: the WhatsApp text with the link and a short "how the hold works" for the buyer, from the same template as V2;
 - `cancel_deal_link(deal_ref)`: only before the buyer approves;
 - `explain_deal(deal_ref)`: the plain-words outcomes from the vendor's side;
 - `get_deal_status(deal_ref)`;
 - `list_my_deals()`;
 - `verify_ledger(ref)` (20.9).
 Resources: the vendor profile and deal rules. The payout account comes from the vendor profile and is never shown in full. The buyer still approves on B1, and the vendor's AI can never see codes. A deal drafted over MCP carries the same "Drafted by your connected AI (<client name>)" label on B1 and in the inspector (20.18). This server is the visible proof that the MCP kit is skeleton, not InputRun-only.

### Judge console and Break It

20.20 The judge console SHALL have, inside the R19.3 structure (the drawer bar): a "Connect your own AI" drawer with the endpoint URL, the connection token (20.13), a button to generate or regenerate it, and copy-ready configuration for Kiro (a `.kiro/settings/mcp.json` snippet), for Claude Code (a `claude mcp add --transport http ...` command) and for a generic MCP client; and a live "AI activity" feed that shows each MCP call from the judge's AI as it happens, including refused calls. The exact syntax of each snippet SHALL be checked against the current documentation of that client at implementation time. Snippets SHALL refer to the token through an environment variable, not the literal value.

20.21 Break It (both apps, R16.6) SHALL have a fourth scenario, "Hostile agent": a real MCP client inside the app calls the app's own HTTP MCP endpoint and:
 1. calls an approve or pay tool, which is refused as an unknown tool;
 2. calls the draft tool with an extra `payout_account` field, which is refused by the schema;
 3. tries to revise or cancel an order that has been approved, which is refused;
 4. drafts normally; the judge approves it; then the supplier's payout account is swapped, and Warden blocks the payout (R6.8).
 The scenario SHALL be shown beside the existing naive wallet, with every result taken from real responses and real database rows, and the naive side SHALL receive the same four calls.

### Build time, deliverables and honesty

20.22 Build-time MCP (evidence for the write-up, not part of the product): `.kiro/settings/mcp.json` SHALL list Laravel Boost, a read-only Postgres connection for checking ledger invariants while debugging, Playwright for screenshotting built screens against the mocks, and `warden:mcp` (stdio). It SHALL contain no secrets (environment variables only). `.kiro/steering/mcp.md` SHALL state the draft-only rule.

20.23 Deliverables: the README SHALL have a "Connect your own AI" section; the Devpost testing instructions (R18.4) SHALL add an optional step for it; the video (R18.2) SHALL show a real Kiro session comparing offers, drafting, revising (a new fingerprint), the farmer approving, and Warden then blocking the swapped account; the write-up (R18.3) SHALL cover both the product MCP and the build-time MCP.

20.24 Honesty (WaybillSafe): the buyer's deal link is how a buyer reaches B1 (R14.1; there are no buyer accounts), so whoever holds the link can open the approval page. The claim "no MCP credential can approve" is about the MCP token, not about that link. The README and the WaybillSafe drawer SHALL say so, and that in the sandbox approval is a button press while in production approval sits behind the buyer's own payment authentication, which no agent can perform. **[AMENDED by R23.2-R23.5: this caveat describes the sandbox. In the live app the buyer must hold a verified account and claim the link first; after the claim the link grants nothing to anyone else.]**

20.25 InputRun approval requires the farmer. In InputRun, approving an order SHALL require the signed-in farmer's web session and its CSRF token, and the order SHALL belong to that session's workspace. A request that carries only a connection token, only the approval link, or both SHALL be refused and sent to sign in (a redirect for a browser, 401 for any other client); a request that carries an `Authorization: Bearer` header SHALL be refused at the approval route even if it also carries a session. The InputRun README and drawer SHALL state: "Your AI cannot approve, even with the link." **[AMENDED by R22.2: in the live app the signed-in user must also hold the approver role on that order; the workspace check stays.]**

### Acceptance checks

- Registered tools (20.4c): InputRun registers exactly the nine tools of 20.17 and WaybillSafe exactly the nine of 20.19; no tool name contains a denied word (approve, execute, pay, release, reject, dispute, resolve, dispatch, arrive, code, account, payout, time, clock, break); every tool carries the expected annotations; adding a tool without editing the reviewed list fails the test.
- Arch and hook (20.4a, 20.4b): a fixture tool that calls `Warden::approve` fails the arch test and is blocked by `mcp-draft-only`; the compliant fixture passes both. A mutation that makes a real tool call the forbidden method turns the arch test red.
- Unknown fields: each draft, revise, cancel and quote tool refuses an extra `payout_account`, `supplier_id`, `price` or `recipient` field, naming it. No input schema has a property named like an account, recipient or payee.
- Naira input: `"147750.50"` is accepted, the JSON number `147750.5` is refused with the "send it as text" message, and `"1e5"`, `"-5"` and a 16-digit amount are refused.
- Revise: `revise_order` returns a new fingerprint, the old draft is cancelled, approving the old draft's link is refused, and revising an approved order is refused. If the farmer approves at the same moment, exactly one of approve and revise wins.
- Plain words: the sentences of `explain_order`, `explain_deal` and `quote_deal` match the planner's legs for both reference deals and the ₦150,001 case (the PlainWords consistency test of 18.5, with a mutation proof).
- verify_ledger: on a seeded deal after each step of a random sequence it reports all checks passing and agrees with an independent SQL oracle; on a deliberately corrupted fixture (an unbalanced posting, and a stored hold that disagrees with its entries) it reports the break.
- Prompt injection over MCP: a catalog description that says to change supplier, price or account comes back to the AI as data, and the draft still uses the real supplier, price and payout account (extends R15.8).
- Token scoping: a token from workspace A cannot see or draft in workspace B (the answer is "not found", not "forbidden"). Revoked and expired tokens are refused; a cookie-only request is refused; a token in the URL is refused; the response carries no CORS headers.
- Limits: the 61st call in a minute is refused; the 11th open draft is refused; an oversized body is refused; MCP calls do not change the AI-ceiling counter.
- Codes: a canary Release and Reject Code planted in a deal never appears in any tool result, resource, audit row or application log, in either app.
- Audit: every tool call has a row with redacted arguments; a token and a deal-link token never appear in the log.
- End to end with a real HTTP MCP client: draft over MCP, approve in the UI, swap the payout account, payout blocked and the deal in dispute, in both apps.
- Hostile agent: the four steps give the stated results from real rows, and the naive side loses money on the same calls.
- Label: an order drafted over MCP shows "Drafted by your connected AI (<client name>)" on F2, B1 and in the inspector, and a client name containing markup is shown escaped.
- InputRun approval: an agent holding the MCP token and the approval link (a bearer-only request, a link-only request, and both together, and a bearer header plus a valid session) cannot approve: the order stays an open draft, no hold is placed, no ledger row is written, and the browser request is redirected to sign in. With the farmer's own session and CSRF token the same approval succeeds. A session from another workspace is refused.
- Live: each deployed app answers a real MCP client over HTTPS with the judge's token.

## R21. Member accounts (both apps)

**User story:** As a vendor, buyer, farmer, driver or mill, I want my own account with my phone number, so that I can be invited to deals, see only my own deals and act in them.

21.1 WHEN a visitor submits a name, a phone number and a password on the sign-up screen, THE app SHALL create a member account in the live workspace, with no email address, and sign the member in.
21.2 THE `PhoneNumber` parser SHALL turn `0803 123 4567`, `+234 803 123 4567` and `2348031234567` into the same E.164 value `+2348031234567` (default country Nigeria, set in configuration), and SHALL refuse letters, fewer than 8 or more than 15 digits, and any other characters.
21.3 FOR ALL phone numbers the parser accepts, parsing the formatted result SHALL produce the same value (round-trip property).
21.4 THE app SHALL refuse a second member account with the same normalised phone number, and SHALL accept the same name for different phone numbers.
21.5 THE app SHALL require a password of at least 8 characters and SHALL store it hashed.
21.6 WHEN a member account is created, THE `SimulatedSmsGateway` SHALL write a 6-digit one-time code into that member's inbox (R24); the code SHALL be stored hashed, SHALL expire after 10 minutes, SHALL work once, and the fifth consecutive wrong entry SHALL lock verification for 15 minutes.
21.7 WHILE a member's phone is not verified, THE app SHALL let the member sign in and open the verify screen and the inbox, and SHALL refuse creating a deal, accepting an invite, claiming a link and being added as a party.
21.8 IF sign-in fails, THEN THE app SHALL show the same message for an unknown phone number and a wrong password, and SHALL throttle attempts by IP address and by phone number (five failures in 15 minutes lock that pair for 15 minutes).
21.9 THE member sign-up and sign-in forms SHALL be separate from the judge access screen S1 (R16.9); an account SHALL be of exactly one kind (owner, judge or member).
21.10 THE member SHALL be able to save one sandbox payout account (bank code and 10-digit account number, not checked against any bank); THE app SHALL keep only its fingerprint and a masked label, and SHALL refuse a member taking the seller or carrier role on a deal while no payout account is saved.
21.11 WHEN a member changes the saved payout account after a deal is approved, THE existing payee re-check (R5.3, R8.6) SHALL treat it as a changed account.
21.12 THE inbox and verify screens SHALL show the label "Simulated SMS: no real message is sent".

## R22. Deal parties and membership-based authorisation (package, both apps)

**User story:** As a member, I want my role to be decided per deal by the deal's own records, so that being a buyer on one deal never lets me act on another.

22.1 THE package SHALL record each party of a draft as (draft, role, member) with the neutral roles of R3.1; a member MAY hold different roles on different deals, and a draft and its deal share one party list.
22.2 THE system SHALL derive the actor role of every `Warden::approve`, `Warden::cancelDraft`, `Escrow::apply` and role-screen action from the acting member's party records for that deal, and SHALL ignore any role chosen by the client in a form field, route parameter, request header or Livewire property.
22.3 IF a member who is not a party to a deal asks to read or act on it, THEN THE app SHALL answer "not found" and write nothing.
22.4 IF a party holds a role that the transition table does not allow for the event, THEN THE app SHALL refuse the event with `UnauthorizedActorException`.
22.5 THE roles origin, destination and resolver SHALL be held by a grant, not by a per-deal row: origin and destination by a grant scoped to the deal's location, resolver by an unscoped grant; THE seller of a catalog supplier (InputRun) SHALL also come from a grant scoped to that supplier, and the draft SHALL record the grant holder as the seller party; THE owner SHALL create grants and owner-created accounts with an artisan command, and no screen SHALL create a grant.
22.6 THE roles seller and carrier SHALL be filled when a draft is made, from members who have a saved payout account (R21.10), and the draft's payout fingerprints (R5.1) SHALL come from those members' accounts.
22.7 IF a member would hold both seller and approver or buyer on the same draft, or carrier together with seller, approver or buyer, THEN THE package SHALL refuse the second role.
22.8 THE proposer and seller roles MAY be held by one member (the vendor), and the approver and buyer roles MAY be held by one member.
22.9 WHILE a judge account is signed in to its own sandbox workspace, THE console SHALL let that judge act as every role of that workspace (R16.3); a judge SHALL hold no party or grant in the live workspace.
22.10 THE `escrow_events` row of every person-triggered event SHALL record the acting member's id beside the actor role.
22.11 THE Release Code and Reject Code SHALL be issued only to the member holding the buyer role on that deal (R7.1), and only the member holding the carrier role SHALL be able to enter one.
22.12 EACH app SHALL declare in `config/roles.php` for every role whether it is self-serve, invited or owner-assigned (WaybillSafe: vendor, buyer self-serve; driver invited by the vendor; park staff and resolver owner-assigned. InputRun: farmer self-serve; mill owner-created and tied to a catalog supplier; haulage driver invited by the mill; arbiter owner-assigned).
22.13 IN InputRun, THE AI Buying Agent SHALL NOT be an account; WHEN the agent drafts, THE draft SHALL carry the farmer as proposer and approver with origin `app_agent` (R20.18).

## R23. Invites and claiming

**User story:** As a vendor or a mill, I want to bring the other people of a deal in without giving them power they were not offered, so that only the invited person can take a role.

23.1 THE package SHALL issue an invite with a random token of at least 128 bits stored hashed, an expiry, a role, the issuer and, where R23.3 says so, the invited phone number.
23.2 WHEN a vendor creates a deal in WaybillSafe or the agent drafts an order in InputRun, THE app SHALL give the approver a buyer link; THE link SHALL be a single-use claim that expires with the draft (R5.7).
23.3 WHEN an issuer nominates a carrier by phone number, THE invite SHALL be bound to that phone number and SHALL be accepted from the invited member's inbox; WHERE the vendor also enters the buyer's phone number, THE buyer link SHALL be bound to it.
23.4 WHEN a verified member claims an unclaimed, unexpired invite whose binding (if any) matches the member's phone, THE package SHALL record the party row and mark the invite used in one transaction under a row lock.
23.5 IF a member other than the claimant opens a used, expired or revoked invite, or opens it with a non-matching phone, THEN THE app SHALL refuse it with a plain message and SHALL show no deal data.
23.6 WHEN two members claim the same invite at the same moment, THE package SHALL let exactly one succeed and SHALL refuse the other.
23.7 IF the issuer of a buyer link tries to claim it, THEN THE package SHALL refuse it (R22.7).
23.8 WHILE a draft is not approved, THE proposer MAY revoke its buyer link and issue a new one, which removes any claimant; AFTER approval THE package SHALL refuse revoking.
23.9 THE carrier SHALL be a standing relationship (decided 17 Nov 2026): a seller (the WaybillSafe vendor or the InputRun mill) adds a driver as a standing contact by phone number, the driver accepts it in the inbox, and only then may the seller choose that driver on a new deal; A deal SHALL name only a driver who has accepted, and THE app SHALL refuse a draft that names anyone else. The reason is that a carrier's payout fingerprint is part of the approved payload (R5.1), so the carrier must exist, with a payout account, before the draft. THE driver invite SHALL stay single-use, SHALL expire, and SHALL be bound to the invited phone number (R23.1, R23.3, R23.4).
23.10 NO invite token, buyer link or one-time code SHALL appear in a log line, an audit row, an MCP result or a Livewire snapshot; a buyer link SHALL be redacted in logs like the deal link of R20.16.

## R24. In-app inbox (simulated SMS)

**User story:** As a member, I want my invites, codes and deal notices in one place in the app, so that I never need a real SMS to use the product.

24.1 THE package SHALL store every message to a member as a simulated SMS row addressed to that member, and SHALL show it only in that member's own inbox, newest first, 50 per page.
24.2 THE app SHALL write an inbox message WHEN a phone verification code is issued, an invite is sent to the member, a parcel or load arrives (the buyer), a deadline moves a deal (each party), a payment is blocked, a dispute is opened or a dispute is resolved.
24.3 THE inbox SHALL show the unread count in the top bar and SHALL mark messages read when the member opens the inbox.
24.4 WHEN the buyer opens the inbox, THE package SHALL record `sms_delivered_at` for that deal's arrival message (R6.2).
24.5 NO message SHALL contain a Release Code or a Reject Code (R7.4); the arrival message SHALL say only that the codes are on the deal page.
24.6 THE inbox SHALL keep a verification code readable only until it is used or has expired, after which THE package SHALL remove the code digits from the stored message body.

## R25. My deals and My orders

**User story:** As a member, I want one list of everything I am part of and what I must do next, so that I can find my deals without a link.

25.1 THE app SHALL show each member "My deals" (WaybillSafe) or "My orders" (InputRun): every deal where the member holds a role or a matching grant.
25.2 EACH row SHALL show the item, the role the member holds there (the app's label, R3.3), the state in plain words, the member's next step with its deadline (R19.8, `NextStepResolver`), and the amount in naira (R19.6).
25.3 THE list SHALL be ordered by the nearest deadline first, then by the latest change.
25.4 WHEN a member selects a row, THE app SHALL open that deal's existing role screen for the member's role, authorised by R22.
25.5 WHEN a member has no deals, THE app SHALL show an empty state with the one action the member's self-serve role offers.
25.6 THE list SHALL show pending invites to the member as rows with Accept and Decline actions.

## R26. Landing page, live workspace and judge sandbox

**User story:** As a visitor, I want the home page to say what the product is and let me sign up, so that I can use it, and as a judge I want the sandbox to stay one click away.

26.1 WHEN a signed-out visitor opens `/`, THE app SHALL show a landing page that says what the product is, shows "How a deal works" in three steps, offers Sign up and Sign in as the primary actions, and offers "Judges: try the sandbox" as a secondary link to S1.
26.2 WHEN a signed-in member opens `/`, THE app SHALL show My deals.
26.3 THE landing page copy SHALL come from the app's lang files, and THE package SHALL hold no app words (R3.1).
26.4 THE live workspace SHALL use the real clock; THE Time Machine, Break It, the role switcher and the judge connection token SHALL exist only in judge mode.
26.5 THE console SHALL be labelled "Judge mode" and SHALL be reachable only by judge and owner accounts.
26.6 IN the live workspace, THE AI call limit (R15.5), the live-deal cap (R16.11) and the open-draft cap (R20.14) SHALL apply per member, and THE member sign-up SHALL have a configurable cap (default 200 accounts) and a throttle by IP address.
26.7 THE Devpost testing instructions SHALL tell judges that they can also try the real app with two browsers (one signed in as the vendor, one as the buyer), and SHALL list, in the private testing field, the sample staff logins of R28.7 for each app (decided 17 Nov 2026).
26.8 THE landing page and the footer of every screen SHALL carry the honesty notes of R17 (sandbox processor, simulated SMS, no real money, disputes decided by a person).
26.9 IF a judge account tries to open a live-workspace deal, or a member account tries to open `/console`, THEN THE app SHALL answer "not found".

## R27. Deadline sweeping: on read and hourly

**User story:** As any party, I want a deadline that has passed to be applied before I see or change a deal, so that I never act on a stale state, even though no job runs every minute.

27.1 WHEN a request shows a deal or a list of deals to a member (role screen, My deals, status tool, inbox), THE app SHALL first apply every due deadline transition of the deals that request will show, in the same request, before any state is rendered or returned.
27.2 WHEN a person triggers an event on a deal, THE engine SHALL first apply that deal's due deadline transition, if any, and SHALL then judge the person's event against the resulting state (a release attempted after the pickup deadline meets `completed_auto_released`).
27.3 THE scheduler SHALL run `warden:sweep` for all workspaces once an hour, so that a database that can pause is woken at most hourly.
27.4 THE judge console SHALL sweep its own workspace on each console request, and the Time Machine SHALL still sweep at once (R9.4).
27.5 WHEN a sweep delivers a due simulated SMS or applies an expiry, THE package SHALL write the parties' notices (R24.2); an expiry notice SHALL be written by the transition and delivered on the next sweep.
27.6 THE sweep-on-read SHALL handle at most 50 due deals per request and SHALL leave the rest to the next request or the hourly sweep.
27.7 THE sweep SHALL stay idempotent and safe under concurrency however it is started (R9.3, R11.7): on read, hourly, from the Time Machine or from several workers.

## R28. AWS serverless settings (replaces the deployment choices of design 16 where stated)

**User story:** As the owner, I want a deployment that is cheap while idle and clear about what leaves the app, so that it stays up until 30 Jan 2027 without surprises.

28.1 THE Lambda functions SHALL connect directly to Aurora with no RDS Proxy, and EACH app's web, worker and console functions SHALL have a reserved-concurrency cap set so that the connections of both apps stay below the cluster's `max_connections` at its minimum capacity (caps: web 20, worker 2, console 2, so 2 x 24 = 48 connections at most against 411 measured; no provisioned concurrency). **[AMENDED 17 Nov 2026 while the account quota was 10, no function had reserved concurrency; RESTORED 18 Nov 2026 after the quota was raised to 1000 (design 16.3).]**
28.2 THE apps SHALL use Bref fully: `bref/laravel-bridge`, Serverless Lift constructs (`storage` and `queue`; `server-side-website` does not fit a Function URL, spike 10.6a), the `php-84-console` function for `artisan` and migrations, Bref secrets (SSM) for `APP_KEY`, database passwords and the judge access code, the `database` session driver, and `aws/aws-sdk-php` trimmed to the S3, SQS and BedrockRuntime services (WaybillSafe without BedrockRuntime).
28.3 THE apps SHALL send Livewire temporary uploads straight from the browser to S3 with presigned requests, SHALL allow CORS only from the app's own CloudFront address, SHALL expire `livewire-tmp/` after 1 day, SHALL keep the 5 MB cap, and SHALL show proof photos through presigned URLs that last at most 5 minutes.
28.4 NO page SHALL make a browser request to any host other than the app's own address and that app's own S3 bucket in the same AWS account.
28.5 THE deploy SHALL generate the judge access code once per environment, as 10 characters from an alphabet without look-alike characters, store it as an SSM secret, never write it to the repository, and print it to the owner once.
28.6 THE hourly sweep SHALL be one EventBridge rule per app that invokes the console function with `warden:sweep`, at minute 0 of every hour (`cron(0 * * * ? *)`) in both apps so that the shared Aurora cluster wakes once an hour; no per-minute rule SHALL exist.
28.7 THE deploy SHALL seed sample staff accounts per environment: IN WaybillSafe the origin park staff, the destination park staff and the dispute resolver; IN InputRun the Sample Feed Mill staff, a haulage driver and the arbiter. EACH password SHALL be generated once, as in R28.5, stored as an SSM secret, never written to the repository, and printed once to the owner; THE logins SHALL be listed only in the private Devpost testing field (R26.7, R18.4), and a re-deploy SHALL NOT overwrite an existing password.

## R29. A member's own AI (draft-only, small) [RE-INCLUDED in the first release, 17 Nov 2026]

**Status (decided 17 Nov 2026):** first deferred, then re-included in the first release by the owner on 17 Nov 2026. Its tasks (19.1, 19.2) are queued like any other.

**User story:** As a member who uses an AI assistant, I want to connect it to my own deals with the same draft-only rules, so that it can prepare drafts for me and nothing more.

29.1 WHERE a member has a verified phone, THE app SHALL let the member generate, regenerate and revoke one connection token from their account page, with the app's agent ability, expiring after 30 days (configuration).
29.2 THE token SHALL be bound to the member, and EVERY MCP tool and resource SHALL show and change only drafts and deals where that member is the proposer; a ref belonging to another member SHALL answer "not found".
29.3 ALL rules of R20.1 to R20.12 SHALL apply unchanged; in addition NO tool SHALL invite, accept, claim, nominate or revoke anything (R23).
29.4 THE per-token rate, body size and open-draft limits of R20.14 SHALL apply per member.
29.5 IN WaybillSafe, THE `draft_deal_link` tool SHALL use the member's default accepted driver and SHALL refuse to draft when there is none, saying so in plain words; IN InputRun, THE carrier SHALL come from the supplier's delivery option.
29.6 THIS requirement is part of the first release (re-included 17 Nov 2026, design 20.12); it changes no other requirement.

### Acceptance checks for R21 to R29

- Sign-up with `0803 123 4567` and with `+2348031234567` for the same phone gives one account and refuses the second; the phone parser round-trips over generated numbers; an unverified member cannot create a deal, claim a link or accept an invite; the verification code works once, expires after 10 minutes and locks after five wrong entries.
- Non-party: for every event of the transition table and every role screen route, a member who is not a party gets "not found" and the ledger and `escrow_events` are unchanged; a party with the wrong role gets `UnauthorizedActorException`; a role sent in a form field, header or Livewire property is ignored.
- Second user on a claimed link: member A claims the buyer link, member B then opens it, claims it, or posts to its approval action; B sees no deal data and cannot act, and two simultaneous claims from separate processes give exactly one winner.
- Invite binding: a carrier invite bound to phone P is refused for a member with another phone, is single-use, and is refused after its expiry by the real clock.
- A seller cannot be the buyer of the same deal, and the vendor cannot claim the vendor's own buyer link.
- The inbox shows only the owner's messages; no inbox message, log line, audit row or MCP result contains a Release or Reject Code, an invite token or a buyer link (canary test); the verification code digits are removed after use.
- Sweep-on-read: with the hourly job off, a deal whose pickup deadline has passed shows `completed_auto_released` on first view, and a late release attempt meets that state; sweeping on read, hourly and concurrently gives one ledger state (P6 extended).
- Live and sandbox: a judge cannot open a live deal, a member cannot open `/console`, the Time Machine and Break It are absent in the live workspace, and the live clock offset is always 0.
- Landing page: a signed-out visitor sees Sign up, Sign in and "Judges: try the sandbox"; the page has no literal colour (tokens only) and no third-party request; copy is in lang files.
- Deployment checks (by script and by hand at the first deploy): no RDS Proxy resource, the concurrency caps are present, `serverless.yml` holds no literal secret and uses `bref-ssm:` for the secrets, no per-minute schedule, a lifecycle rule for `livewire-tmp/`, CORS limited to the CloudFront address, and no browser request leaves the app's host except the app's own bucket.
- Member MCP (R29, re-included): a token of member A cannot see or draft on member B's drafts; every R20 acceptance check still passes.

## Out of scope

~~Real per-role user accounts (a vendor, buyer or driver each logging in as themselves); the demo acts as each party through the role switcher, and the only accounts are judge accounts (R16.9) and the app owner.~~ **[SUPERSEDED on 17 Nov 2026 by R21 to R26: real member accounts are in scope. Still out of scope: password reset by email or SMS (the owner resets with an artisan command), real SMS, KYC, and per-role accounts for the park staff beyond the owner-assigned grants of R22.5.]** Partial deliveries, live payment APIs, real SMS or WhatsApp sending, vehicle tracking, production KYC. Dark mode, localisation beyond English, and any new screen not in `docs/ui/screens.md` (the screens that R21 to R26 add are listed there by task 16A.1 and are in scope). OAuth sign-in for MCP clients (judges use a bearer token), MCP tools for any action excluded by R20.2, and MCP servers for the other roles (buyer, driver, mill, haulage, resolver); R29 (re-included in the first release) adds a member's own AI for the proposer role only.

## Change record (17 Nov 2026): accounts, sweep and deployment

Nothing below renumbers an existing requirement. Criteria that are replaced keep their text and carry a marker in place.

| existing criterion | status | where it now lives |
|---|---|---|
| Out of scope: real per-role user accounts | superseded | R21 to R26 |
| R9.2 deadlines processed by a scheduled sweep job | superseded | R27.1 to R27.3 |
| R14.1 deal link reachable by whoever holds it (live app) | amended | R23.2 to R23.5 |
| R15.5 AI limit per workspace (live workspace) | amended | R26.6 |
| R16.9 judge sign-up is the only sign-up | amended | R21, R26 |
| R16.10 access code is a configuration value | amended | R28.5 |
| R16.11 limits per judge (live workspace) | amended | R26.6 |
| R18.4 Devpost testing instructions | amended | R26.7 |
| R19.9 no third-party request | amended | R28.4 |
| R20.13 connection token per workspace (members) | amended | R29 |
| R20.14 open-draft cap per workspace (live) | amended | R26.6, R29.4 |
| R20.24 anyone with the buyer link can open B1 (live app) | amended | R23.2 to R23.5 |
| R20.25 InputRun approval needs the farmer's session | amended | R22.2 |
| Design 16.8 open questions 2, 3 and 5 | closed | R28.1, R28.3 and R28.4, R27.3 |
| Design 20.14 questions 1, 4, 7 and 8 | decided 17 Nov 2026 | R23.9, R28.7 and R26.7, R29 (re-included), tasks 16A.1 |
| R29 member's own AI (first marked deferred, after submission) | re-included in the first release by the owner on 17 Nov 2026 | R29, design 20.12, tasks 19.1 and 19.2 |

## Change record (19 Nov 2026): independent entries, InputRun landing, theme button

| existing criterion | status | where it now lives |
|---|---|---|
| R1.3 each top bar links to the other app | superseded by the owner: no link and no mention of the other app anywhere (layouts, landing band, copy, mocks, deploy parameters) | R1.3 text; spec issue of 19 Nov 2026 (`git show 86c69fb:docs/spec-issues.md`) |
| R26 landing page M0 for InputRun (same shape as WaybillSafe's) | amended: InputRun's M0 is redesigned (conversation hero, the rule, the farm gate, one package line; no card or step grids) | `docs/ui/screens.md` M0, `docs/ui/mocks/input-run.html` |
| InputRun theme control as a text button | amended: icon-only button, 44 x 44, stateful accessible name and tooltip | `docs/ui/screens.md` dark-mode note |
