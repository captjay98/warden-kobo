<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Models\MediaUpload;
use Illuminate\Support\Facades\URL;

/** Short-lived signed links to the two kinds of file the API serves: a listing photo and a dispute attachment. */
final class MediaUrls
{
    /** Purposes the file route serves. An evidence photo, a utility bill and a live video are never served here. */
    public const SERVED = ['listing_photo', 'dispute_attachment'];

    /** @param  int|null  $for  the member the link was issued to (a dispute attachment read is audited against it) */
    public function for(MediaUpload $upload, ?int $for = null): string
    {
        return URL::temporarySignedRoute(
            'media.file',
            now()->addMinutes((int) config('mai-gida.media.signed_url_minutes', 10)),
            ['upload' => (int) $upload->id] + ($for === null ? [] : ['for' => $for]),
        );
    }
}
