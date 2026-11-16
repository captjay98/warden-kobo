<?php

declare(strict_types=1);

return [
    'paths' => [
        resource_path('views'),
    ],

    // Where compiled Blade templates live. On Lambda they are compiled at build time into the package and read as they are.
    'compiled' => env(
        'VIEW_COMPILED_PATH',
        realpath(storage_path('framework/views'))
    ),

    // A compiled name from the path relative to the app, so a build in one directory runs from /var/task.
    'relative_hash' => (bool) env('VIEW_RELATIVE_HASH', false),

    // The package is read-only on Lambda, so a template is never recompiled because of its file time.
    'check_cache_timestamps' => (bool) env('VIEW_CHECK_TIMESTAMPS', true),
];
