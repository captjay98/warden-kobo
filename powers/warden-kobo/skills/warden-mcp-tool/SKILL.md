---
name: "warden-mcp-tool"
description: "Add a Warden MCP tool (read or draft) without breaking the draft-only rule. Use when creating or changing an MCP tool, resource, prompt or server in a Laravel app that uses the warden-kobo package, or when explaining what an AI may and may not do with Warden."
license: "MIT"
metadata:
  author: "Jamal Ibrahim Umar"
  version: "1.0.0"
---

# Add a Warden MCP tool

Principle: "Your AI can draft. Only you can approve. Only Warden can pay." An AI never approves or executes.

## Overview

The package ships an MCP kit under `WardenKobo\Mcp`. A tool is either a read tool or a draft tool. Both go through strict input validation, are audited, and cannot reach the approval or payment code. This skill is the checklist for adding one.

## Pick the base class

- `WardenKobo\Mcp\Tools\ReadTool`: reads and explains. Its context has no `DraftGateway`.
- `WardenKobo\Mcp\Tools\DraftTool`: creates, revises or cancels an open draft through `DraftGateway` (`draft`, `preview`, `cancel`) and nothing else.

Both extend `GuardedTool`. `handle()` is final and runs strict input validation before your `run()`.

## Write it

1. Declare every argument in `fields()` with `Field::text`, `Field::naira`, `Field::integer`, `Field::ref`, `Field::objects` or `Field::enum`. Unknown fields are refused by name.
2. Money arrives as text (`"147750.50"`), never as a JSON float. `Field::naira` parses it to integer kobo.
3. Implement `protected function run(ToolContext $context, array $input): ToolResult`. Return `ToolResult::ok([...])` or `ToolResult::error('...')`, never raw model rows.
4. Use only `DraftGateway` (from `$context->gateway()`, draft tools only) and read-only queries. Do not reference approval, execution, ledger-write or escrow-event classes.

```php
<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;

final class QuoteOrder extends ReadTool
{
    protected string $name = 'quote_order';

    protected string $description = 'Work out what the buyer pays for a price. Creates nothing.';

    public function fields(): array
    {
        return ['price_naira' => Field::naira('The item price in naira, as text, for example "150000".')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        return ToolResult::ok(['price_minor' => $input['price_naira']]);
    }
}
```

A draft tool looks the same but extends `DraftTool` and calls the app's drafting service with `$context->gateway()` and `$context->origin`.

## Register it

1. Put the tool class in the app's server (`WardenKobo\Mcp\Servers\GuardedServer` subclass, `protected array $tools = [...]`).
2. List its name in the server's reviewed list and call `YourServer::registerAs('your-server', YourServer::REVIEWED_TOOLS)` from a service provider's `boot()`. A tool that is not in the reviewed list fails the registered-tools check.
3. Give the server a Sanctum ability constant (for example `mcp:your-server`) and publish it through the connect config so judges and owners can issue a token.

## Route middleware

Use `Pipeline::for('mcp:your-ability')`. It includes `UnknownTokenRefused`, so an unknown or revoked bearer token is a 401, not a 500 redirect to a missing `login` route. Do not hand-build the list.

## Never

- Name a tool, class or field with: approve, execute, pay, payment, release, reject, dispute, resolve, dispatch, arrive, code, account, payout, time, clock, advance, break, naive, demo.
- Return a Release or Reject Code, a code hash or a bearer token.
- Put a URL, password, token or key in an MCP settings file. Commands, flags and `${ENV}` names only.
- Accept a payout account, supplier id or any other money destination from the AI. Destinations come from the app's own records.

## Prove it

1. Write the test first and watch it fail. Cover: unknown field refused, money as text, no ledger or escrow write (count rows before and after), audit row written with secrets redacted.
2. Run the package's registered-tools check against your server.
3. Run your project's test suite and any boundary check you keep for MCP code.
4. If a guard blocks the write, fix the tool. Never weaken the guard.

## Troubleshooting

### Error: unknown field refused

**Cause:** the AI sent a field not declared in `fields()`.
**Solution:** this is intended. Declare the field only if it is safe for an AI to supply. Money destinations never are.

### Error: amount must be sent as text

**Cause:** the AI sent a JSON float or integer where `Field::naira` expects text.
**Solution:** none needed in the tool. The refusal message tells the AI to send `"147750.50"`.
