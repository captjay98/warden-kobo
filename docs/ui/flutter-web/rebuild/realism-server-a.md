# Realism server A: API shapes for the Flutter side

Covers R-01, R-02, R-03, R-04, R-05, R-11 and R-13 from `realism-audit.md`. All routes are under `/api/v1`, wrapped in the usual `{ "data": ... }` envelope. Tests: `mai-gida/tests/Feature/RealismServerATest.php` (50 pass).

## R-01 Banks

`GET /banks` (public, no token)

```json
{ "data": { "banks": [ { "code": "058", "name": "GTBank", "type": "commercial", "popular": true } ], "source": "sandbox" } }
```

- `type`: `commercial`, `non_interest`, `fintech`, `microfinance`. The 8 popular banks come first (`popular: true`), the rest follow.
- `source`: `sandbox` (fixed list, 35+ banks incl. Opay, Moniepoint, Palmpay, Kuda, Jaiz, TAJ, MFBs), `paystack` (live list, cached 24 h) or `fallback` (live driver, Paystack down: fixed list shown, say so in the UI).
- `POST /verifications/bank` and `/verifications/bank/resolve`: `bank` now takes a bank code from this list. The six old keys (`gtbank` ...) still work. In the sandbox any other code resolves to a stable fixture name.
- `VerificationResource` gains `bank_name`; `/me` and the letting payload (`landlord_payout`) show the bank by name.

## R-02 Name match

Server-side only. Titles (Alhaji, Hajiya, Chief, Dr, Mallam, Engr, Barr, Mrs, Mr), case, word order and single-letter initials are ignored. A match needs every token of the shorter name, or at least 2 tokens. A mismatch is a 422 with `error.fields.reason = "name_mismatch"`, never a silent verified. `/verifications/bank/resolve` returns `name_matches_profile` (bool) and `name_match` (`matched` or a reason).

## R-03 NIN wording

`POST /verifications/bank` takes an optional `id_kind`: `nin` (default) or `bvn`. The response carries:

| field | sandbox | live |
|---|---|---|
| `status` | `verified` | `bank_name_matched` |
| `label` | "Sandbox check: no real NIN or BVN lookup" | "Bank name matched" |
| `id_kind` | `nin` or `bvn` | same |
| `verified_at` | set | `null` (no NIN time is stamped) |

Both statuses let a landlord lock a deed. Flutter: show `label`, never the words "NIN verified".

## R-04 Quote checker

`POST /quotes/check`: no Lagos default. The state is the request's `state`, else a guess from the quote text, else `NG_DEFAULT`. New fields: `state_source` (`request`, `text`, `default`), `warnings` (list of `{code, message}`), `message` (set when `verdict = "unclear"`). New `verdict` value `unclear`: fewer than 2 money lines were read and nothing was flagged. Flutter must show it as "could not read", not as clean.
New parsed lines (status `unchecked`, counted in the total): `service` (Service charge), `survey`, `documentation`. Agreement fee and commission are read as agency/legal lines.

## R-05 Rent period

The quote result has `rent_period`:

```json
{ "period": "monthly", "months": 1, "stated_minor": 8000000, "stated_display": "₦80,000", "annual_minor": 96000000, "annual_display": "₦960,000" }
```

`period`: `annual`, `monthly`, `quarterly`, `half_year`, `assumed_annual` (no period said, warning `rent_period_assumed`), `unsupported` (warning `rent_period_unsupported`, rent not checked). Per month, monthly, pm, 6 months, half year, quarterly are read. The rent line label becomes "Rent (₦80,000 × 12)". A fee quoted per month is not mistaken for the rent.

## R-11 States

`GET /states` (public):

```json
{ "data": { "states": [ { "code": "KN", "name": "Kano", "legal_status": "platform_rule", "default_rule": true, "agency_cap_pct": 10 } ] } }
```

37 rows (36 states and FCT `FC`), sorted by name; `NG_DEFAULT` is not listed. Only Lagos (`LA`), Kaduna (`KD`) and the FCT have their own pack; the rest are `default_rule: true`, `legal_status: platform_rule`. Show "MaiGida default rule, not state law" where `default_rule` is true. `state` in create-listing, import-listing and quote-check takes a code or a name ("Kano", "kano state"); an unknown name is a 422.

## R-13 Phones

Register, login, agent invite and `tenant_phone` on a letting normalise `08034421908`, `+2348034421908`, `2348034421908` and `+23408034421908` to `+2348034421908` (`app/Support/NigerianPhone.php`). A number that is not a Nigerian mobile (prefixes 070, 080, 081, 090, 091 plus 8 digits) is a 422 on that field with a plain message. The package `PhoneNumber` is untouched.

## Not done / notes

- Fintech and MFB bank codes in the sandbox list were recalled, not read from Paystack (comment in `BankDirectory`); the live driver uses Paystack's own list.
- The full Pest suite is not green at this commit only because of the parallel payments worker's in-flight files (`RealismServerBTest`, two `ApiGapsTest` 24 h tests, the `ApiV1ContractTest` double-letting guard change). They are outside this item.
