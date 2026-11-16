---
inclusion: fileMatch
fileMatchPattern: ["packages/**", "**/config/roles.php", "**/lang/**", "**/resources/views/**", "waybill-safe/app/**", "input-run/app/**"]
---

# Roles

The package knows only these neutral roles: proposer, approver, buyer, seller, carrier, origin, destination, resolver. Code, config, migrations, views and tests under `packages/` never contain app words (vendor, park, feed mill, farmer, driver and the like).

Each app maps roles to display labels in its own `config/roles.php`; every UI label or message that names a role comes from that mapping.

| role | waybill-safe | input-run |
|---|---|---|
| proposer | WhatsApp Vendor | AI Buying Agent |
| approver | Buyer | Farmer |
| seller | WhatsApp Vendor | Feed Mill |
| carrier | Motor Park Driver | Haulage Truck Driver |
| origin | Origin Motor Park | Feed Mill Depot |
| destination | Destination Motor Park | Farm Gate |
| resolver | Platform Dispute Resolver | Platform Arbiter |

Plain-words outcomes ("you receive N147,750") come from each app's lang/en/outcomes.php and next.php, never hard-coded in views.
