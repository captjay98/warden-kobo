# Fix 5 (server): 4xx not 500, earlier double-letting guard, /states, ban wording

Server only (`mai-gida`). No package change, `mai-gida/mobile` untouched. Test database `wk_f5_mai_gida`. Full mai-gida Pest run: **204 passed (2804 assertions)**; Fix5ServerTest alone is 7 tests, written red first (6 failed, 1 passed: `/states`). I did not run mutation checks on each fix; the red run is the only proof the new tests guard them. Kiro has not verified these claims.

## Deviations first

1. **The refusal message changed for every `LettingRefusedException`.** `error.message` used to read `letting refused: no_caretaker`. It now reads the first violation's plain sentence when there is one (for example the caretaker sentence). `error.fields.reason` and `error.fields.violations` are unchanged. A Flutter screen that showed the raw message now shows a sentence.
2. **Three existing tests changed** because the refusal now comes earlier: `RealismServerBTest` "one meter can feed two flats..." and "a released tenancy keeps the flat..." now expect the 422 DOUBLE_LETTING at the landlord's lock instead of at the transfer; `MaiGidaPropertyTest` MGP3 now accepts a refusal at either the lock or the fund.
3. **A resolver gets 404, not 422, on `resolve` for a letting that is not disputed.** `forPartyOrResolver` only shows a disputed letting to a resolver. That was already a 4xx and I left it.
4. **A repeated `flat-ready` returns 200, not an error.** The step key is fixed per letting, so the second call replays the first. I left that as it was.
5. **Dev DB:** I ran `StateRulePackSeeder` on `wk_dev_mai_gida` (idempotent upsert). It had only 4 rule packs, which is why `/states` showed 3. It now has 38.
6. **No `tests` for the mutation of the fixes**, no live run against the :8210 server (not running).

## Flutter changes needed (none breaks the app today)

- `GET /lettings/{ref}` `transfer.state` can now be **`refund_due`** (besides awaiting, partial, paid, underpaid). Show "Your money is coming back" with `transfer.refunds[]`. An unknown value probably falls to the default.
- `refund_tasks.reason` has a new value **`cannot_fund`** (`transfer.refunds[].reason`).
- The NIP webhook answer has a new `reason`: **`double_letting`** (or the `LettingRefusedException` reason), with `refund_minor`. Only the webhook sees it, not the app.
- New stable codes under `error.fields.reason` / `error.fields.violations[0].code`, all HTTP 422, error code `STATE_RULE_VIOLATION`: `not_funded`, `wrong_step` (also `error.fields.state`, the deal's state), `already_funded`. Map them to a plain screen message or just show `error.message`.
- Each quote-check violation now has **`detail`**, the sentence for the red box. `flat_detail_screen.dart` line 368 builds its own text ("`<state>` law caps this fee") from `isLaw`. Replace that `detail:` with `violation.detail` (add `detail` to `QuoteViolation`). Without that change the app still says "caps" on a ban.

## 1. 500s now 4xx

| Call | Before | Now |
|---|---|---|
| `flat-ready`, `keys-ready`, `codes/reveal`, `codes/submit`, `disputes`, `resolve` on a letting with no deal | 500 RuntimeException | 422 `STATE_RULE_VIOLATION`, reason and violation code `not_funded`, "This letting has not been paid for yet, so this step is not available." |
| `keys-ready` at `funded`, `disputes` at `funded`, any other step the deal's state does not allow | 500 IllegalTransitionException | 422 `STATE_RULE_VIOLATION`, reason and code `wrong_step`, `fields.state` = the deal state, "That step is not available at this point of the letting. Refresh the screen and try again." (one handler in `bootstrap/app.php`) |
| `checkout`, `landlord-lock` on a letting already funded | 200 (a second account, a second approval row) | 422 `already_funded` |

Other routes checked: `extend` before arrival is 422 `no_pickup_window` and a second extend 422 `already_extended` (already so). `codes/reveal` before arrival is 409 `CodesNotOpenException`. A wrong role is 403 or 404 from PartyGate and lookup. `landlord-lock` by a non-landlord is 403. `dispute` and `resolve` need a deal and get `not_funded` or `wrong_step`. Covered in `Fix5ServerTest` (not funded: every route; wrong step: keys-ready, dispute, flat-ready replay, resolve 404; already funded: checkout, lock).

## 2. DOUBLE_LETTING earlier

- One rule, `LettingService::assertFlatFree`, asked at **landlord lock** (after the proof gives the letting its fingerprint), at **checkout** (before any account is issued) and at fund time (as before). All return 422 `DOUBLE_LETTING`.
- **The hole you found was worse than a late refusal.** The final transfer failed with 422 inside the webhook transaction, so its receipt was rolled back: the bank had taken the money, the app had no record of it, and the bank would retry the webhook. Now `settleChargeSuccess` catches the refusal when the exact total arrives: the whole balance (part payments plus this transfer) becomes one open refund task with reason `cannot_fund`, receipts are marked `refund_due`, the account is closed, the tenant gets an inbox notice ("could not be used, because another tenancy now holds the flat. All ₦1,200,000 will be returned to you"), and the webhook answers 200 `{credited: false, reason: "double_letting", refund_minor}`. A replay of the same event is `duplicate`.
- Test of the exact sequence: B asks for an account and sends 40%, A pays in full and holds the flat, B sends the rest. Checks the refund task (amount, open, `cannot_fund`), no deal on B, no applied receipt, transfer state `refund_due`, the inbox text and the replay.
- Not done: a refund task is still only a row; nothing pays it out (same as the underpaid, overpaid and late cases).

## 3. `/states`

Not broken in code. It is a public route and returned all 37 for a signed-in member, with and without `Accept: application/json`, and with stray query parameters (new test). The reviewer saw 3 because the **dev database had only 4 rule packs** (3 states plus the default); the 38-pack seeder had not been re-run on `wk_dev_mai_gida`. I ran it (deviation 5). A fresh environment needs `php artisan db:seed --class=StateRulePackSeeder`.

## 4. Ban wording

The text "Lagos law caps this fee" is written in the Flutter app, not the server. The server now sends `detail` on every violation: a banned or refused fee (caution deposit, inspection fee) says "`Lagos law bans this fee.`"; a fee over a cap says "`Lagos law caps this fee.`"; a platform rule says "`<State> is a platform rule, not state law`" (with ", and it refuses this fee" for a refusal). The Flutter edit is listed above. Test: `a banned fee says it is banned, and a capped fee says it is capped`.

## Commit

Local, unpushed. Files: `HandoverService`, `DisputeService`, `LettingRefusedException`, `LettingService`, `VirtualAccountService`, `QuoteCheckService`, `bootstrap/app.php`, `lang/en/inbox.php`, `Fix5ServerTest`, and the two edited tests.

Not checked: a live run over the :8210 server and the real Flutter app, a concurrent (two-process) race on the lock, `Pint` ran on the touched files only.
