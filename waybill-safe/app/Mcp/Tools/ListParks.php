<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;

/** `list_parks`: the motor parks a deal can start or end at, by id. Read-only. */
final class ListParks extends ReadTool
{
    protected string $name = 'list_parks';

    protected string $description = 'The motor parks a deal can start or end at. Use the id as origin_park or destination_park.';

    public function fields(): array
    {
        return [];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $parks = [];
        foreach ((array) config('parks.list') as $id => $park) {
            $parks[] = ['id' => (string) $id, 'name' => (string) $park['name'], 'city' => (string) $park['city']];
        }

        return ToolResult::ok(['parks' => $parks]);
    }
}
