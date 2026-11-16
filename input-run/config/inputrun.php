<?php

declare(strict_types=1);

return [
    // R17.4: wherever prices or suppliers appear, the catalog is labelled with this exact text.
    'catalog_label' => 'Sample Feed Mill Catalog',

    // Per-farm default order limit (R15): ₦190,000 in kobo.
    'default_limit_minor' => 19_000_000,

    // Bags per order line (design 11B.1).
    'min_qty' => 1,
    'max_qty' => 1_000,

    // The in-app agent (design 11): provider chosen by configuration, never by code (R15.5, R15.6).
    'agent' => [
        'api_key' => (string) env('AGENT_API_KEY', ''),
        'api_url' => (string) env('AGENT_API_URL', ''),
        'model' => (string) env('AGENT_MODEL', ''),
        'per_workspace_per_hour' => (int) env('AGENT_PER_WORKSPACE_PER_HOUR', 20),
        'daily_ceiling' => (int) env('AGENT_DAILY_CEILING', 800),
    ],
];
