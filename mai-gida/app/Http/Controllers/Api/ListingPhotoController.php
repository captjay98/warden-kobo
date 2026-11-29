<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Services\Lettings\LettingLookup;
use App\Services\Listings\ListingPhotos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * A listing's photos (owner only; anyone else gets "not found"): attach uploads, put them in order, take one off. The first
 * photo is the cover. Reading them is part of `GET /listings` and `GET /listings/{id}`.
 */
final class ListingPhotoController extends ApiController
{
    public function __construct(private readonly LettingLookup $lookup, private readonly ListingPhotos $photos) {}

    public function store(Request $request, int $id): JsonResponse
    {
        $listing = $this->lookup->ownListing($request->user(), $id);
        $max = (int) config('mai-gida.media.listing_photo.max_per_listing');
        $data = $request->validate(['photos' => ['required', 'array', 'min:1', 'max:'.$max], 'photos.*.key' => ['required', 'string', 'max:200']]);

        return $this->envelope($this->payload($this->photos->attach($request->user(), $listing, array_column($data['photos'], 'key'))), 201);
    }

    public function reorder(Request $request, int $id): JsonResponse
    {
        $listing = $this->lookup->ownListing($request->user(), $id);
        $data = $request->validate(['order' => ['required', 'array', 'min:1'], 'order.*' => ['integer']]);

        return $this->envelope($this->payload($this->photos->reorder($listing, array_map('intval', $data['order']))));
    }

    public function destroy(Request $request, int $id, int $photo): JsonResponse
    {
        $listing = $this->lookup->ownListing($request->user(), $id);

        return $this->envelope($this->payload($this->photos->remove($listing, $photo)));
    }

    /**
     * @param  list<array{id: int, url: string, w: int, h: int}>  $photos
     * @return array<string, mixed>
     */
    private function payload(array $photos): array
    {
        return ['photos' => $photos, 'photo_count' => count($photos)];
    }
}
