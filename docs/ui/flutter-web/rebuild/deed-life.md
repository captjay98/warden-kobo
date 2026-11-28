# Deed life (draft TTL) configurable

## Deviations

- The config key is `warden-kobo.draft_ttl_hours`, not `warden.draft_ttl_hours`. Every package setting already lives under the `warden-kobo` config file, so the key follows that.
- A value that is not a positive whole number (0, negative, a string) falls back to 24. This keeps a bad env value from making drafts expire at once.
- One existing MaiGida test changed its expectation: `ApiGapsTest` "the virtual account lasts 24 hours ...". Asking again at +3h now restarts the account to 2 Dec 13:00, because the 14-day deed no longer caps it. The cap itself is still tested in `RealismServerBTest`, with the deed set back to 24h in that test.
- Not run: the 2 `.kiro/hooks` build-state checks fail because other kiro-cli sessions are running on this machine (environment, not code). In the package suite, 3 `IconsTest` tests fail because `node_modules/lucide-static` is not installed. Both failures appeared before this change too.

## Package (one narrow change)

- `packages/warden-kobo/config/warden-kobo.php`: `'draft_ttl_hours' => 24`.
- `Warden::draftTtlHours()` reads it, and `Warden::draft()` uses it in place of the constant. `Warden::DRAFT_TTL_HOURS` (24) stays as the fallback. The time still comes from the Warden's Clock. No `now()` or `Carbon::now()` was added.
- Nothing else in the package changed. WaybillSafe and InputRun set no key, so their drafts still last 24 hours.

## MaiGida

- `mai-gida/config/warden-kobo.php`: `'draft_ttl_hours' => (int) env('MAIGIDA_DEED_HOURS', 336)` (14 days).
- The payment account is still `min(now + account_hours, deed end)`. A tenant can now pay days after the landlord locks. Checkout gets `deed_expired` only after 14 days, and money after that is `paid_late`.

## Tests (red first)

- `packages/warden-kobo/tests/Feature/DraftTtlConfigTest.php`:
  - The default is 24h, and approval at 24h is refused with `DraftExpiredException`.
  - With 336 set, a draft three days old is approved and funded. This test was red before the change.
  - A value of 0 falls back to 24.
- `mai-gida/tests/Feature/RealismServerBTest.php`:
  - A deed locked three days before payment still takes the checkout and funds the hold. This was red before: 422 `deed_expired`.
  - The deed ends 14 days after drafting, and an account asked for 4 hours before that ends at the deed's end. This was red before: the deed lasted 24.

## Suites run

| Project | Result |
|---|---|
| packages/warden-kobo | 1051 pass, 3 fail (`IconsTest`, lucide-static not installed) |
| mai-gida | 197 pass |
| waybill-safe | 363 pass, 1 skipped |
| input-run | 381 pass, 1 skipped |

For the Flutter side, nothing changes in the API shape. `transfer.expires_at` and `deed_expired` behave as before; the deed now just lasts longer.
