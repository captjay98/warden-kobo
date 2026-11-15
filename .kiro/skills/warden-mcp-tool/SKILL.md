---
name: warden-mcp-tool
description: Add a Warden MCP tool (read or draft) without breaking the draft-only rule. Use when creating or changing anything under an Mcp/ or Agent/Tools/ folder.
---

# Add a Warden MCP tool

Principle: "Your AI can draft. Only you can approve. Only Warden can pay."

## Pick the base class

- `WardenKobo\Mcp\Tools\ReadTool`: reads and explains. Its context has no `DraftGateway`.
- `WardenKobo\Mcp\Tools\DraftTool`: creates, revises or cancels an open draft through `DraftGateway` (`draft`, `preview`, `cancel`) and nothing else.

Both extend `GuardedTool`: `handle()` is final and runs strict input validation before your `run()`.

## Write it

1. Declare every argument in `fields()` with `Field::text`, `Field::naira`, `Field::integer`, `Field::ref` or `Field::enum`. Unknown fields are refused by name.
2. Money arrives as text (`"147750.50"`), never as a JSON float. `Field::naira` parses it to integer kobo.
3. Implement `run(ToolContext $context, array $input): ToolResult`. Return `ToolResult`, never raw model rows.
4. Use only `DraftGateway` and read-only queries. Do not reference approval, execution, ledger-write or escrow-event classes.

## Never

- Name a tool, class or field with: approve, execute, pay, payment, release, reject, dispute, resolve, dispatch, arrive, code, account, payout, time, clock, advance, break, naive, demo.
- Return a Release or Reject Code, a code hash or a bearer token.
- Put a URL, password, token or key in `.kiro/settings/mcp.json`.

## Prove it

1. Write the test first and watch it fail. Cover: unknown field refused, money as text, no ledger or escrow write, audit row written with secrets redacted.
2. Add the tool to the reviewed list (`McpRegistry`) once task 9B creates it.
3. Run `php .kiro/hooks/tests/run.php` (the `mcp-draft-only` hook) and `composer test`.
4. If the hook blocks the write, fix the tool. Never edit the hook.
