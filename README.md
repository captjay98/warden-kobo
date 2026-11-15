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
| Pest | 4.7.8 (with pest-plugin-laravel 4.1.0 in the apps) |
| PHPUnit | 12.5.33 (Pest 4.7.8 conflicts with PHPUnit above 12.5.33) |
| Property testing | giorgiosironi/eris 1.3.0 |
| Package test harness | orchestra/testbench 11.3.0 |
| MCP server framework (`laravel/mcp`) | 1.2.0 |
| MCP bearer tokens (`laravel/sanctum`) | 4.4.0 (`sanctum.stateful` is empty: tokens only, no cookie auth) |
| AST scan for the draft-only rule (`nikic/php-parser`, dev) | 5.9.0 |

Every dependency in each `composer.json` is an exact version, never a range. Each app installs
`warden-kobo/warden-kobo` 0.1.0 through a Composer path repository (`../packages/warden-kobo`).
Neither app depends on the other.

Full README (architecture, honesty notes) is written in task 15.3.

## Running the tests

```
docker compose up -d postgres      # PostgreSQL 17.5 on 127.0.0.1:5432 (or use any local Postgres)
cd packages/warden-kobo && composer test
cd waybill-safe && composer test
cd input-run && composer test
```

`composer test` first runs `tests/pgsql-guard.php`, which fails the run unless the driver is `pgsql`.
Each project reads `.env.testing`; any variable can be overridden from the shell, for example
`DB_DATABASE=wk_my_task composer test`.
