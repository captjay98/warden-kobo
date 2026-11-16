<?php

declare(strict_types=1);

// Only what this app changes; Livewire's own defaults fill the rest.
return [
    // Uploads go straight from the browser to the private S3 bucket with a presigned request on the deploy (R28.3);
    // locally they use the default disk. The proof photo is one JPEG or PNG of at most 5 MB (R14.3).
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:5120'],
        'directory' => 'livewire-tmp',
        'middleware' => null,
        'preview_mimes' => ['png', 'jpg', 'jpeg'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],
];
