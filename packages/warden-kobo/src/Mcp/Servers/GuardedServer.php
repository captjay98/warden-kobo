<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Servers;

use Laravel\Mcp\Server;
use LogicException;
use WardenKobo\Mcp\McpRegistry;
use WardenKobo\Mcp\Tools\GuardedTool;

/**
 * Base of every product MCP server (design 19.2). It may list only GuardedTools, so every tool goes through strict input,
 * the context rules and the audit; and it can describe its tools for the registered-tools test (19.10c).
 */
abstract class GuardedServer extends Server
{
    /** Record this server and its reviewed tool names in the registry.
     *
     * @param  list<string>  $reviewedTools
     */
    public static function registerAs(string $name, array $reviewedTools): void
    {
        McpRegistry::register($name, static::class, $reviewedTools);
    }

    /**
     * @return list<array{name: string, read_only: bool, destructive: bool, open_world: bool, properties: list<string>}>
     *
     * @throws LogicException when a listed tool is not a GuardedTool
     */
    public static function describeTools(): array
    {
        $defaults = (new \ReflectionClass(static::class))->getDefaultProperties();
        $out = [];
        foreach ($defaults['tools'] ?? [] as $class) {
            if (! is_string($class) || ! is_subclass_of($class, GuardedTool::class)) {
                throw new LogicException(static::class.' lists a tool that is not a GuardedTool: '.(is_string($class) ? $class : get_debug_type($class)));
            }
            /** @var GuardedTool $tool */
            $tool = app($class);
            $a = $tool->annotations();
            $out[] = [
                'name' => $tool->name(),
                'read_only' => (bool) ($a['readOnlyHint'] ?? false),
                'destructive' => (bool) ($a['destructiveHint'] ?? false),
                'open_world' => (bool) ($a['openWorldHint'] ?? false),
                'properties' => array_keys($tool->fields()),
            ];
        }

        return $out;
    }
}
