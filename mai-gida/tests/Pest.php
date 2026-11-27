<?php

declare(strict_types=1);

use Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Property');

/**
 * Fix 4: a stored upload row for `$user`, so a test can attach a media key the API will accept (an API attach needs a real
 * upload owned by the caller). Returns the key. No file is written; tests that read the file use POST /api/v1/media.
 */
function mediaKeyFor(\WardenKobo\Auth\WkUser $user, string $purpose = 'dispute_evidence', string $kind = 'photo'): string
{
    $key = 'media/'.$purpose.'/'.$user->id.'/'.bin2hex(random_bytes(20)).($kind === 'video' ? '.mp4' : '.jpg');
    \Illuminate\Support\Facades\DB::table('media_uploads')->insert([
        'workspace_id' => $user->workspace_id, 'user_id' => $user->id, 'purpose' => $purpose, 'kind' => $kind, 'key' => $key,
        'mime' => $kind === 'video' ? 'video/mp4' : 'image/jpeg', 'size_bytes' => 1, 'created_at' => now(), 'updated_at' => now(),
    ]);

    return $key;
}
