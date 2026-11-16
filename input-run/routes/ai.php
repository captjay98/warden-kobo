<?php

declare(strict_types=1);

use App\Mcp\InputRunServer;
use Laravel\Mcp\Facades\Mcp;
use WardenKobo\Mcp\Http\Pipeline;

// MCP servers are registered here (design 19.1): the farmer's AI door behind the token pipeline of 19.6. Nothing in
// this file may reach approve or execute.
Mcp::web('/mcp/input-run', InputRunServer::class)->middleware(Pipeline::for(InputRunServer::ABILITY));
