# Warden + Kobo

A Laravel skeleton for money that moves only when the exact approved thing happens.
Kiroween 2026, Skeleton Crew entry. MIT licence.

- `packages/warden-kobo/` shared package (Kobo ledger, Warden approval gate, Escrow state machine)
- `waybill-safe/` App 1
- `input-run/` App 2

## Pinned versions (checked 15 Nov 2026)

| component | version |
|---|---|
| PHP | 8.4.22 |
| Composer | 2.10.1 |
| Laravel (`laravel/framework`) | 13.42.0 |
| Livewire | 4.4.8 |
| PostgreSQL | 17.5 |
| Pest | pinned at task 1.5 (4.x; 5.x needs PHPUnit 13, Laravel 13.42.0 needs PHPUnit 12.5.x) |

Every dependency in each `composer.json` is an exact version, never a range. Each app installs
`warden-kobo/warden-kobo` 0.1.0 through a Composer path repository (`../packages/warden-kobo`).
Neither app depends on the other.

Full README (architecture, honesty notes) is written in task 15.3.
