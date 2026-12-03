<?php

declare(strict_types=1);

return [
    // Per-environment HMAC secret for POST /webhooks/sandbox (design 8). Empty means every webhook is refused.
    // Proof photos (R28.3): `local` here, `s3` on the deploy.
    // The sample staff accounts `warden:staff` creates (R28.7). The app lists them in its own config/warden-kobo.php.
    'staff' => [],

    // Hours a draft stays open before it expires (R5.1). 24 unless the app sets its own; a value below 1 means 24.
    'draft_ttl_hours' => 24,

    'files' => ['proofs_disk' => (string) env('PROOFS_DISK', 'local')],

    // Lambda: where bin/build-lambda compiled the views (read-only), copied at boot into view.compiled (writable, under /tmp).
    'views' => ['warm_from' => (string) env('VIEW_WARM_FROM', '')],

    'webhook_secret' => (string) env('WK_SANDBOX_WEBHOOK_SECRET', ''),

    // Hours a deal may sit in a state before the sweeper acts (design 6.1). The pickup clock starts at sms_delivered_at (6.4).
    'deadlines' => [
        'dispatch' => 24,
        'transit' => 72,
        'pickup' => 48,
        'return' => 72,
        'collection' => 48,
    ],

    // Hours a proposer may choose per step (deal-deadlines DL-R3). A step not listed is fixed at its default.
    'deadline_bounds' => [
        'dispatch' => ['min' => 12, 'max' => 72],
        'transit' => ['min' => 12, 'max' => 168],
    ],

    // Judge access (design 12, R16.9-R16.11). Judges cannot change any of this; the owner does, through the environment.
    'judge' => [
        'access_code' => (string) env('JUDGE_ACCESS_CODE', ''),
        // Real clock, never the Time Machine. Not earlier than the end of the Kiroween judging period (R16.10).
        'access_until' => (string) env('JUDGE_ACCESS_UNTIL', '2027-01-30T00:00:00Z'),
        'max_accounts' => (int) env('JUDGE_MAX_ACCOUNTS', 200),
        'max_live_deals' => (int) env('JUDGE_MAX_LIVE_DEALS', 3),
        'max_console_actions_per_day' => (int) env('JUDGE_MAX_CONSOLE_ACTIONS', 300),
        'home' => '/console',
        'layout' => 'wk::judge.layout',
    ],

    // The operations panel at /ops. Staff are members with a desk grant: reading needs one of read_roles, acting one of admin_roles.
    'ops' => [
        'enabled' => true,
        'read_roles' => ['resolver', 'origin', 'destination'],
        'admin_roles' => ['resolver'],
        'layout' => 'wk::ops.layout',
    ],

    // Break It's naive MCP server (design 19.12). Off unless the app turns it on; it answers only a token with ability mcp:demo.
    'demo' => [
        'naive_mcp' => (bool) env('WK_DEMO_NAIVE_MCP', false),
    ],

    'invites' => [
        // A carrier invite is valid this long, on the real clock (R23.9).
        'carrier_ttl_hours' => (int) env('WK_CARRIER_INVITE_HOURS', 72),
    ],

    // Per-member limits in the live workspace (R26.6). Judges keep their own (the judge section above).
    'members' => [
        'max_live_deals' => (int) env('MEMBER_MAX_LIVE_DEALS', 5),
        'max_open_drafts' => (int) env('MEMBER_MAX_OPEN_DRAFTS', 10),
        'max_ai_calls_per_hour' => (int) env('MEMBER_MAX_AI_CALLS', 20),
        // A member's own-AI connection token lives this many days (R29.1).
        'mcp_token_days' => (int) env('MEMBER_MCP_TOKEN_DAYS', 30),
        'max_accounts' => (int) env('MEMBER_MAX_ACCOUNTS', 200),
        'signups_per_hour_per_ip' => (int) env('MEMBER_SIGNUPS_PER_HOUR_PER_IP', 10),
    ],

    'accounts' => [
        // Default country for numbers typed without a prefix (R21.2).
        'country' => (string) env('WK_DEFAULT_COUNTRY', 'NG'),
    ],

    'mcp' => [
        // The app's own address, a loopback URL in production, used by the hostile-agent scenario's real HTTP client (design 19.12).
        'self_url' => (string) env('MCP_SELF_URL', ''),
        // Open drafts per workspace across the app and MCP together (R20.14).
        'max_open_drafts' => (int) env('WK_MCP_MAX_OPEN_DRAFTS', 10),
        'rate_per_minute' => (int) env('WK_MCP_RATE_PER_MINUTE', 60),
        'max_body_bytes' => (int) env('WK_MCP_MAX_BODY_BYTES', 16384),
        'owner_token_days' => (int) env('WK_MCP_OWNER_TOKEN_DAYS', 30),
        // Connection for mcp_calls rows; null is the application's default connection.
        'audit_connection' => null,
        // The read-only role of design 14, used by the stdio server and the build-time Postgres MCP.
        'readonly_connection' => 'wk_mcp',
        'readonly_username' => (string) env('WK_MCP_DB_USERNAME', 'wk_mcp'),
        'readonly_password' => (string) env('WK_MCP_DB_PASSWORD', ''),
        'stdio_workspace' => (int) env('WK_MCP_WORKSPACE', 0),
    ],
];
