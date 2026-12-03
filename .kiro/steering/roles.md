---
inclusion: fileMatch
fileMatchPattern: ["packages/**", "**/config/roles.php", "**/lang/**", "**/resources/views/**", "waybill-safe/app/**", "input-run/app/**"]
---

# Roles

The package knows only these neutral roles: proposer, approver, buyer, seller, carrier, origin, destination, resolver. Code, config, migrations, views and tests under `packages/` never contain app words (vendor, park, feed mill, farmer, driver and the like).

Each app maps roles to display labels in its own `config/roles.php`; every UI label or message that names a role comes from that mapping.

| role | waybill-safe | input-run |
|---|---|---|
| proposer | Online vendor | AI Buying Agent |
| approver | Buyer | Farmer |
| seller | Online vendor | Feed Mill |
| carrier | Motor Park Driver | Haulage Truck Driver |
| origin | Origin Motor Park | Feed Mill Depot |
| destination | Destination Motor Park | Farm Gate |
| resolver | Platform Dispute Resolver | Platform Arbiter |

Plain-words outcomes ("you receive N147,750") come from each app's lang/en/outcomes.php and next.php, never hard-coded in views.

## Who holds a role (R22, design 20.4)

A role is decided per deal by the deal's own records, never by the client.

- Direct party rows (`deal_parties`, keyed by draft): proposer, seller, approver, buyer, carrier. A member may hold different roles on different deals. The proposer and seller may be one member; the approver and buyer may be one member. A seller or carrier must have a saved payout account. Seller with approver or buyer, and carrier with seller, approver or buyer, is refused.
- Grants (`wk_grants`, managed by the owner artisan command, or by the ops desk action at `/ops/people` for an authenticated owner or resolver in their own workspace, logged to `wk_party_log`; never a plain member, never a Bearer or MCP token): origin and destination scoped to a location ref, resolver unscoped, seller scoped to a catalog supplier.
- Self-serve, invited or owner-assigned: each app declares a `mode` per role in `config/roles.php` (`self_serve`, `invited`, `owner`). Self-serve roles come from sign-up; invited roles come from a phone-bound invite accepted in the inbox; owner-assigned roles come from `warden:member` and `warden:grant`.
- The actor role of `Warden::approve`, `Warden::cancelDraft`, `Escrow::apply` and every role-screen action comes from `PartyGate`. A role in a form field, route parameter, header or Livewire property is ignored.
- A member who is not a party gets "not found". A party whose role the transition table does not allow for the event gets `UnauthorizedActorException`.
- A judge holds every role inside its own sandbox workspace and none in the live workspace.

## The live workspace

One `live` workspace per app database holds the real members, on the real clock. Judge sandboxes (kind `judge`) and the owner workspace (kind `owner`) are separate; Judge mode (console, Time Machine, Break It, the judge token) exists only there.
