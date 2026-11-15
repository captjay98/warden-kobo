---
inclusion: always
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

- `laravel-boost` (`php artisan boost:mcp`): schema and framework questions.
- `postgres-readonly`: connects only through `${WK_MCP_DATABASE_URL}`, the `wk_mcp` read-only role. The role is the guarantee; the server's read-only transaction mode is a second layer. The package (`@modelcontextprotocol/server-postgres`) is archived upstream, so it is pinned exactly and the role does the real work.
- `playwright` (`@playwright/mcp`, pinned): screenshots and click-throughs for the 10A/11A tasks.
- `warden` (`php artisan warden:mcp`, stdio): the read-only deal and ledger server.

`mcp.json` holds commands, flags and `${ENV}` references only; `tests/Unit/Mcp/McpSettingsTest.php` fails on anything else and on anything that looks like a credential. Never put a URL, a password, a token or a key in it.
