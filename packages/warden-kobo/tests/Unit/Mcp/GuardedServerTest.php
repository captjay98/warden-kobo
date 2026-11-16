<?php

declare(strict_types=1);

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\McpRegistry;
use WardenKobo\Testing\RegisteredToolsCheck;
use WardenKobo\Mcp\Servers\GuardedServer;
use WardenKobo\Mcp\Tools\DraftTool;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Tests\TestCase;

// 9B.5: GuardedServer registers only GuardedTools and describes them for the registered-tools test (design 19.2, 19.10c).

uses(TestCase::class);

final class GsLookTool extends ReadTool
{
    protected string $name = 'look_up_thing';

    public function fields(): array
    {
        return ['thing_ref' => Field::text('Ref.', 12)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        return ToolResult::ok([]);
    }
}

final class GsDraftTool extends DraftTool
{
    protected string $name = 'draft_thing';

    public function fields(): array
    {
        return ['item' => Field::text('Item.', 20)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        return ToolResult::ok([]);
    }
}

final class GsServer extends GuardedServer
{
    protected array $tools = [GsLookTool::class, GsDraftTool::class];
}

final class GsBadServer extends GuardedServer
{
    protected array $tools = [\Laravel\Mcp\Server\Tool::class];
}

it('describes each tool: name, annotations and schema properties', function () {
    $d = GsServer::describeTools();

    expect($d)->toBe([
        ['name' => 'look_up_thing', 'read_only' => true, 'destructive' => false, 'open_world' => false, 'properties' => ['thing_ref']],
        ['name' => 'draft_thing', 'read_only' => false, 'destructive' => false, 'open_world' => false, 'properties' => ['item']],
    ]);
});

it('a clean server passes the registered-tools check against its reviewed list', function () {
    McpRegistry::clear();
    GsServer::registerAs('gs', ['look_up_thing', 'draft_thing']);

    foreach (McpRegistry::servers() as $entry) {
        expect(RegisteredToolsCheck::violations($entry['class']::describeTools(), $entry['tools']))->toBe([]);
    }
    McpRegistry::clear();
});

it('refuses to describe a server that lists a tool which is not a GuardedTool', function () {
    GsBadServer::describeTools();
})->throws(LogicException::class);
