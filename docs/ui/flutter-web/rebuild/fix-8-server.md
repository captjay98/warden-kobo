# Fix 8, server (mai-gida only)

Seven server changes from compare round 7 (N7, one account per member, N2 side effect, over-cap listings, N6, N5, N3/N4/N9). Only `mai-gida/app`, `bootstrap`, `tests` changed. `mai-gida/mobile` and `packages/` were not touched. No package change was needed.

Full mai-gida Pest suite on its own database `wk_f8_mai_gida`: **262 passed (3794 assertions), 0 failed**. The "zero secrets/codes leaked" test passed, so no laravel.log line to report. Not run: Flutter, the :8210 server (not stopped, not restarted, so it still runs the old code until it is restarted), a real two-process race.

## Deviations (read first)

1. **N2 atomicity is a new request shape, not a rollback of the old two calls.** `POST /listings` and `POST /lettings` are two HTTP requests, so the server cannot undo the first when the second fails. `POST /lettings` now also accepts a `listing` object (the same fields as `POST /listings`) instead of `listing_id`. Listing and draft then run in one DB transaction. The old two-call way still works and still leaves a listing behind when the draft is refused. **The Flutter New letting screen must switch to the inline form to get the fix.** A caller that sends both `listing` and `listing_id` gets a 422.
2. **`account_name` is ignored, not refused.** `POST /verifications/bank` no longer reads or validates `account_name`; an old client that still sends it works, and the value is never used. The name compared is the signed-in member's profile name.
3. **One account per member is checked against this app's own evidence rows (`landlord_kyc_checks`), not the package's `wk_payout_accounts`.** The architecture test forbids the app from touching that table, and the package has no reader by fingerprint, so a package change would have been needed for a direct check. Consequences: (a) an account saved outside this endpoint (a seeder, `BreakItDemo`, a direct package call in a test) has no row and is not seen; (b) two simultaneous saves by two members can both pass (no unique index). Both are marked `shortcut:` in `BankIdentityService`. A member's current account is the one on their latest matched check, so a member who moves to another account frees the old one.
4. **`rent_minor` must now be at least 1 at `POST /listings`** (it was 0 or more). The fee check divides by the rent; a ₦0 rent is not a flat.
5. **`my_role` already existed** (tenant, landlord, agent, resolver). It now says `caretaker` when the caller is the letting's carrier and the landlord linked them as a caretaker. The only value that changes is agent to caretaker for those callers. `roleOf()` (used for next actions) is unchanged.
6. **The N6 message ends with a full stop** and says "paid letting" although the guard also counts a letting already released until its end date.
7. **Existing tests changed** (stale expectations, not the code): `ApiGapsTest` (two tests, Lagos caution and over-cap are now refused at the listing, not at the letting), `RealismServerATest` (the mismatch case now uses someone else's real account, since a client name no longer counts), `LettingHoldAndCheckoutTest` and `MaiGidaPropertyTest` (the helpers post a clean listing and then raise its fees, to stand for a listing posted before this rule, so the draft-time guard is still tested), `ApiGapsTest` and `Fix1Screens08To13Test` (expected landlord name is now the bank holder's name).

## Which seeds and fixtures collide with the new rules

- **Tests:** every test member used a random name ("Landlord 1234") and sent the fixture holder's name as `account_name`. Fixed in the helper, not the rule: `postBank()` in `tests/Pest.php` gives the signed-in member the holder's name (the old `account_name` value), posts without it, and, when the same number is already another member's, changes the leading digits and keeps the last four. About 20 call sites in 7 files now use it. Tests where the member already had the right name (`RealismServerATest`, `Fix6ServerTest` line 267) post directly.
- **Fixtures that collide:** the sandbox accounts `gtbank 0123456789` (Aisha Bello), `uba 0987654321` (Folake Adeyemi) and `044 0123456789` (Chinedu Eze) are used by many members within one test.
- **Dev DB `wk_dev_mai_gida` (not changed):** Musa and Chinedu both hold Access 0041928821 (round 7, N7). Existing rows stay. Neither can save that account again until one of them saves a different account, because each one's latest check now holds it. `BreakItDemo` saves through the package directly and is not affected.

## 1. N7: payout name check on the server (security)

`POST /api/v1/verifications/bank` compares the bank's account name with `$request->user()->name`. Request body: `bank`, `account_number`, `nin`, `id_kind?`. `account_name` is dropped from the rules.

Another person's real name no longer works. A member named Musa Bello sends Chinedu's Access account with `"account_name": "Chinedu Eze"`:

```json
{ "ok": false, "error": { "code": "STATE_RULE_VIOLATION",
  "message": "This account is not in your own name. Use an account in your own name, or ask the account holder to sign up and use it themselves.",
  "fields": { "reason": "name_mismatch", "next_step": "This account is not in your own name. Use an account in your own name, or ask the account holder to sign up and use it themselves." } } }
```

Status 422. No check row, no payout account saved. The member who really is Chinedu Eze gets 200 whatever name they send.

Only one place saves a payout account (`VerificationController::bank`; settings and the agent, caretaker and landlord flows all go through it). A regression test (`no code compares the account with a name the client sent...`) greps `VerificationController`, `BankVerificationRequest` and `app/Services/Verification/*` for any read of `account_name` from the request, checks the request rules do not list it, and lists every file in `app/` that calls the payout store's `save` (only the controller and the `BreakItDemo` demo seeder).

## 2. One payout account belongs to one member

Same bank and number saved by a second member, after the name check passes: 422, no check row.

```json
{ "ok": false, "error": { "code": "STATE_RULE_VIOLATION",
  "message": "This account is already saved by another member. Use an account of your own, or ask the other member to remove it first.",
  "fields": { "reason": "account_taken", "next_step": "This account is already saved by another member. Use an account of your own, or ask the other member to remove it first." } } }
```

The bank as sent, its code (`044`) and its old key (`access`) count as the same bank. The first member can save the same account again. The name check runs first, so a stranger who is refused on the name learns nothing about whether the account exists.

## 3. A refused draft leaves no listing; plain no-bank refusal

`POST /api/v1/lettings` with an inline listing (see deviation 1):

```json
{ "listing": { "title": "2-bed flat, Barnawa", "state": "KD", "city": "Kaduna", "street_address": "12 Kachia Road",
               "bedrooms": 2, "rent_minor": 120000000, "agency_fee_minor": 0, "landlord_phone": "+2348031112233" },
  "tenant_phone": "+2348034445566", "tenancy_start_date": "2027-01-01", "tenancy_end_date": "2027-12-31" }
```

Success is the same 201 letting payload as before. Refusals roll the listing back: `403 no_payout_account`, `422 caretaker_fee`, `422 fees_over_cap`, `422 no_agent`. The 403 keeps its message and gains `next_step` (also on any other path that adds a party without a payout account):

```json
{ "ok": false, "error": { "code": "STATE_RULE_VIOLATION", "message": "A payout account must be saved first.",
  "fields": { "reason": "no_payout_account", "next_step": "Save a bank account in your own name first, or ask the landlord to name someone else." } } }
```

Test: the listing count is unchanged after each refusal, and after removing the transaction in a mutation the test fails (1 is not 0).

## 4. Over-cap fees refused at `POST /listings`

Same check and the same violation detail as `POST /listings/check` (the quote check), so the same wording reaches the screen. 422, nothing published, so Explore never shows the flat:

```json
{ "ok": false, "error": { "code": "STATE_RULE_VIOLATION", "message": "<the first violation message>",
  "fields": { "reason": "fees_over_cap", "violations": [ { "code": "agency_over_cap", "message": "...", "label": "...", "legal_status": "platform_rule", "detail": "..." } ] } } }
```

Violation codes: `agency_over_cap`, `legal_over_cap`, `caution_deposit_refused`, `inspection_fee_refused`, `advance_over_cap` (the last two need fields `POST /listings` does not take). Tested per pack: Kaduna (15% agency refused, 10% accepted), Lagos (caution deposit banned, legal 15% refused, 10% and 10% accepted), a default pack (Kano: 11% refused, 10% accepted). Existing listings, drafts and lettings are untouched; the draft-time check stays as a second guard.

## 5. N6: double-letting names the blocking window

`DOUBLE_LETTING` (422) at the landlord lock, at checkout and when a hold is placed. `error.message`:

```
This flat already has a paid letting from 1 Jan 2027 to 31 Dec 2027.
```

Format `j M Y`. It never carries the other party's name or the letting ref (tested). The Warden commit-time condition path (package) is unchanged.

## 6. N5: `holds_money` on the letting

Additive boolean on every letting payload (`GET /lettings`, `GET /lettings/{ref}`, POST responses). True when the deal state is `funded`, `dispatched`, `arrived` or `disputed_pending_resolution`, or when there is no deal and the transfer state is `refund_due`. False for a draft, a lock, a part payment, `completed_released`, `completed_auto_released`, refunded and cancelled. Same list as the double-letting guard's active states.

```json
{ "ref": "MG-KD-8E9AC4", "deal_state": "funded", "is_open": true, "holds_money": true, "transfer": { "state": "complete" } }
```

Tested per state (eleven cases) and over HTTP: false for a locked letting, true once paid, also on the list.

## 7. N3/N4/N9: `my_role`

`my_role` is one of `tenant`, `landlord`, `agent`, `caretaker`, `resolver` (resolver is anyone else who may read the letting). A carrier is `caretaker` when the landlord's latest accepted link with them was made with kind `caretaker` (`carrier_kinds`), `agent` otherwise.

```json
{ "ref": "MG-KD-8E9AC4", "my_role": "caretaker", "agent_user_id": 41 }
```

Tested on the single read and the list for tenant, landlord, caretaker and agent. For N9 the client can read the role from the letting; there is still no landlord-specific agent fee before a landlord is picked.

## Files

Code: `app/Services/Verification/BankIdentityService.php`, `app/Http/Controllers/Api/VerificationController.php`, `app/Http/Requests/Api/{BankVerification,CreateLetting,CreateListing}Request.php`, `bootstrap/app.php`, `app/Services/Lettings/{LettingService,LettingLookup,LettingNextAction,DoubleLettingException,PropertyDoubleLettingGuard}.php`, `app/Services/Listings/ListingService.php`, `app/Http/Controllers/Api/LettingController.php`, `app/Http/Resources/LettingResource.php`. Tests: `tests/Feature/Fix8ServerTest.php` (new, 20 cases), helper `postBank` in `tests/Pest.php`, and the seven edited test files above.

Not checked: the Flutter app against these shapes, the sample JSON `label` and `detail` texts (read from the quote check, not copied), a second member saving the same account in two simultaneous requests.
