# Fix 3 server rules: Lagos caution ban and 30-minute virtual account

For the Flutter side. Server only; no mobile file was touched. All amounts are integer kobo (`*_minor`) with a ready `*_display` text.

## 1. Quote check: `POST /api/v1/quotes/check` (screen 06)

Request is unchanged (`text`, `state`). New and changed response fields under `data`:

| Field | Meaning |
|---|---|
| `lines[]` | `key` (`rent`, `agency`, `legal`, `caution`, `inspection`), `label`, `amount_minor`, `display`, `status` (`ok`, `over_cap`, `refused`), `legal_minor` (what may stay; 0 when refused) |
| `legal_total_minor`, `legal_total_display` | rent plus every `legal_minor` |
| `savings_minor`, `savings_display` | NEW. Sum of `amount_minor - legal_minor` over all lines. This is the "Saves you" figure |
| `violations[]` | `code`, `message`, `label`, `legal_status`. NEW code `caution_deposit_refused` with `label` `Banned in Lagos` (platform-rule states would say `Refused by platform rule`) |
| `blocked_fees_minor` | unchanged meaning (whole refused/over-cap fees, now including caution); not the "Saves you" number |

Lagos has a rule flag `refuse_caution_deposit` (pack row, MCP `list_state_rule_packs` shows `refuses_caution_deposit`). Other states allow caution.

The mock row "Caution + inspection (₦215,000) Banned in Lagos" is two server lines, `caution` and `inspection`, both `status: refused`. Group refused lines for the one row; the sum is `amount_minor` of both (₦200,000 + ₦15,000).

### Numbers for the mock 06 text

Text: rent ₦2.5M, agency 15% (₦375k), legal 10% (₦250k), caution ₦200k, inspection ₦15k, state `LA`.

| | Server returns |
|---|---|
| `legal_total_minor` | 300,000,000 (₦3,000,000): rent 2.5M, agency cut to 250k, legal 250k |
| `savings_minor` | 34,000,000 (₦340,000): 125k agency excess + 200k caution + 15k inspection |

Discrepancy to know about: the brief and compare-round-2 quote ₦3,200,000 and ₦390,000. Those are what the server returned before the ban (caution still counted, so total 3.2M; 390k was agency 375k plus inspection 15k). The mock HTML itself shows ₦2,750,000 and "Saves you ₦340,000". The savings matches the mock exactly. The mock's total omits the ₦250,000 legal fee that the same quote states and that is within the Lagos cap, so the server total is ₦3,000,000. If the mock total should be ₦2,750,000, the legal fee line would have to be dropped, which the rules do not support. Needs the owner's call; the Flutter side should read `legal_total_*` as returned.

Also enforced: drafting a letting from a Lagos listing with `caution_minor > 0` is refused (`422 STATE_RULE_VIOLATION`, violation code `caution_deposit_refused`), and the commit-time condition re-check refuses a deed carrying a caution in a banned state.

## 2. Virtual account: `POST /api/v1/lettings/{ref}/checkout` (screen 11)

New field `data.expires_at`: ISO 8601 with offset, 30 minutes after issue, from the app Clock (so Time Machine and the live clock agree). Existing fields (`bank_name`, `account_number`, `account_name`, `expected_minor`, `expected_display`, `status`) are unchanged.

- Before `expires_at`, calling checkout again returns the same account and the same `expires_at`.
- After `expires_at`, calling checkout again marks the old account `expired` and returns a fresh one (new `account_number`, `status: pending`, new `expires_at`). That call is the "get a new account" action. The Flutter countdown can call it when it reaches zero.
- A transfer to an expired account (`POST /api/v1/webhooks/nip`, the sandbox processor) is not credited. The response is `200` with `data.credited: false`, `data.reason: "account_expired"` and `data.message` (plain words: it expired after 30 minutes, no money taken in, open the payment screen again for a new account). The old account's status becomes `expired`.
- Sandbox only issues new numbers; the live Paystack adapter ignores the attempt counter and would need its own expiry handling.

## Files

Migration `2026_11_27_200000_lagos_caution_ban_and_virtual_account_expiry.php` (adds `state_rule_packs.refuse_caution_deposit`, sets it for `LA`, adds `virtual_accounts.expires_at`; run `php artisan migrate`; the dev DB is already migrated). Seeder, model, `QuoteCheckService`, `LettingService`, `StateRulePackCondition`, `VirtualAccountService`, `LettingController`. Tests are at the end of `tests/Feature/ApiGapsTest.php`, plus `LandingPageTest` and `StateRulePackTest`.
