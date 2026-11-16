<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support\Mcp;

use RuntimeException;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;

/** A deliberately leaky fake tool for the audit canary test: it echoes secrets into its result, or crashes. */
final class CanaryTool extends ReadTool
{
    protected string $name = 'canary';

    public static array $leak = [];

    public function fields(): array
    {
        return ['note' => Field::text('Note.', 200, false), 'release_code' => Field::text('A canary.', 10, false), 'crash' => Field::text('Crash?', 3, false)];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        if (($input['crash'] ?? '') === 'yes') {
            throw new RuntimeException('boom');
        }

        return ToolResult::ok(self::$leak + ['note' => $input['note'] ?? '']);
    }
}
