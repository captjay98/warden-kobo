<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Context;

enum DraftOrigin: string
{
    case App = 'app';
    case AppAgent = 'app_agent';
    case Mcp = 'mcp';
    // The read-only stdio server (9B.11). It never drafts; the value only labels its audit rows.
    case Stdio = 'stdio';
}
