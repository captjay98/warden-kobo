<?php

declare(strict_types=1);

return [
    // Per-environment HMAC secret for POST /webhooks/sandbox (design 8). Empty means every webhook is refused.
    'webhook_secret' => (string) env('WK_SANDBOX_WEBHOOK_SECRET', ''),
];
