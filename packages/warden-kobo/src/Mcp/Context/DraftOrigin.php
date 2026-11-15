<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Context;

enum DraftOrigin: string
{
    case App = 'app';
    case AppAgent = 'app_agent';
    case Mcp = 'mcp';
}
