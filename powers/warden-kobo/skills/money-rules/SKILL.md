---
name: "money-rules"
description: "Apply the Warden + Kobo money rules: integer kobo, *_minor bigInteger columns, Money, Fee::bps, NairaFormatter and NairaInput, idempotency keys, an append-only balanced ledger. Use when writing a migration, model, payload, view, test or calculation that holds, moves, parses or displays an amount of naira in a project that uses the warden-kobo package."
license: "MIT"
metadata:
  author: "Jamal Ibrahim Umar"
  version: "1.0.0"
---

# Money rules

## Overview

Money in this skeleton is an integer count of kobo (N1 = 100 kobo). There is no float, double or decimal anywhere: not in columns, properties, JSON or arithmetic. The ledger is append-only and every posting balances. Every state change carries an idempotency key. These rules are enforced by the package's database triggers and tests, so code that breaks them fails loudly. Follow them in your app so it never has to.

## The rules

1. Amounts are integer kobo. N155,000 is `15_500_000`.
2. Columns are `bigInteger` and their names end in `_minor` (`amount_minor`, `total_minor`, `budget_cap_minor`).
3. Arithmetic goes through `WardenKobo\Money\Money`, never raw floats.
4. The platform fee comes from `Fee::bps`, half-up, integer arithmetic.
5. Naira typed by a person is parsed by `NairaInput::parse()` from a string. No `floatval`, `(float)`, `round()` or `number_format` arithmetic.
6. Display is separate from arithmetic: `NairaFormatter` and `Fx` only format, and are never used to compute.
7. The ledger is append-only. A reversal or refund is a new posting, never an update.
8. Money moves only through `Warden::execute()` and `Kobo::run()` (in practice through `Escrow::apply()`). An app never writes a `kobo_*` table.
9. Every state change has an idempotency key. A repeat returns the stored result and writes nothing.

## Money

`WardenKobo\Money\Money` is a final readonly value object with integer-only constructors:

```php
use WardenKobo\Money\Money;

$item = Money::naira(150_000);        // 15,000,000 kobo (naira * 100, overflow checked)
$carrier = Money::kobo(500_000);      // N5,000
$total = $item->add($carrier);        // 15,500,000 kobo
$total->minor();                      // int, for a *_minor column
```

Methods: `kobo(int)`, `naira(int)`, `zero()`, `minor()`, `add`, `sub`, `mul(int)`, `equals`, `greaterThan`, `lessThan`, `isZero`, `isNegative`. Checked arithmetic throws `MoneyOverflowException` instead of turning into a float. There is no constructor that takes a float or a numeric string.

## Fee::bps

```php
use WardenKobo\Money\Fee;

Fee::bps(Money::kobo(15_000_000), 150);   // 225,000 kobo (1.5%, half-up)
Fee::bps(Money::kobo(15_000_100), 150);   // 225,002 kobo, shown as N2,250.02
Fee::bps(Money::kobo(15_000_000), 0);     // 0
```

`bps` must be 0 to 10,000 and the item must not be negative, or `InvalidArgumentException`. The fee is taken from the seller's share, so `fee + seller_share = item` and `0 <= fee <= item`.

Reference deal: the buyer pays 155,000 (item 150,000 plus carrier fee 5,000). Release pays the seller 147,750, the carrier 5,000 and the platform 2,250.

## Migrations

```php
Schema::create('order_requests', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('workspace_id');
    $table->bigInteger('budget_cap_minor');
    $table->bigInteger('delivery_fee_minor')->default(0);
});
```

Never `->decimal()`, `->float()`, `->double()` or `->integer()` for an amount (a 32-bit integer overflows at about N21 million). Money columns end in `_minor`.

## Parsing and displaying naira

```php
use WardenKobo\Money\NairaInput;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Money\Fx;

NairaInput::parse('147750');          // 14_775_000
NairaInput::parse('₦147,750.00');     // 14_775_000
NairaInput::parse(' 147750.5 ');      // 14_775_050
```

`NairaInput::parse` refuses `"1,47,750"`, `"147750.505"`, `"1e5"`, `"-5"`, `".5"`, `"5."`, an empty string and an amount too large for integer kobo (as "amount too large", never capped). It throws `InvalidNairaInputException` with a message you can show the user.

```php
NairaFormatter::forRole(15_500_000);    // ₦155,000   (role screens: whole naira, or exactly two decimals, never rounded)
NairaFormatter::forRole(225_002);       // ₦2,250.02
NairaFormatter::forLedger(15_500_000);  // 15,500,000 kobo (console tape: integer kobo, thousands separators, no naira sign)
Fx::usdLine(14_775_000);                // $105.54    (fixed display rate, N1,400 = $1, half-up)
```

Role screens use `forRole`. Only a ledger tape or console shows raw kobo through `forLedger` (there is also `forConsole`, the naira form with the exact kobo beside it). Label the USD line "Fixed display rate: ₦1,400 = $1" (`Fx::LABEL`). It is display only and must never feed a calculation.

## Idempotency keys

Every ledger or escrow write is keyed. The key is unique per workspace (`kobo_postings (workspace_id, idempotency_key)` and `escrow_events (workspace_id, idempotency_key)`). A repeat returns the stored result and writes zero rows; a lost race on the unique key falls back to reading the winner's result.

- Funding: `fund:{charge_id}`, set by `Warden::approve`.
- Escrow events: your own stable key per intent, for example `dispatch:{dealId}`, `arrive:{dealId}`, `return:{dealId}`.
- Sweeper: `sweep:{deal}:{state}:{deadline}`, so a deadline fires once however often the sweeper runs.
- One `Warden::execute` key becomes `{key}:release`, `{key}:capture`, `{key}:refund` and `{key}:freeze` postings.

A key must describe the intent, not the attempt. Never put a timestamp or random value in it, or a retry will pay twice.

## The ledger

- Double entry: each posting has debit and credit entries. A deferred constraint trigger asserts `SUM(debit) = SUM(credit)` per posting at commit.
- Append-only: `UPDATE` and `DELETE` on `kobo_entries`, `kobo_postings`, `warden_approvals` and `escrow_events` raise an error at the database.
- `Kobo::run($key, $operation, $callback, ?$dealId)` runs one operation in one transaction: deal row then hold row locked `FOR UPDATE`, replay by key, all legs or none. `placeHold`, `capture` (N legs), `refund`, `freeze`, `releaseFrozen` and `snapshot` are built on it. `snapshot($dealId)` returns `placed`, `remaining`, `available` and `frozen`; `remaining = available + frozen`, and a terminal deal's hold is 0.
- A capture or refund may draw only on `available` unless it is drawing on the frozen part on purpose.

Do not call `Kobo::run` from an app to invent a new kind of movement. Express it as an escrow event and a payout plan, so it goes through `Warden::execute` with its checks.

## Checklist before you finish

- [ ] No `float`, `double`, `decimal`, `floatval`, `round(` or `number_format(` on an amount
- [ ] Every money column is `bigInteger` and ends in `_minor`
- [ ] Naira input goes through `NairaInput::parse`, naira output through `NairaFormatter`
- [ ] Fee through `Fee::bps`, total through `Money::add`
- [ ] Every write has an intent-based idempotency key
- [ ] No app code writes a ledger table or updates a posted row
- [ ] A test asserts the reference numbers and that a repeat writes nothing

## Troubleshooting

### Error: `MoneyOverflowException`
**Cause:** an amount or a product does not fit in a 64-bit integer.
**Solution:** refuse the input with a plain message. Never cast to float to make it fit.

### Error: `posting N is not balanced`
**Cause:** a posting's debits and credits differ.
**Solution:** you are writing legs by hand. Use `Escrow::apply` and a payout plan instead.

### Error: a repeat charged twice
**Cause:** the idempotency key changed between attempts.
**Solution:** derive the key from the intent (event and deal id), not from the time or a random value.
