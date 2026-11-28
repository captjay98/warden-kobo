# Fix 9b server: codes guard, list and detail speed, flaky test

Scope: `mai-gida/` only (app, database, tests). No package, no mobile, no push. Test database `wk_mai_gida_fix9b`.

## Deviations first

1. **A migration was added** (`2026_11_28_230000_letting_codes_revealed_at`, one nullable `codes_revealed_at` timestamptz on `lettings`). The brief did not name it, but the field needs somewhere to live and the package cannot be touched. It is already applied to the dev database `wk_dev_mai_gida` (additive, the only pending migration), so the :8210 server needs no restart. Without it the reveal would fail on the dev DB.
2. **N5: the detail was not slow in the server.** In-process on the dev DB, `GET /lettings/{ref}` took 13 to 18 ms (14 to 27 queries) before any change, for all 47 of user 1's lettings. The 8 to 14 s seen in the browser is therefore not the detail query path. Likely causes, not proven here: the PHP built-in server queueing the parallel calls the web app fires on load (the list took about 590 ms and `/today` about 240 ms each, so a burst of them queues), or `CACHE_STORE=database` on a dev DB with no `cache` table (every request 500s, measured; the :8210 server runs with `CACHE_STORE=file`). I did not time the live server because that needs a token. The list and `/today` were the real hot spots and are fixed below.
3. The list target (under 1.5 s) was already met at about 0.5 s in-process. I fixed the query pattern anyway because it was 1068 queries for 48 rows, which grows with every letting a member holds.
4. The query caps in the test are 40 (list) and 30 (detail), plus "list queries are identical for 2 lettings and for 8". They are tighter than the brief's 60/40 suggestion for the list and looser for the detail, chosen from the measurements below.
5. The flaky-test fix changes three assertions in `HandoverAndDisputeTest.php` to a whole-token check (see below). No code under test changed.

## N3: codes re-reveal

**Why a re-reveal rotates.** `PartyGate::issueCodes` calls `CodeIssuer::issue`. That method revokes any unconsumed pair, generates two new random 4-digit codes, and stores only `HMAC(app key, salt . code)` plus the salt. The plaintext exists only in the return value. Nothing can read an old code back, so a second open can only issue a new pair. A "return the same codes" option needs a package change (store an encrypted tenant-only copy). It was not needed.

**Done without a package change.**

- `GET /api/v1/lettings/{ref}` (and every letting in the list) now carries `codes_revealed_at`: `null` until the tenant first reveals, then an ISO-8601 timestamp (the time of the first reveal; a confirmed replacement does not change it).
- `POST /api/v1/lettings/{ref}/codes/reveal`: when `codes_revealed_at` is set and the caller is the tenant, a request without `confirm_replace: true` is refused and nothing changes (the first pair keeps working). With `"confirm_replace": true` it behaves as before.
- The guard applies only to the tenant. Anyone else still gets the package's existing answer (not found or refused).

Refusal (HTTP 422, the existing `STATE_RULE_VIOLATION` envelope):

```json
{
  "ok": false,
  "error": {
    "code": "STATE_RULE_VIOLATION",
    "message": "You already opened your codes. Opening them again makes a new pair and the old pair stops working.",
    "fields": {
      "reason": "codes_already_revealed",
      "violations": [
        {
          "code": "codes_already_revealed",
          "message": "You already opened your codes. Opening them again makes a new pair and the old pair stops working."
        }
      ]
    }
  }
}
```

Request to replace: `POST /api/v1/lettings/{ref}/codes/reveal` with body `{"confirm_replace": true}`. Success is unchanged: `{"ok":true,"data":{"release":"####","reject":"####"}}`.

Agent submitting an old code after a confirmed replace: unchanged existing answer, 422 `{"ok":false,"error":{"code":"VALIDATION_ERROR","message":"That code is not right."}}`.

Flutter note: on open, show the codes only by calling reveal when `codes_revealed_at == null`. If it is set, show a confirm step ("You already opened your codes...") and send `confirm_replace: true` only when the tenant agrees. The app cannot show the old codes again; it never has them after the first screen.

Test (`tests/Feature/Fix5ServerTest.php`, last section "N3"): `codes_revealed_at` null before, set after the first reveal; second reveal without confirm and with `confirm_replace:false` refused with the code and sentence above, with no code digits in the refusal; with confirm OK; the old release code is refused with "That code is not right."; the new one releases (`completed_released`). Written red first (failed on `codes_revealed_at` null).

## N5: speed (dev DB `wk_dev_mai_gida`, user 1 as tenant, 48 lettings, in-process requests)

| Endpoint | Before | After |
|---|---|---|
| `GET /lettings` (48 rows) | 588 ms, 1068 queries (SQL 267 ms) | 201 ms, 26 queries (SQL 25 ms) |
| `GET /today` | 243 ms, 470 queries | 52 ms, 20 queries |
| `GET /lettings/{ref}` worst of 47 | 18 ms, 26 queries | 17 ms, 21 queries (max) |
| `GET /listings` | 100 ms, 108 queries | unchanged (not in scope) |

The response body of the list is byte-identical before and after (54,266 bytes).

**Causes.** Per letting the list asked for the transfer status 4 times (3 queries each), the deed row 3 times, the deal state twice, the user names twice, the listing again, and the draft check.

**Fix.**

- `Letting` can now remember per-view answers (`beginMemo`, `memoized`, `prime`, `endMemo`; `refresh()` clears them). It is off by default, so every write path reads the database exactly as before. `LettingResource` turns it on for the duration of one `toArray` and turns it off in a `finally`.
- `LettingLookup::dealState`/`dealRow`, `VirtualAccountService::transferStatus`, the deed check (`Letting::deedSigned`), the listing, the names and the landlord's bank label are read once per view.
- New `LettingPrimer` fetches those facts for the whole list in about 8 queries (`whereIn` on deals, deeds, drafts, pending receipts, accounts, refunds; one bank label per landlord) and hands each letting its slice. Used by `LettingBoard::rows`, so `/lettings` and `/today` both gain.

Test: "the lettings list costs the same few queries for 2 lettings or for 8, and the detail stays under its cap" (list 8 rows must equal the 2-row count and be at most 40; detail at most 30). Mutation check: with the `LettingPrimer` call commented out the test fails ("list queries grew with the rows: 20 for 2, 68 for 8"); restored byte-identically (`cmp`).

Profiling scripts (read-only, not committed): `/Users/captjay98/projects/warden-kobo/.tmp/f9b/prof*.php`.

## Flaky test

`HandoverAndDisputeTest` (the "Codes never appear in any stored row" assertions, about lines 225 and 283): `hdStoredCodeText()` joins hashes and salts, and a random 4-digit code can sit inside a 64-character hex string by chance. New helper `hdHoldsCode($text, $code)` counts a code only when no hex character touches it on either side, so a real leak (`"1234"`, `code=1234`) is still caught and a substring of a hash is not. The package's own tests are untouched.

## N7: Today or Explore at sign-in (answer only)

No new server field is needed. After sign-in call `GET /api/v1/today`: it returns `{"items":[...],"counts":{...},"total":N}`, where `total` counts the cards that need this member (lettings plus pending agent invites).

- `total > 0`: open Today.
- `total == 0`: open Explore. A member who has lettings but nothing waiting on them lands on Explore and reaches their lettings from My lettings; if you would rather send them to My lettings, use `GET /lettings?per_page=1` and read `data.page.total` (also existing).
- A member with no lettings at all gets `total: 0` and the same Explore landing.
- `/today` now costs about 20 queries and 50 ms, so calling it at sign-in is cheap.

## Verification

- `php vendor/bin/pest` in `mai-gida` with `DB_DATABASE=wk_mai_gida_fix9b`: **268 passed (3932 assertions)**, 0 failed, 153 s. (Before this item the suite was 243 per the web API fields note; this item added 2 tests, the rest came from other items since.)
- Disk: 4.8 GiB free after the run (floor 4 GB). No builds. `:8210` not touched.
- Commits (local, unpushed): `720c32d` (N3), `fe81a08` (N5 and flaky test).

Not checked: the live :8210 server timing (needs a token); the Flutter side of `confirm_replace`; the other users' lists (only users 1 and 3 profiled). Risk: the per-view memo is per `Letting` object. Any new code that mutates a letting and then renders it through `LettingResource` is safe because the memo is created inside `toArray`, but code that calls `beginMemo()` itself must call `endMemo()` before mutating.
