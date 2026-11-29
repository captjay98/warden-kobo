<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\MediaUpload;
use App\Services\Disputes\DisputeThread;
use App\Services\Media\MediaStore;
use App\Services\Media\MediaUrls;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * `GET /api/v1/media/{upload}` (signed, 10 minutes): serves a listing photo or a dispute attachment. The signature is the
 * authority, so a link is as private as the response that issued it. Nothing else under `media/` is ever served.
 */
final class MediaFileController extends ApiController
{
    public function show(Request $request, int $upload, DisputeThread $thread): StreamedResponse
    {
        // A listing photo, a dispute attachment, or the one file a carrier attached when confirming arrival (never any other live video).
        $row = MediaUpload::query()->where('id', $upload)->whereNotNull('attached_at')
            ->where(fn ($q) => $q->whereIn('purpose', MediaUrls::SERVED)
                ->orWhereIn('key', \Illuminate\Support\Facades\DB::table('lettings')->whereNotNull('arrival_media_key')->select('arrival_media_key')))
            ->firstOrFail();
        $disk = \Illuminate\Support\Facades\Storage::disk(MediaStore::disk());
        abort_unless($disk->exists($row->key), 404);

        if ($row->purpose === 'dispute_attachment') {
            $thread->auditAttachmentRead($row, $request->integer('for') ?: null);
        }

        $pdf = $row->mime === 'application/pdf';

        return $disk->response($row->key, null, [
            'Content-Type' => $row->mime,
            'Content-Disposition' => ($pdf ? 'attachment' : 'inline').'; filename="'.($row->original_name ?? basename($row->key)).'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
