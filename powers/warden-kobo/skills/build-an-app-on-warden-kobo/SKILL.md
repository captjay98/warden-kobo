---
name: "build-an-app-on-warden-kobo"
description: "Build a new Laravel app on the warden-kobo package: install it, label the neutral roles, set the fee, draft a deal, approve the exact payload hash, apply escrow events and test it. Use when adding an escrow, approval gate, hold, split payout or deal flow to a Laravel project that uses (or will use) warden-kobo."
license: "MIT"
metadata:
  author: "Jamal Ibrahim Umar"
  version: "1.0.0"
---

# Build an app on Warden + Kobo

## Overview

The package gives you three parts. Kobo is a double-entry integer ledger with holds, N-way splits and refunds. Warden is an approval gate: draft a payload, approve its exact hash, re-check at commit time. Escrow is a deal state machine with deadlines, Release and Reject codes and a human resolver. Your app supplies the words, the fee, the parties and the payout accounts. It never writes ledger tables and never re-implements gate or state-machine logic.

Everything below is taken from the package source (`WardenKobo\...`). If a class or signature is not named here, look it up in the package before using it.

## Prerequisites Checklist

- [ ] PHP 8.4, Laravel 13, Livewire 4 (the package pins `illuminate/*` 13.42.0, `livewire/livewire` 4.4.8, `laravel/mcp` 1.2.0, `laravel/sanctum` 4.4.0)
- [ ] PostgreSQL. The ledger uses triggers and `SELECT ... FOR UPDATE`; SQLite is not supported for anything that touches locking
- [ ] The package source on disk, or published to a Composer repository

## 1. Install

The package auto-registers `WardenKobo\WardenKoboServiceProvider`. It loads its own migrations, views (`wk::`), routes and the `warden:sweep` schedule.

```json
"repositories": [
    { "name": "warden-kobo", "type": "path", "url": "../packages/warden-kobo", "options": { "symlink": true } }
],
"require": { "warden-kobo/warden-kobo": "0.1.0" }
```

Pin exact versions, never ranges. Then:

```bash
composer update warden-kobo/warden-kobo
php artisan migrate
```

Config is merged from `warden-kobo` (webhook secret, deadline hours, judge limits, MCP limits). Override through env, for example `WK_SANDBOX_WEBHOOK_SECRET`, `WK_MCP_MAX_OPEN_DRAFTS`.

## 2. Label the neutral roles

The package knows only: proposer, approver, buyer, seller, carrier, origin, destination, resolver. It never contains your product's words. Map them to labels in `config/roles.php`:

```php
return [
    'proposer' => 'Sales Agent',
    'approver' => 'Buyer',
    'buyer' => 'Buyer',
    'seller' => 'Shop',
    'carrier' => 'Courier',
    'origin' => 'Pickup Point',
    'destination' => 'Drop Point',
    'resolver' => 'Dispute Desk',
];
```

Read labels through one helper so no view spells a role name itself:

```php
final class RoleLabel
{
    public static function for(string $role): string
    {
        $label = config("roles.{$role}");
        if (! is_string($label) || $label === '') {
            throw new InvalidArgumentException("No label for role '{$role}' in config/roles.php.");
        }

        return $label;
    }
}
```

## 3. Set the fee and the sample terms

`config/escrow.php`. Money is integer kobo; the fee is basis points of the item price.

```php
return [
    'fee_bps' => 150,                       // 1.5% of the item price, half-up (Fee::bps)
    'return_fee' => 'carrier_fee',
    'sample' => ['item_minor' => 15_000_000, 'carrier_fee_minor' => 500_000, 'fee_bps' => 150],
];
```

## 4. Implement `PayoutAccountResolver`

Warden asks your app for the CURRENT payout-account fingerprint of a payee at commit time and compares it with the fingerprint approved in the payload. A swap after approval blocks the payout.

```php
use WardenKobo\Warden\PayoutAccountResolver;

final class PayoutAccounts implements PayoutAccountResolver
{
    public function fingerprint(string $dealRef, string $role): string
    {
        // $dealRef is the escrow deal id as a string. Return the live fingerprint, or 'none' when no account exists.
    }
}
```

Bind it as a singleton in a service provider. `Engine` and `DeadlineSweeper` pick it up when it is bound:

```php
$this->app->singleton(\WardenKobo\Warden\PayoutAccountResolver::class, \App\Escrow\PayoutAccounts::class);
```

Store only a bank name, a masked number and a fingerprint (a hash). Never store the full account number.

## 5. Add live conditions (optional)

A `LiveCondition` re-reads current data at commit time, never the payload, and blocks the payout by returning `false`.

```php
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Warden\LiveCondition;

final class BudgetCapCondition implements LiveCondition
{
    public function name(): string
    {
        return 'budget_cap';
    }

    public function check(Deal $deal, array $payload, MoneyPlan $plan): bool
    {
        $cap = DB::table('order_requests')->where('workspace_id', $deal->workspaceId)
            ->where('id', (int) ($payload['extras']['request_id'] ?? 0))->value('budget_cap_minor');

        return $cap !== null && $plan->total() <= (int) $cap;
    }
}
```

Tag it so every `Warden` the app builds runs it:

```php
$this->app->tag([BudgetCapCondition::class], \WardenKobo\Warden\Warden::LIVE_CONDITIONS_TAG);
```

Conditions run under the `Standard` profile only. The human resolver skips them.

## 6. Get the engine, never construct parts yourself

`WardenKobo\Workspace\Engine` is the one way in. It gives you `Warden`, `Escrow`, codes and SMS for the current workspace, each on that workspace's own clock, with your resolver.

```php
$engine = app(\WardenKobo\Workspace\Engine::class);

$engine->warden();     // WardenKobo\Warden\Warden
$engine->escrow();     // WardenKobo\Escrow\Escrow
$engine->codes();      // CodeIssuer
$engine->codeEntry();  // CodeEntry
$engine->clock();      // WardenKobo\Clock\Clock for this workspace
```

Every record belongs to a workspace (a tenant). Judge sign-up, workspaces, the console and the sweeper are in the package. Do not write your own sign-up or workspace logic.

## 7. Draft: `Warden::draft`

`Warden::previewPayload(array $input)` builds the payload a draft would store, in memory. It adds `platform_fee_minor` (via `Fee::bps`), `total_minor`, `version`, `kind` and `extras`, and refuses anything that is not an integer count of kobo. `Warden::draft($payload, $proposerRef, ?DraftOrigin $origin)` stores it with its SHA-256 hash and a random token (24 hours to approve).

```php
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Warden\Warden;

$payload = Warden::previewPayload([
    'parties' => ['approver' => "buyer:ws{$ws}", 'proposer' => $seller, 'seller' => $seller, 'carrier' => $carrier],
    'locations' => ['origin' => 'origin-a', 'destination' => 'dest-b'],
    'item' => ['description' => 'Sample parcel', 'amount_minor' => 15_000_000],
    'carrier_fee_minor' => 500_000,
    'fee_bps' => (int) config('escrow.fee_bps'),
    'payout_accounts' => ['seller' => $sellerFingerprint, 'carrier' => $carrierFingerprint],
]);

$draft = $engine->warden()->draft($payload, $payload['parties']['proposer'], DraftOrigin::App);
// $draft->token (the link), $draft->payloadHash, $draft->ref, $draft->expiresAt
```

Put drafting behind one app service (WaybillSafe calls it `DealDrafting`) so your form, your in-app agent and your MCP tools all build the same payload and the same hash. `Warden::draftByToken($token)` and `draftByRef($ref)` look a draft up inside the workspace. `Warden::cancelDraft($draft, $actorRef, $key)` cancels an open draft and writes no ledger row.

A draft is capped per workspace (`DraftLimit`, default 10 open drafts across app and MCP together).

## 8. Approve the exact hash: `Warden::approve`

```php
$deal = $engine->warden()->approve($draft, $hashTheBuyerSaw, "buyer:ws{$ws}");
```

In one transaction it locks the draft, refuses an expired or cancelled draft, refuses a hash that is not the stored one, charges the sandbox processor, records the approval, creates the deal in `funded` and places the hold under the key `fund:{charge_id}`. A repeat returns the same deal. Show the buyer the exact payload and the hash (`<x-wk::fingerprint>` shows the short form).

Approval is always a person. No MCP tool, queue job or bearer token approves.

**Who approves.** `approve` also charges and funds the hold, so the `approver` is always the party who pays. When a task says another party must agree to the exact deal first ("the landlord approves before the tenant pays"), make that party the `proposer`: they draft the exact payload, the payer approves that hash and funds. Do not add a separate app-level "landlord approved" flag beside the gate; the draft by the proposer is that agreement, and it is hashed. (Found in power A/B test 2: all 10 runs added a separate app-level check instead.)

## 9. Move money: events, not ledger writes

Money leaves a hold only through `Warden::execute($deal, $plan, $key, $profile, $confirmedRoles)`, which posts through `Kobo::run`. You almost never call either directly. Apply an event and the package plans the payout, runs `Warden::execute` and records the transition:

```php
use WardenKobo\Escrow\EscrowEvent;

$engine->escrow()->apply($deal->id, EscrowEvent::Dispatch, 'seller', "dispatch:{$deal->id}");
$engine->escrow()->apply($deal->id, EscrowEvent::Arrive, 'carrier', "arrive:{$deal->id}");
```

The signature is `apply(int $dealId, EscrowEvent $event, string $actorRole, string $key, array $input = [])`. The actor role must be allowed for the event (`TransitionTable::actorsFor`), or `UnauthorizedActorException` is thrown. The key is the idempotency key: repeating it returns the stored result and writes nothing.

Events and who may apply them: `dispatch` seller; `cancel` buyer; `arrive` carrier; `release` carrier (after a valid Release Code); `reject_parcel` carrier (after a valid Reject Code); `dispute` buyer; `return_logged` origin or carrier; `seller_confirm` and `seller_contest` seller; `resolve` resolver; `reject_draft` approver. `draft_expired`, `dispatch_expired`, `transit_expired`, `pickup_expired`, `return_expired`, `collection_expired` and `payment_blocked` are system events applied by `warden:sweep` or by the engine itself.

States: `drafted`, `funded`, `dispatched`, `arrived`, `rejected_in_return_transit`, `return_at_origin`, `disputed_pending_resolution`, `resolved`, `cancelled`, `cancelled_refunded`, `expired_refunded`, `completed_released`, `completed_auto_released`, `completed_not_returned`, `completed_returned_refunded` (enum `DealState`). `TransitionTable::rows()` is the full list of legal transitions; any other (state, event) pair throws `IllegalTransitionException`.

Release and Reject codes come from `$engine->codes()->issue($dealId)` (shown to the buyer once, stored hashed) and are checked by `$engine->codeEntry()->enter($dealId, $code, $key)`. Never log them, put them in a Livewire property or return them from MCP.

The human resolver applies `EscrowEvent::Resolve` with `['buyer' => kobo, 'seller' => kobo, 'carrier' => kobo, 'platform' => kobo, 'confirm_new_account' => [roles...]]`. The amounts must sum exactly to the remaining hold; one kobo off is refused.

If a payout check fails (payload changed, payout account swapped, live condition false), `Warden::execute` throws `WardenTamperException` and writes nothing; the engine then freezes the remaining hold and moves the deal to `disputed_pending_resolution`. Nothing retries a blocked payout.

## 10. Time: Clock classes only

In `src/Escrow`, `src/Warden` and `src/Kobo` there is no `now()` and no `Carbon::now()`. Time comes from `WardenKobo\Clock\Clock` (`now(): CarbonImmutable`): `SystemClock` (real), `WorkspaceClock` (real plus the workspace's offset, the Time Machine), `FakeClock` (tests: `set()`, `advanceSeconds()`, `advanceHours()`). Tests bind a `FakeClock` under `Engine::BASE_CLOCK` (`'wk.base_clock'`). `Workspace::advance(24|48|72)` moves one workspace's clock only.

The sweeper (`php artisan warden:sweep`, scheduled every minute by the package) applies due deadline events once each, expires drafts and delivers the simulated SMS. Make sure your scheduler runs (`php artisan schedule:work` locally).

## 11. Words: `lang/en/outcomes.php` and `next.php`

Plain-words outcomes and next steps live in your lang files, not in views. Keys are neutral roles, not labels.

```php
// lang/en/outcomes.php  (outcomes.{event}.{neutral role}; :amount is always NairaFormatter::forRole())
'release' => [
    'seller' => 'You receive :amount',
    'carrier' => 'You are paid :amount for the trip',
    'buyer_none' => 'You pay nothing more; the parcel is yours',
],

// lang/en/next.php  (next.{state}.{neutral role}; :when is the deadline)
'funded' => [
    'seller' => 'Send the parcel at the origin before :when',
    'buyer' => 'The money is held. The seller must send the parcel before :when, or you get it all back',
],
```

`PlainWords::for($plan, $viewerRole, $event)` renders the sentences from a `MoneyPlan`. `PayoutPlanner::projectDraft($payload, 'release')` and `PayoutPlanner::project($deal, $outcome)` give the plan an outcome would post, so a screen can say "you receive N147,750" before anything is approved. The package's `WardenKobo\Testing\PlainWordsConsistency` helper checks that every sentence matches the amounts the planner actually pays; run it against your own lang files.

## 12. Test it

- Pest on PostgreSQL. Write the failing test first and watch it fail for the right reason.
- Test the reference numbers: item 150,000 plus carrier fee 5,000 means the buyer pays 155,000 and release pays seller 147,750, carrier 5,000, platform 2,250.
- Test replay: the same key twice writes one set of rows.
- Test tamper: change the stored payload, or swap a payout account after approval, and assert `WardenTamperException` and zero new ledger rows.
- Concurrency tests (release against reject on the same deal) need separate PHP processes on real PostgreSQL, not SQLite.

## Troubleshooting

### Error: `No current workspace: sign in first.`
**Cause:** `Engine` found no workspace. A console command or queue job has no signed-in user.
**Solution:** call `CurrentWorkspace::set($workspaceId)` for the length of the work, as the sample-deal seeder does, and clear it afterwards.

### Error: `WardenTamperException` with `payout_account`
**Cause:** the live fingerprint differs from the approved one, or no `PayoutAccountResolver` is bound.
**Solution:** bind your resolver as a singleton. If the account really changed, the resolver path confirms it per party.

### Error: `IllegalTransitionException`
**Cause:** the event is not legal from the deal's current state.
**Solution:** check `TransitionTable::eventsFrom($state)`. Do not change the table to get past it.

## Best practices

- Apps use the package through `Engine`, `Warden`, `Escrow`, `Kobo`, `Clock` and the MCP kit only. Never import `WardenKobo\Models` or write a `kobo_*`, `escrow_*` or `warden_*` table.
- Never edit the package's own money code to suit one app. Put app rules in a `LiveCondition`, a resolver or config.
- Label the sandbox: this skeleton runs on a deterministic sandbox processor. Holding customer funds in production needs a licensed escrow or trustee partner; the package is a ledger and approval gate, not a deposit holder.
