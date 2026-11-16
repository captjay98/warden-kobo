<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support\Mcp;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Servers\GuardedServer;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;

/** A test server with one read tool that reports which workspace it ran in. */
final class EchoServer extends GuardedServer
{
    protected string $name = 'echo';

    protected array $tools = [WhereAmITool::class];
}
