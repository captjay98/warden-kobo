<?php

declare(strict_types=1);

namespace WardenKobo\Mcp;

/**
 * The reviewed list of MCP servers and the tool names each may register (design 19.10c). Adding or renaming a tool means
 * editing this list, which is the point: the registered-tools test fails until a person has looked.
 */
final class McpRegistry
{
    /** @var array<string, array{class: string, tools: list<string>}> */
    private static array $servers = [];

    /** @param list<string> $reviewedTools */
    public static function register(string $name, string $serverClass, array $reviewedTools): void
    {
        self::$servers[$name] = ['class' => $serverClass, 'tools' => $reviewedTools];
    }

    /** @return array<string, array{class: string, tools: list<string>}> */
    public static function servers(): array
    {
        return self::$servers;
    }

    public static function clear(): void
    {
        self::$servers = [];
    }
}
