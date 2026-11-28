# Fix 6 (server): checkout shows the money, window label, list fields, name-check next step

Server only (`mai-gida`). No package change, `mai-gida/mobile` untouched. Test database `wk_f6_mai_gida`. Full mai-gida Pest run: **211 passed (3018 assertions)**. `Fix6ServerTest` is 7 tests. The two F1 tests and the window, list and name tests were seen red before the code was written (the double-draft and "no money" tests passed from the start, as they guard behaviour that was already right). No mutation checks. Kiro has not verified these claims.

## Deviations first

1. **Name check (item 5): `name_match` stays the string `matched` / `mismatch`.** Turning it into an object would break the app. The sentence is a sibling field instead: `data.next_step` on `POST /verifications/bank/resolve` (null when matched), and `error.fields.next_step` on the 422 `name_mismatch` from `POST /verifications/bank`. On that 422, `error.message` is now the same sentence (it was "verification refused: name_mismatch ...").
2. **Double drafts (item 2): nothing is broken, and the "B refused at its lock" expectation does not hold.** A lock does not hold the flat; only a paid letting does (`PropertyDoubleLettingGuard` joins on `deal_id`). So drafts A and B for the same flat and dates both lock with 200. The first to pay holds the flat. B's checkout is then 422 `DOUBLE_LETTING` (no money in) and a new lock on a third draft is 422 `DOUBLE_LETTING`. A is unaffected. A stale draft never blocks another unit on the same meter. The reviewer's two 422s in one run came from an older funded letting on the shared meter and the same dates, not a deadlock. I did not change this: refusing the second lock would let one unpaid draft block a flat.
3. **Checkout is still 422 `already_funded` for a letting that has a deal.** F1 covers only money received with no deal (part payment, refund_due).
4. **`window.label_en` also exists for the dispatch window** ("Landlord to mark the flat ready by ..."). It always says "(Lagos time)" even though the zone is a config value.
5. **Pint** reformatted one unrelated file (`UserResource.php`, import order) while I ran it over the folder. I reverted it.

## New and changed fields for the Flutter worker

| Where | Field | Value |
|---|---|---|
| `POST /lettings/{ref}/checkout` | (same keys as before) | Now also 200 when money is in and the flat is taken. `data.transfer` equals `GET /lettings/{ref}` `data.transfer` (`state` `partial` or `refund_due`, `pending_minor`, `remaining_minor`, `refunds[]`). `data.bank_name`, `account_number`, `account_name`, `expected_minor`, `status` come from the newest account; `status` is `expired` once it is closed, and `expires_at` is null then. Show "Your money is coming back" from `transfer.state == 'refund_due'` and do not show an account to pay into unless `status == 'pending'`. |
| `POST /lettings/{ref}/checkout` | error | Still 422 `DOUBLE_LETTING` when no money has been received. |
| `GET /lettings/{ref}` and `GET /lettings` | `window.label_en` | String, for example `Pick up by Wed 6 Jan 2027, 12:00 am (Lagos time)`. The year is left out when it is the current year (`Pick up by Sun 29 Nov, 8:13 pm (Lagos time)`). Use it instead of "48 h" copy. `window` is still null when no window runs. |
| `GET /lettings` and `GET /lettings/{ref}` | `unit_label` | The listing's unit label, or null. |
| same | `tenancy_start_date` | Already present (`YYYY-MM-DD`); unchanged. |
| same | `next_action` | Short label for the viewer. Tenant: `Waiting for landlord to lock`, `Pay by transfer`, `Send the rest by transfer`, `Your money is coming back`, `Your part payment is coming back`, `Waiting for landlord to mark the flat ready`, `Waiting for the keys`, `Test the keys`, `Waiting for the resolver`, `Resolved`, `Done`. Landlord: `Lock bank`, `Waiting for tenant to pay`, `Mark keys ready`, `Waiting for the keys to be handed over`, `Waiting for the tenant to test the keys`. Agent or caretaker: `Waiting for landlord to lock`, `Waiting for tenant to pay`, `Waiting for the landlord`, `Hand over keys`, `Enter the tenant's code`. Resolver: `Resolve the dispute`. Can be null (a resolver on a non-disputed state). Never a code. |
| `POST /verifications/bank/resolve` | `next_step` | `This account is not in your own name. Use an account in your own name, or ask the account holder to sign up and use it themselves.` or null. |
| `POST /verifications/bank` 422 | `error.fields.next_step` | Same sentence; `error.fields.reason` is still `name_mismatch`. |

## F5: how the pickup window end is computed (confirmed from code)

`RentWindowService::alignPickup`, run when the caretaker marks keys ready: `ends_at = max(now + 5 days, tenancy start (Lagos midnight) + 5 days)`, 5 from config `escrow.rent_windows.pickup_days`. The tenant's one extension adds 48 h on top of the running deadline (`extendPickup`). So the report's "660 days" is by design: keys were marked ready on a letting whose tenancy starts in 2028, so the window runs to five days after that start (realism-server-b.md rule: the tenant cannot be forced to decide before the tenancy begins). The copy "48 h after arrival" was wrong, not the server. Use `window.label_en`. The new window test checks the tenancy-start case (keys ready in Nov 2026, tenancy from 1 Jan 2027, ends `2027-01-06T00:00:00+01:00`); the existing `RealismServerBTest` covers the "later of" rule.

## Files

`LettingController`, `LettingResource`, `LettingNextAction` (new), `RentWindowService`, `VirtualAccountService` (`hasMoneyIn`, `latestAccount`), `BankIdentityService`, `bootstrap/app.php`, `tests/Feature/Fix6ServerTest.php`. Local commit, unpushed.

Not checked: the :8210 server and the real app against the new fields; a window label on a non-Lagos zone; a resolver's `next_action` on a list row.
