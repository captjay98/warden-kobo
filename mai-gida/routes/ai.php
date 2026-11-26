<?php

declare(strict_types=1);

use App\Mcp\MaiGidaServer;
use Laravel\Mcp\Facades\Mcp;
use WardenKobo\Mcp\Http\Pipeline;

// The member's AI door (MG-R8): behind the token pipeline. Nothing in this file or under app/Mcp may reach approve or execute.
Mcp::web('/mcp/mai-gida', MaiGidaServer::class)->middleware(Pipeline::for(MaiGidaServer::ABILITY));
