<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Context;

use Laravel\Mcp\Request;

/** Builds the context for a transport call. Bound by the transport pipeline (9B.6). */
interface ToolContextFactory
{
    public function make(Request $request): ToolContext;
}
