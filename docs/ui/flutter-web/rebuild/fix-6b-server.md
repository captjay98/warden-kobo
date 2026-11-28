# Fix 6b (server): verified.role and short next_action labels

Server only (`mai-gida/app`, `mai-gida/tests`). No package change, `mai-gida/mobile` untouched. Test database `wk_f6b_mai_gida`, `TMPDIR` under `.tmp/t6b`. Full mai-gida Pest run: **216 passed (3113 assertions)** (211 before, plus 5 new). Local commit, unpushed. Kiro has not verified these claims.

## Deviations first

1. **There is no stored "caretaker" kind.** Agent and caretaker are both a linked carrier (`wk_carrier_links`). The data that tells them apart is the fee, so `role` is: no carrier on the listing = `landlord`; carrier with `agency_fee_minor > 0` = `agent`; carrier with fee 0 = `caretaker`. This matches the app's own rule (VirtualAccountService R-09: the caretaker is a linked carrier on a ₦0 fee). A carrier who lists for free but is meant as an "agent" will read as `caretaker`. A `shortcut:` comment in the code says to add a column if that ever matters.
2. **`role` lives inside the `verified` block, so it is null whenever `verified` is null.** `verified` is null when the landlord has no verified meter proof (existing rule, so an invite never claims a check that did not happen). A listing from a landlord with no meter proof therefore sends no role at all.
3. **Pasted invites** (`POST /listings/import` with raw text, no listing): `verified.role` is null, because nobody listed a flat. For an invite built from a listing it carries the same role as the listing.
4. Test labels in `Fix6ServerTest` were updated to the new text. A test that fails on an over-long label reads the label strings from `LettingNextAction.php` (a source scan, 20 labels now).

## Field

| Where | Field | Value |
|---|---|---|
| `GET /listings/{id}`, `POST /listings` (single read), `POST /listings/import` invite built from a listing | `verified.role` | `landlord`, `agent`, `caretaker`, or null |

Existing `verified` keys are unchanged: `landlord_name`, `meter_masked`, `other_tenants`. The feed `GET /listings` still has `verified: null` per card.

## next_action labels (all 24 characters or fewer)

| Old | New | Length |
|---|---|---|
| Waiting for landlord to lock | Landlord to lock | 16 |
| Waiting for tenant to pay | Tenant to pay | 13 |
| Send the rest by transfer | Send rest by transfer | 21 |
| Your money is coming back | Money coming back | 17 |
| Your part payment is coming back | Part payment returning | 22 |
| Waiting for landlord to mark the flat ready | Landlord marks it ready | 23 |
| Waiting for the keys to be handed over | Keys being handed over | 22 |
| Waiting for the tenant to test the keys | Tenant is testing keys | 22 |

Unchanged (already 24 or fewer): Pay by transfer, Lock bank, Mark keys ready, Waiting for the landlord (24), Hand over keys, Enter the tenant's code (23), Waiting for the keys, Test the keys, Waiting for the resolver (24), Resolve the dispute, Resolved, Done.

## Tree check (item 3)

- `git status` for `mai-gida/app` and `tests` before my edits: clean. `git diff 67246d8 HEAD -- mai-gida/app mai-gida/bootstrap` is empty, so every file of the fix 6 server commit (`LettingController`, `LettingResource`, `RentWindowService` with `label_en`, `LettingNextAction`, `VirtualAccountService` with `hasMoneyIn` and `latestAccount`, `BankIdentityService` with `next_step`, `bootstrap/app.php`, `Fix6ServerTest`) is in HEAD. Spot greps for `label_en`, `hasMoneyIn`, `latestAccount`, `next_step` find them. Nothing from fix 6 is missing.
- Untracked `mai-gida/storage/framework/testing/` is test output, not committed.
- Fix6ServerTest (7) and the new Fix6bServerTest (5) pass; full suite 216 pass.

## Tests (Fix6bServerTest, 5)

Role landlord, agent, caretaker (each over HTTP on `GET /listings/{id}`), role null on a pasted invite, and a label-length guard. The four role tests were seen red before the role code existed. The label edit went in before the label tests were run, so the label change itself was not seen red; the length guard was not mutation-checked.

## Files

`VerifiedLandlordSummary` (new `role` argument and `listerRole`), `ListingResource`, `ListingImportService`, `LettingNextAction`, `tests/Feature/Fix6ServerTest.php`, `tests/Feature/Fix6bServerTest.php`.

Not checked: the :8210 server and the real app against the new fields; the Flutter app's chip with the new labels on screen; a listing by a landlord-named carrier through `agent_user_id` in the request body.
