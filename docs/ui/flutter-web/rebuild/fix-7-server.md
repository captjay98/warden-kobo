# Fix 7 (server): caretaker never paid, lister name, invite kind, open lettings, one refund message

Server only (`mai-gida/app`, `mai-gida/database`, `mai-gida/tests`). No package change, `mai-gida/mobile` untouched. Test database `wk_f7_mai_gida`, `TMPDIR` `.tmp/t7`. Full mai-gida Pest run: **224 passed (3285 assertions)** (216 before, plus 8 new). Local commit, unpushed. Kiro has not verified these claims.

## Deviations (read first)

1. **Existing links count as agent links.** A carrier link made before this change has no stored kind and reads `agent` (no migration backfill). In the sandbox that means a caretaker linked earlier can again be paid a fee until the landlord re-invites with `kind: "caretaker"`. Nothing in the app is live on real data, so I did not backfill.
2. **Four older test helpers now send `kind: "caretaker"`** (`f6Landlord`, `rbCaretaker`, `f5Caretaker`) and `f6Landlord('agent')` in one Fix6b test, because those tests relied on "fee 0 = caretaker". Behaviour they assert is unchanged.
3. **A landlord's own listing with a fee, drafted while their default carrier is a caretaker, is now refused** (`caretaker_fee`, 422). Before, that caretaker was silently paid the fee. This is the backstop in `LettingService::agentFor`; the listing-time check covers a caretaker posting.
4. **The caretaker marker lives in a new app table `carrier_kinds`** (migration `2026_11_28_200000_carrier_kinds.php`), keyed by the package's invite id. The app never reads or writes `wk_carrier_links` / `wk_invites` (the arch test forbids it), so the kind is carried to acceptance by writing the carrier id onto the app row when `AgentLinkService::accept` runs. Re-inviting a number with an open invite returns the package's same invite id and updates its kind.
5. **N4 is computed in the app, not the server.** The header ("N Active", "Protected rent in hold") is in `mobile/lib/features/holds/presentation/my_holds_screen.dart`, from `LettingView.isTerminal` (`completed*` or `resolved` only). It misses `cancelled`, `cancelled_refunded`, `expired_refunded`, `refund_due` and cancelled drafts. The server now sends `is_open`; the Flutter worker must use it (below).
6. `linked` in `landlord` is always `true` today (a link is never removed). Marked with a `shortcut:` comment.

## N2 caretaker never paid a fee

- `POST /api/v1/agents/invite` takes optional `kind`: `agent` (default) or `caretaker`. Anything else is a 422.
- The stored kind decides the role. `verified.role` on a listing/invite now comes from it, not from the fee.
- `POST /api/v1/listings` by a caretaker (with `landlord_phone`) and `POST /api/v1/lettings` through a caretaker both refuse a fee above 0 with **422**:

```json
{"ok": false, "error": {"code": "STATE_RULE_VIOLATION", "message": "A caretaker hands over the keys and is not paid an agency fee. Set the fee to ₦0, or ask the landlord to link this person as their agent.",
  "fields": {"violations": [{"code": "caretaker_fee", "message": "A caretaker hands over the keys and is not paid an agency fee. Set the fee to ₦0, or ask the landlord to link this person as their agent."}]}}}
```

- With fee 0 the letting is created with `agency_fee_minor: 0`, `total_hold_minor` = rent, and the payout plan has no fee line for the caretaker. An agent at fee 0 still reads `agent`; an agent with a fee is paid as before.
- **Flutter:** when the caller's link is a caretaker, hide the fee chips and send `agency_fee_minor: 0`; show `error.fields.violations[0].message` if a 422 `caretaker_fee` comes back. The caller's own kind is not exposed yet; use `kind` from the accepted invite or `verified.role` on a flat they listed.

## N1 flat detail names who listed it

`GET /api/v1/listings/{id}` (and the `POST /listings` reply) gain two keys, for owned listings only. `verified.landlord_name` is unchanged.

```json
"listed_by": {"name": "Musa Ibrahim", "role": "caretaker"},
"landlord":  {"name": "Landlord Musa", "linked": true}
```

`role` is `landlord | agent | caretaker`. When the landlord listed it, both name the landlord. External listings have neither key. Suggested copy: "Listed by {listed_by.name} · {role}" and "Landlord {landlord.name}".

## N6 invite shows its kind and the landlord

`GET /api/v1/agents/invites` rows (existing `from_name` kept):

```json
{"id": 12, "from_name": "Landlord Musa", "landlord_name": "Landlord Musa", "kind": "caretaker", "expires_at": "2026-12-01T09:00:00+01:00"}
```

`POST /api/v1/agents/invite` replies `{"invite_id": 12, "kind": "caretaker"}`. Copy: "{landlord_name} wants you as their {kind}."

## N4 My lettings counts only open lettings

Every letting payload (`GET /lettings`, `GET /lettings/{ref}`) has `"is_open": true|false`. False when the deal is in a terminal state (`completed_*`, `resolved`, `cancelled`, `cancelled_refunded`, `expired_refunded`), when `transfer.state` is `refund_due`, or when a deal-less draft was cancelled or expired.

**Flutter worker:** in `my_holds_screen.dart` replace `!x.isTerminal` with `x.isOpen` in both the pill count (`'$active Active'`) and `_ProtectedTotal`'s sum of `totalHoldMinor`. Add `isOpen` (`json['is_open'] as bool? ?? true`) to `LettingView`. Do not change `isTerminal` itself (the receipt screen uses it).

## N3 one refund message

`transfer.refund_message` (string only when `transfer.state == "refund_due"`, otherwise `null`). Existing `transfer` fields and `refunds[]` are unchanged.

```json
"transfer": {"state": "refund_due", "refund_message": "₦1,200,000.00 could not be used because another tenancy now holds the flat. All of it will be returned to you.",
  "refunds": [{"reason": "cannot_fund", "status": "open", "amount_minor": 120000000, "amount_display": "₦1,200,000.00"}], "...": "..."}
```

Show it once instead of repeating the "Nothing more to send" and inbox lines. The trustee strip, the "confirms in ~15 seconds" row and the countdown on a refund_due screen are still app-side: `transfer.expires_at` is already `null` when the account is closed, so hide the countdown when it is null.

## Tests (`tests/Feature/Fix7ServerTest.php`, red first)

All 7 new behaviour tests failed before the change. Mutation: changing the caretaker comparison in `CarrierKinds::assertPayable` turns the two N2 tests red; restored byte-identical (`cmp`). Not run: the Flutter side, `:8210` server on the new payload.

Skipped / unchecked: no sample JSON was captured from a live server (samples are from the test assertions and code); `linked` is a constant; legacy links default to agent.
