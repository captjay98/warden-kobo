# Realism server B (R-06 to R-09)

Server only (`mai-gida/`, plus one package method). Mobile was not touched; the Flutter changes it needs are listed at the end.
Tests: `mai-gida/tests/Feature/RealismServerBTest.php` (16), `packages/warden-kobo/tests/Feature/EscrowMoveDeadlineTest.php` (1).
Full suites: mai-gida Pest 195 pass. Package Pest 1048 pass, 3 fail in `IconsTest` because `node_modules/lucide-static` is not installed here (no icon code was touched).

## R-06 Partial, over, under and late transfers

The ledger is untouched until the exact total is in. Part payments are app records (`transfer_receipts`), not ledger rows, and the Kobo hold is placed once by `PartyGate::approve` (inside `LettingService::fund`) when the balance reaches the expected total. Money that cannot fund the hold becomes an open `refund_tasks` row plus an inbox notice that names the amount. The sandbox stays deterministic: `SandboxVirtualAccount::simulateTransfer($va, $amountMinor, $eventId)`.

- Account life: `config('mai-gida.payments.account_hours')`, 24. Asking again (`POST /lettings/{ref}/checkout`) keeps the same account and the part payment, and restarts the count.
- Limit: the account never outlives the deed. The package draft lasts `Warden::DRAFT_TTL_HOURS` (24) from drafting, so `expires_at` is `min(now + 24h, deed end)`. After the deed ends, checkout is refused with `deed_expired`, and any money that arrives is `paid_late`. Making a deed last longer than 24 hours needs a package change: the draft life would have to come from config.
- Checkout refusals (422, `error.code` `STATE_RULE_VIOLATION`, `error.fields.violations[0].code`): `no_caretaker` (see R-09) and `deed_expired`.

Webhook result (`POST /api/v1/webhooks/nip`, `data`):

| reason | credited | other fields |
|---|---|---|
| `partial` | false | `pending_minor`, `remaining_minor`, `letting_ref` |
| (funded) | true | `letting_ref`, `refund_minor` when over-paid |
| `overpaid` | false | `refund_minor`, `message` (the letting was already funded) |
| `paid_late` | false | `refund_minor`, `message` ("... will be returned to you", never "no money was taken in") |
| `duplicate` | false | same event id again |

`GET /lettings/{ref}` and the checkout response carry `transfer`:
`{state: awaiting|partial|underpaid|paid, expected_minor, pending_minor, pending_display, remaining_minor, remaining_display, account_status: pending|expired|funded|null, expires_at, refunds: [{reason: underpaid|overpaid|paid_late, status: open, amount_minor, amount_display}]}`. A late or excess transfer shows only in `refunds`.

Inbox (kind `transfer` titled "Transfer received", kind `refund` titled "Money coming back to you"): `transfer_partial`, `transfer_underpaid`, `transfer_overpaid`, `transfer_late`. Each one names the amount in ₦.

Scheduled: `maigida:close-transfers` hourly closes expired accounts. A part payment still in a closed account becomes `underpaid`.

## R-07 Windows from the tenancy start, reminders, one extension

Config `mai-gida/config/escrow.php` `rent_windows`: `timezone` Africa/Lagos, `dispatch_days_after_start` 7, `pickup_days` 5, `reminder_percents` [50, 80, 95], `extend_hours` 48.

- Package addition (approved): `Escrow::moveDeadline(int $dealId, string $kind, CarbonImmutable $at)`. It only moves the running deadline of the same kind to a later time. It refuses an earlier time, another kind, or a deadline that has already passed (`DomainException`). No money moves, the state stays the same, and no event row is written. The sweeper still decides what happens at the deadline.
- Dispatch: after funding, the deadline moves to midnight (Lagos) of the tenancy start + 7 days. Payment on 1 Dec for a 1 Jan start gives 8 Jan 00:00. It never moves earlier than the package default.
- Pickup: on keys ready, the arrival notice is delivered to the tenant's in-app inbox at once, which starts the package's pickup clock. The deadline then moves to the later of keys ready + 5 days and tenancy start + 5 days.
- Extension: `POST /api/v1/lettings/{ref}/extend` (tenant only, 403 for others) adds 48h once while a pickup window runs. A second call gets 422 `already_extended`, and a call with no pickup window yet gets 422 `no_pickup_window`. Response: `data.window`.
- Reminders: `maigida:window-reminders`, every 15 minutes. At 50, 80 and 95% of the running window, the landlord (dispatch) or the tenant (pickup) gets one in-app notice: kind `window`, titled "Time running at {place}", keys `window_dispatch`, `window_pickup`, `window_pickup_extended`. Each percentage is sent once (`window_reminders` unique letting, kind, percent). A run that missed a point sends only the latest point. Every notice says "Simulated SMS: no real message is sent." No real SMS or WhatsApp is sent.

`GET /lettings/{ref}` carries `window`: `{kind: dispatch|pickup, starts_at, ends_at (Lagos ISO-8601), can_extend, extended}`, or `null` when no window runs.

## R-08 Double-letting guard

- Meter fingerprint: `meter#unit`, for example `041122334455#b` for "Flat B". No unit label keeps the plain meter number as a whole-meter claim. `POST /verifications/property/meter` and the lookup accept `unit_label` (nullable, max 60).
- A landlord with several flats on one meter verifies the meter once per unit. At lock, the newest meter proof whose fingerprint matches the listing's `unit_label` is used, and the newest proof of any kind is the fallback.
- The guard also holds `completed_released` and `completed_auto_released` lettings until `tenancy_end_date`. The date overlap check ends the guard. Refunded or expired deals never block.
- Address normalising (`PropertyAddress::normalize`): lower case; "No."/"number" removed before a digit; G.R.A. becomes GRA; other punctuation becomes a space; rd/st/ave/cres/est become road/street/avenue/crescent/estate. Units: "Flat B", "flat b" and "B" are one unit.

## R-09 Letting with no agent

The owner ruled against a package change (the landlord does not hold the carrier role). A letting with no agent must name a caretaker: a member the landlord links through the agent link (`POST /agents/invite` by phone, the caretaker accepts) and who is carried on a ₦0 agency fee. The package seats a carrier only when that person has a saved payout account, so the caretaker must save and verify a bank account first, even on ₦0.

- No agent and no caretaker: checkout is refused with 422 `no_caretaker`, before any account is issued.
- Caretaker path, proven end to end: lock, checkout, transfer, landlord flat ready, caretaker keys ready, tenant reveals codes, caretaker enters the release code, `completed_released`. The landlord is credited ₦1,200,000 and the caretaker ₦0.

## Flutter changes needed (not made here)

1. No-agent letting (screens 07 and 20, Settings "Your letting agent"): add a "Caretaker" option, a phone field that sends the same `POST /agents/invite`, and copy saying the caretaker hands over the keys and enters the code, on a ₦0 fee, and needs a verified bank account. Show the `no_caretaker` message on checkout (screen 11).
2. Checkout (screen 11): render `transfer.state`, `pending_minor` ("₦500,000 received, send ₦700,000 more") and `refunds[]`. Change the expired copy to "If you sent money after this, it will be returned". Show `deed_expired` as "Ask the landlord or agent to send the letting again".
3. Holds and keys screens (12-14): show `window.ends_at` as a countdown, plus an "I need 48 more hours" button when `window.can_extend` is true (`POST /lettings/{ref}/extend`).
4. Property proof (screen 05): send `unit_label` with the meter.

Not checked: real Paystack short-payment and late-payment behaviour (sandbox only), and real SMS or WhatsApp delivery. The reminder command and the hourly close are scheduled but were not run under a real scheduler.
