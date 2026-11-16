---
inclusion: fileMatch
fileMatchPattern: ["packages/**/*.php", "waybill-safe/app/**", "input-run/app/**", "**/database/migrations/**", "**/lang/**", "**/resources/views/**"]
---

# Money

- Money is an integer count of kobo (N1 = 100 kobo). Columns are bigInteger and end in `_minor`. Never float, double or decimal, in columns, properties, JSON or arithmetic.
- Use the Money value object: integer-only constructors, checked add/sub/mul, MoneyOverflowException. Fee::bps is half-up integer arithmetic.
- The ledger is append-only. Reversals and refunds are new postings. Every posting balances (sum debit = sum credit).
- Every state change carries an idempotency key. A repeat returns the stored result and writes nothing. The funding key is fund:{charge_id}.
- Money moves only through Warden::execute() and Kobo::run(). Apps never write ledger tables.
- Display only: NairaFormatter gives the naira form (naira sign, thousands separators). The USD line is a fixed-rate display (N1,400 = $1, intdiv($kobo + 700, 1400)). Naira input is parsed by NairaInput from strings to kobo, with an oversize refusal; no float, floatval or round.
- Reference deal (WaybillSafe): buyer pays 155,000 = item 150,000 + carrier 5,000; release pays seller 147,750, carrier 5,000, fee 2,250.
