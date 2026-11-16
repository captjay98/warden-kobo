<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Servers;

use WardenKobo\Mcp\Tools\Stdio\GetDealState;
use WardenKobo\Mcp\Tools\Stdio\GetLedgerTape;

/**
 * The read-only stdio server (`warden:mcp`, 9.2 rebuilt on the kit in 9B.11). Started for one workspace; reads through
 * the wk_mcp role; no tool that writes is registered.
 */
final class WardenStdioServer extends GuardedServer
{
    public const REVIEWED_TOOLS = ['get_deal_state', 'get_ledger_tape'];

    protected string $name = 'warden';

    protected string $version = '0.1.0';

    protected string $instructions = 'Read-only view of Warden + Kobo deals in one workspace. Your AI can draft elsewhere; here it can only read.';

    protected array $tools = [GetDealState::class, GetLedgerTape::class];
}
