<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http;

use WardenKobo\Mcp\Http\Middleware\BearerOnly;
use WardenKobo\Mcp\Http\Middleware\LimitBodySize;
use WardenKobo\Mcp\Http\Middleware\NoCors;
use WardenKobo\Mcp\Http\Middleware\RequireAbility;
use WardenKobo\Mcp\Http\Middleware\RequireHttps;
use WardenKobo\Mcp\Http\Middleware\UnknownTokenRefused;
use WardenKobo\Mcp\Http\Middleware\WorkspaceFromToken;

/**
 * The ordered middleware of an MCP web route (design 19.6). Each stage refuses early. Apps use it as
 * `Mcp::web('/mcp/app', AppServer::class)->middleware(Pipeline::for('mcp:app-ability'))`.
 */
final class Pipeline
{
    public const RATE_LIMITER = 'wk-mcp';

    /** @return list<string> */
    public static function for(string $ability): array
    {
        return [
            NoCors::class,
            RequireHttps::class,
            LimitBodySize::class,
            BearerOnly::class,
            UnknownTokenRefused::class,
            'auth:sanctum',
            RequireAbility::class.':'.$ability,
            'throttle:'.self::RATE_LIMITER,
            WorkspaceFromToken::class,
        ];
    }
}
