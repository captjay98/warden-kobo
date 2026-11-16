<?php

declare(strict_types=1);

// Only what this app changes in bref/laravel-bridge's config; the rest merges in from the package.
return [
    // Livewire already uploads straight to S3 with its own presigned request (config/livewire.php); the bridge's second route
    // (`/signed-upload-url`) would be an extra door that nothing uses.
    'uploads' => [
        'route' => null,
    ],
];
