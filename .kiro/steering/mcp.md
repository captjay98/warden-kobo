---
inclusion: auto
name: mcp
description: Use when creating or changing MCP tools, resources, prompts or servers (src/Mcp, app/Mcp, app/Agent/Tools, routes/ai.php, .kiro/settings/mcp.json), or when explaining what an AI may and may not do with Warden.
---

# MCP

Principle: "Your AI can draft. Only you can approve. Only Warden can pay." An AI never approves or executes.

## Exclusion list (R20.2)

No MCP tool, resource or prompt approves a draft, executes a payment, writes a ledger row, writes an escrow event, enters or reveals a Release or Reject Code, or resolves a dispute. None returns a code, a hash of a code or a bearer token.

## Rules

- Tools may only call `DraftGateway` and read-only queries.
- A new tool needs an entry in the reviewed list (`McpRegistry`) and a passing `mcp-draft-only` hook.
- Tool input is strict: unknown fields are refused by name, and money is sent as text, never as a JSON float.
- Every tool call, resource read and prompt fetch is audited, with secrets redacted.

## Build-time servers (`.kiro/settings/mcp.json`)

- `laravel-boost` (`php waybill-safe/artisan boost:mcp`): schema and framework questions. The apps are Laravel projects below the repo root, so the command names the app's `artisan`. Boost registers only when the app runs as `local`, so copy `waybill-safe/.env.example` to `.env` first. It is a dev dependency of both apps, pinned at 2.10.4.
- `postgres-readonly`: connects only through `${WK_MCP_DATABASE_URL}`, the `wk_mcp` read-only role. The role is the guarantee; the server's read-only transaction mode is a second layer. The package (`@modelcontextprotocol/server-postgres`) is archived upstream, so it is pinned exactly and the role does the real work.
- `playwright` (`@playwright/mcp`, pinned): screenshots and click-throughs for the 10A/11A tasks.
- `warden` (`php waybill-safe/artisan warden:mcp`, stdio): the read-only deal and ledger server, `get_deal_state` and `get_ledger_tape`. It reads one workspace, `WK_MCP_WORKSPACE`, through the `wk_mcp` role (`WK_MCP_DB_USERNAME`, `WK_MCP_DB_PASSWORD`; create it with `php waybill-safe/artisan warden:mcp-role --password=...`).

`mcp.json` holds commands, flags and `${ENV}` references only; `tests/Unit/Mcp/McpSettingsTest.php` fails on anything else and on anything that looks like a credential. Never put a URL, a password, a token or a key in it.

## Also forbidden to MCP (R22, R23, design 20.13)

No MCP tool, resource or prompt references `Invites`, `Parties`, `Grants`, `CarrierLinks` or `PartyGate`: an AI never claims an invite, adds a party, creates a grant or accepts a driver. Those are a person's actions, in the app.
