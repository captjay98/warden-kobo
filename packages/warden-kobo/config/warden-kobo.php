<?php

declare(strict_types=1);

return [
    // Per-environment HMAC secret for POST /webhooks/sandbox (design 8). Empty means every webhook is refused.
    'webhook_secret' => (string) env('WK_SANDBOX_WEBHOOK_SECRET', ''),

    // Hours a deal may sit in a state before the sweeper acts (design 6.1). The pickup clock starts at sms_delivered_at (6.4).
    'deadlines' => [
        'dispatch' => 24,
        'transit' => 72,
        'pickup' => 48,
        'return' => 72,
        'collection' => 48,
    ],

    'mcp' => [
        // Open drafts per workspace across the app and MCP together (R20.14).
        'max_open_drafts' => (int) env('WK_MCP_MAX_OPEN_DRAFTS', 10),
    ],
];
