# Fix 9 (server): `kind` on GET /api/v1/agents

Server only (`mai-gida/app`, `mai-gida/tests`). No package change, `mai-gida/mobile` untouched, no migration. Test database `wk_f9_mai_gida`, `TMPDIR` `.tmp/t9`. Full mai-gida Pest run: **265 passed, 1 failed (3853 assertions)**; the failure is a pre-existing flaky test (below). Local commit, unpushed. Kiro has not verified these claims.

## Deviations (read first)

1. **`landlord_name` is the caller's own name.** `GET /agents` lists the landlord's linked carriers, so the caller is always the landlord side and every row is a carrier. `landlord_name` therefore repeats the caller's name on each row. It is not a per-row landlord. A carrier calling `GET /agents` still gets an empty list; the carrier's view of landlords is `GET /me` `user.carrier_links` and `GET /agents/invites`, both unchanged. If you meant something else by "landlord side", say so.
2. **Fix 7 already did the invites part.** `GET /agents/invites` already carries `kind` and `landlord_name` (Fix7ServerTest N6). No change.
3. **Flaky test, not mine.** `HandoverAndDisputeTest > reject code triggers Row 1…` failed once in the full run: `Expecting '8d56bb9b90b03b8c83fec79fa10c5…id ₦0.' not to contain '9164'.` (line 274). The test asserts a random 4-digit code is not a substring of the stored text, which includes hex hashes and salts, so a 4-digit run of digits in a hash fails it by chance. It passed 3 of 3 reruns alone. Not changed. The `zero secrets/codes leaked` test (ApiV1ContractTest) passed in this run.
4. **Link made before `carrier_kinds` existed:** `CarrierKinds::of()` returns `agent` when no row exists, so it reads `agent`. Same rule as before.

## Change

`App\Services\Agents\AgentLinkService::agentsOf` adds `kind` (from `CarrierKinds::of(landlord, carrier)`, latest acceptance wins) and `landlord_name`. Existing keys `id`, `name`, `is_default` unchanged and in the same order.

## JSON

`GET /api/v1/agents` as a landlord with a caretaker and an agent:

```json
{
  "data": [
    { "id": 32, "name": "Caretaker 4821", "is_default": false, "kind": "caretaker", "landlord_name": "Landlord 1305" },
    { "id": 33, "name": "Agent 907",      "is_default": false, "kind": "agent",     "landlord_name": "Landlord 1305" }
  ]
}
```

(The envelope keys beside `data` are the same as every other endpoint. Values are illustrative; the shape is what `Fix9ServerTest` asserts, with `toBe` on the exact key set and order.)

`GET /api/v1/agents/invites` (unchanged, as the invited carrier): each item has `id`, `from_name`, `landlord_name`, `kind`, `expires_at`.

## Tests (`tests/Feature/Fix9ServerTest.php`, red first)

Red: 4 failed before the change (kind null / keys missing). Green after.

- agent link and caretaker link, exact row (dataset of 2)
- legacy link with `carrier_kinds` emptied reads `agent`
- one landlord with a caretaker and an agent: each row has its own kind

Needs `Fix6ServerTest.php` loaded for the `f6*` helpers (run the Feature folder, as Fix7/Fix8 do).

Not checked: the Flutter side; the mock-up of "Your caretakers" itself.
