<?php

declare(strict_types=1);

namespace App\Mcp\Resources;

use Illuminate\Support\Facades\DB;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Resources\GuardedResource;
use WardenKobo\Money\NairaFormatter;

/** `inputrun://farm-profile`: the farm's name, its order limit and where loads are delivered. No account numbers. */
final class FarmProfileResource extends GuardedResource
{
    protected string $uri = 'inputrun://farm-profile';

    protected string $mimeType = 'text/markdown';

    protected string $description = 'The farm profile: farm name, the order limit and the farm gate. Your AI cannot change it.';

    protected function read(ToolContext $context): string
    {
        $user = $context->userId === null ? null : \WardenKobo\Auth\WkUser::query()->find($context->userId);
        $farm = \App\Catalog\FarmProfiles::current($context->workspaceId, $user);

        return $farm === null
            ? "# Farm profile\n\nNo farm profile is set.\n"
            : "# Farm profile\n\n- Farm: {$farm->farm_name}\n- Order limit: ".NairaFormatter::forRole((int) $farm->limit_minor)."\n- Delivered to: the farm gate\n";
    }
}
