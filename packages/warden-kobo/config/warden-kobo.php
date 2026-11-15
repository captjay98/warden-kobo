<?php

declare(strict_types=1);

return [
    // Per-environment HMAC secret for POST /webhooks/sandbox (design 8). Empty means every webhook is refused.
    'webhook_secret' => (string) env('WK_SANDBOX_WEBHOOK_SECRET', ''),

    'mcp' => [
        // Open drafts per workspace across the app and MCP together (R20.14).
        'max_open_drafts' => (int) env('WK_MCP_MAX_OPEN_DRAFTS', 10),
    ],
];
