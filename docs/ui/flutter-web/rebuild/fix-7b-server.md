# Fix 7b (server): the caller's own carrier links in /me

Server only (`mai-gida/app`, `mai-gida/tests`). No package change, `mai-gida/mobile` untouched. Test database `wk_f7_mai_gida`. Full mai-gida Pest run: **226 passed (3330 assertions)** (224 before, plus 2 new). Local commit, unpushed. Kiro has not verified these claims.

## Deviations (read first)

1. **Not red first.** I wrote the code, then the tests, and they passed at once. I then proved they guard it by mutating `UserResource` (`linksOf(0)`): both new tests failed, and the file was restored byte-identical (`cmp`).
2. **Links made before `carrier_kinds` existed are missing from `carrier_links`.** The list reads the app table only (the app may not read `wk_carrier_links`). Such a member gets an empty list, which the app should treat as "agent" (fees allowed), the same default the server uses.
3. One entry per landlord. If a landlord re-invited the same person with another kind, the latest accepted one is listed.

## Field

`GET /api/v1/me` (also the `user` object on register and login, same resource) gains `user.carrier_links`: a list of the caller's own accepted links. Only the caller's own rows; other users are never exposed, and no ids or phones are included. Empty list when none.

```json
{"ok": true, "data": {"user": {"id": 41, "name": "Musa Ibrahim", "...": "...",
  "carrier_links": [
    {"landlord_name": "Landlord Aisha", "kind": "agent"},
    {"landlord_name": "Landlord Bala", "kind": "caretaker"}
  ]}}}
```

A member with no links: `"carrier_links": []`. A landlord who only invites: `[]`.

## The fee rule follows the landlord named

Checked by test: one person linked as agent to landlord A and caretaker to landlord B. Posting a listing naming A with a fee is created. Naming B with a fee is a 422 `caretaker_fee`; naming B with fee 0 is created. The kind is looked up by (landlord, carrier), as `CarrierKinds::assertPayable` does for listings and letting drafts.

**Flutter:** a caller is a caretaker for the flat they list when the link whose `landlord_name` matches the landlord they name has `kind: "caretaker"`. With links to several landlords, decide per landlord once the landlord is known; hide fee chips only for that one. The server enforces it either way.

Tests: `tests/Feature/Fix7ServerTest.php` (the last two tests).

Skipped / unchecked: the Flutter side; matching by `landlord_name` is ambiguous if two landlords share a name (no id is exposed on purpose).
