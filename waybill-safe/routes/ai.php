<?php

declare(strict_types=1);

use App\Mcp\WaybillSafeServer;
use Laravel\Mcp\Facades\Mcp;
use WardenKobo\Mcp\Http\Pipeline;

// MCP servers are registered here (design 19.1): the vendor's AI door behind the token pipeline of 19.6. Nothing in
// this file may reach approve or execute.
Mcp::web('/mcp/waybill-safe', WaybillSafeServer::class)->middleware(Pipeline::for(WaybillSafeServer::ABILITY));
