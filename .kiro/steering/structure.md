---
inclusion: always
---

# Structure

```
warden-kobo/
  .kiro/                  specs, steering, hooks, agents, MCP settings
  LICENSE                 MIT, Jamal Ibrahim Umar
  README.md
  packages/warden-kobo/   shared package, namespace WardenKobo\ (src/Kobo, src/Warden, src/Escrow, src/Mcp, src/Demo, UI components)
  waybill-safe/           standalone Laravel app (App 1)
  input-run/              standalone Laravel app (App 2)
  docs/                   spec-input, pitch, spec-issues, kiro-usage-log, ui/mocks, ui/screens.md, ui/shots (png ignored)
```

Where code goes:

- Ledger, gate, state machine, clock, codes, sweeper, MCP kit, shared UI components: the package.
- Roles config, fee bps, payout resolver, conditions, screens, app-specific MCP servers and tools, lang files: the app.
- Each app installs the package through a Composer path repository. Neither app imports the other, links to the other, or names the other (owner decision 19 Nov 2026: they are independent entries). A short unlinked line that an app is built on the open-source Warden + Kobo package is fine.

## Accounts, parties, invites, inbox (R21-R27)

In the package (`WardenKobo\`, neutral roles only): `Accounts` (sign-up, sign-in, phone check, payout account), `Parties` (parties, grants, `PartyGate`, `PartyScope`, `VisibleDeals`), `Invites` and `CarrierLinks`, `Inbox` and `Notifier`, `MyDeals`, the live workspace and its gates, the owner artisan commands (`warden:member`, `warden:grant`, `warden:grants`, `warden:live`), sweep-on-read.

In each app: the landing page, the screens and their copy, `config/roles.php` (labels and `mode`), `lang/en/*` (landing, accounts, inbox, outcomes, next), the live seeder, and the wording of the owner commands. An app never defines its own sign-up, sign-in, party, grant, invite or inbox logic.
