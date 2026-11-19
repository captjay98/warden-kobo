# warden-kobo (Kiro power)

Build money flows on the Warden + Kobo skeleton: integer ledger, exact-payload approval gate, escrow state machine, draft-only MCP.

This power is for a developer who has a Laravel project that uses (or is about to use) the `warden-kobo/warden-kobo` Composer package. It teaches Kiro the package's real API and its rules, so it stops short of the mistakes the package is built to prevent (float money, a second door to payments, an AI that approves).

It follows the Agent Plugins 1.0.0 format: `plugin.json`, `skills/`, `mcp.json`.

## What is in it

| Part | Purpose |
|---|---|
| `skills/build-an-app-on-warden-kobo` | Install the package, label the neutral roles, set the fee, implement `PayoutAccountResolver` and `LiveCondition`, draft with `Warden::draft`, approve with `Warden::approve`, apply `Escrow::apply` events, use the Clock classes, write the `lang/en` outcomes |
| `skills/money-rules` | Integer kobo, `*_minor` bigInteger columns, `Money`, `Fee::bps`, `NairaFormatter`, `NairaInput`, idempotency keys, the append-only balanced ledger |
| `skills/deploy-to-aws` | The proven AWS recipe for a Bref Laravel app: Lambda behind a Function URL behind CloudFront, one Aurora Serverless v2 cluster that pauses, SQS, S3, SSM secrets; both routes (Bref Cloud and `osls`), the two-pass first deploy, the build recipe, the Aurora setup and the problems the first live deploy found |
| `skills/warden-mcp-tool` | Add a read or draft MCP tool without breaking "Your AI can draft. Only you can approve. Only Warden can pay." |
| `skills/heist-edge-and-planned-shapes` | The built heist (fee at the door), the MCP 401 for an unknown token, the edge-landing pattern, and the MaiGida shapes that are still PLANNED (reject with no carrier leg, state rule packs) |
| `mcp.json` | The `warden` read-only MCP server (`php artisan warden:mcp`, stdio) |

## Install

From a local path:

```bash
kiro-cli powers install /path/to/warden-kobo/powers/warden-kobo
```

From GitHub:

```bash
kiro-cli powers install https://github.com/<owner>/<repo>
```

The install is recorded in `~/.kiro/powers/installed.json`. Remove it with `kiro-cli powers uninstall warden-kobo`. In the IDE you can also use Powers, Add Custom Power, Local Directory.

## What activates it

The keywords in `plugin.json`: warden, kobo, escrow, approval gate, ledger, double-entry, payout, idempotency, draft-only MCP, naira. Ask Kiro something like "add an escrow approval gate to my Laravel app" or "split a payout atomically in kobo" and the power and its skills are offered. For deployment, ask "deploy this to AWS" or "why does the deployed app return a 500" and `deploy-to-aws` is offered.

## The MCP server

`mcp.json` registers `warden`, started as `php artisan warden:mcp`. It is read-only: `get_deal_state` and `get_ledger_tape` for one workspace.

Before it works in your project:

1. Install the package and run `php artisan migrate`.
2. Create the read-only database role: `php artisan warden:mcp-role --password=<at least 12 characters>`.
3. Set these in your project's `.env` (Laravel reads them; the power does not carry any value): `WK_MCP_WORKSPACE` (the workspace id the server may read), `WK_MCP_DB_USERNAME` (default `wk_mcp`), `WK_MCP_DB_PASSWORD`.

`mcp.json` holds a command and arguments only. It has no secrets, URLs or tokens, and it must stay that way.

The entry runs `php artisan` with no working directory, so the client has to start it in your project's root. If your client starts it elsewhere, copy the entry into your project's own MCP settings with the path to your `artisan` (for example `["path/to/app/artisan", "warden:mcp"]`).

## Honesty

The package runs on a deterministic sandbox payment processor. It is a ledger and an approval gate, not a deposit holder. Holding customer funds in production needs a licensed escrow or trustee partner. Disputes are decided by a person.

## Licence

MIT, Jamal Ibrahim Umar.
