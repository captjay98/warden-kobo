<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\MediaUploadRequest;
use App\Services\Media\MediaStore;
use Illuminate\Http\JsonResponse;

/** `POST /api/v1/media` (fix 4): the one upload door for evidence photos, utility bills and live videos. */
final class MediaController extends ApiController
{
    public function __construct(private readonly MediaStore $media) {}

    public function store(MediaUploadRequest $request): JsonResponse
    {
        $upload = $this->media->store(
            $request->user(),
            (string) $request->validated('purpose'),
            $request->file('file'),
            $request->safe()->only(['capture_source', 'lat', 'lng']),
        );

        $data = ['key' => $upload->key, 'purpose' => $upload->purpose, 'kind' => $upload->kind, 'mime' => $upload->mime, 'size_bytes' => $upload->size_bytes];
        if ($upload->purpose === 'listing_photo') {
            $data += ['width' => $upload->width, 'height' => $upload->height];
        }
        if ($upload->purpose === 'dispute_attachment') {
            $data += ['name' => $upload->original_name];
        }
        if ($upload->purpose === 'live_video') {
            $data['claimed'] = ['capture_source' => $upload->claimed_capture_source, 'lat' => (float) $upload->claimed_lat, 'lng' => (float) $upload->claimed_lng];
        }

        return $this->envelope($data, 201);
    }
}
