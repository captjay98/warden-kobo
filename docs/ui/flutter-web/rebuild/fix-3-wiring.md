# Fix 3 wiring: screens 06 and 11 on the new server rules

Server contract: `fix-3-server-rules.md`. App: `mai-gida/mobile`. Local commit, not pushed.

## Screen 06 Check quote
| Change | Where |
|---|---|
| `QuoteLine` reads `amount_minor`, `legal_minor`; `QuoteAudit` reads `savings_display`, `savings_minor` | `quote_models.dart` |
| Violation code `caution_deposit_refused` maps to the `caution` line | `quote_checker_screen.dart` |
| When caution and inspection are both `refused`, one row "Caution + inspection (sum of their `amount_minor`)" with the server chip ("Banned in Lagos"). One of them alone keeps its own row | `_rows` |
| "Saves you X in blocked fees" uses `savings_display` and shows only when `savings_minor > 0`; an older server falls back to `blocked_fees_minor` | `QuoteAudit.hasSavings` |
| "Legal MaiGida total" reads `legal_total_display` as returned | unchanged |

Total: the server returns ₦3,000,000 for the mock text, the mock shows ₦2,750,000 (the mock omits the ₦250,000 legal fee). The app shows what the server returns; owner's call is open (`fix-3-server-rules.md`). Savings (₦340,000) matches the mock.

## Screen 11 NIP transfer
- `VirtualAccount.remaining`: set in `CheckoutRepository.issue` by `remainingFrom(expires_at, Date header)`. The server `Date` header is used so a wrong phone clock does not move the timer; no header means the phone clock. Clamped to 0..30:00 so a Time Machine server clock cannot show more than 30:00 or a negative.
- The phone clock only counts seconds since the account arrived (`nowProvider`, overridable in tests). A 1 s timer drives the header pill, `mm:ss`; no `expires_at` keeps "Pending"; funded shows "Received".
- At 00:00 the screen invalidates `virtualAccountProvider`, which calls checkout again; the server issues a fresh account after expiry. A brass strip "The last account expired" tells the tenant why the number changed. Refresh runs once per account number, so a skewed clock cannot loop.
- A failed refresh shows the server's own error message (existing error branch).

## Not done or not possible
- "Show the server's message if a transfer is refused as expired": that message (`data.message`, `reason: account_expired`) is only in the `POST /webhooks/nip` reply, which the app never calls. The app learns of the expiry from checkout. The notice text is the app's own wording. A real bank transfer to an expired account would need the server to expose the message on a read endpoint.
- Web: the browser only exposes the `Date` header if the server sends `Access-Control-Expose-Headers: Date`; without it the phone clock is used.
- 06 textarea wrap and 12 strip wrap: the code already matches the mock CSS (14 px/1.4, padding 10/13; strip 12.5 px/1.4). Not re-measured on screen after the button font fix; no change made.
- Time Machine skew was not tested against the live server.

## Proof
- Red first: new tests failed to compile before the model fields existed (`savingsDisplay`, `remaining`, `nowProvider`).
- `flutter analyze`: no issues. `flutter test`: 96 pass (was 88; quote tests 2 new, `test/features/checkout/nip_expiry_test.dart` 6 new).
- Rebuilt `flutter build web --no-pub --base-href /app/` into `mai-gida/public/app` (served http://127.0.0.1:8210/app/ , returns 200). Free disk after: about 10 GiB.
