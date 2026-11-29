<?php

declare(strict_types=1);

namespace App\Services\Listings;

use App\Models\Listing;
use App\Models\MediaUpload;
use App\Services\Media\MediaStore;
use App\Services\Media\MediaUrls;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use WardenKobo\Auth\WkUser;

/**
 * The ordered photos of a listing (cover = first). A photo is a `listing_photo` upload attached by the listing's owner; the
 * listing card carries `photos[{id, url, w, h}]` with a short-lived signed url and never a storage path.
 */
final class ListingPhotos
{
    /** @var array<int, list<array{id: int, url: string, w: int, h: int}>> request-scoped cache filled by `preload` */
    private array $cache = [];

    public function __construct(private readonly MediaStore $media, private readonly MediaUrls $urls) {}

    /** @param  list<int>  $listingIds */
    public function preload(array $listingIds): void
    {
        $rows = MediaUpload::query()->whereIn('listing_id', $listingIds)->orderBy('position')->orderBy('id')->get()->groupBy('listing_id');
        foreach ($listingIds as $id) {
            $this->cache[$id] = $this->present($rows->get($id, collect())->all());
        }
    }

    /** @return list<array{id: int, url: string, w: int, h: int}> */
    public function for(int $listingId): array
    {
        if (! isset($this->cache[$listingId])) {
            $this->preload([$listingId]);
        }

        return $this->cache[$listingId];
    }

    /**
     * Attach uploads to the listing, after its current photos, in the order given.
     *
     * @param  list<string>  $keys
     * @return list<array{id: int, url: string, w: int, h: int}>
     */
    public function attach(WkUser $owner, Listing $listing, array $keys): array
    {
        DB::transaction(function () use ($owner, $listing, $keys): void {
            Listing::query()->whereKey($listing->id)->lockForUpdate()->first();
            $keys = array_values(array_unique($keys));
            $count = MediaUpload::query()->where('listing_id', $listing->id)->count();
            $max = (int) config('mai-gida.media.listing_photo.max_per_listing');
            if ($count + count($keys) > $max) {
                throw ValidationException::withMessages(['photos' => sprintf('A listing holds at most %d photos. Remove one first.', $max)]);
            }
            $uploads = array_map(fn (string $key, int $i): MediaUpload => $this->media->owned($owner, $key, 'listing_photo', "photos.{$i}.key"), $keys, array_keys($keys));
            foreach ($uploads as $i => $upload) {
                $upload->forceFill(['listing_id' => $listing->id, 'position' => $count + $i + 1])->save();
                $this->media->markAttached($upload, $owner);
            }
        });
        $this->cache = [];

        return $this->for((int) $listing->id);
    }

    /**
     * @param  list<int>  $order  every current photo id, in the new order
     * @return list<array{id: int, url: string, w: int, h: int}>
     */
    public function reorder(Listing $listing, array $order): array
    {
        DB::transaction(function () use ($listing, $order): void {
            $ids = MediaUpload::query()->where('listing_id', $listing->id)->lockForUpdate()->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $given = array_values(array_unique($order));
            sort($ids);
            $sorted = $given;
            sort($sorted);
            if ($ids !== $sorted || count($given) !== count($order)) {
                throw ValidationException::withMessages(['order' => 'Send every photo of this listing once, in the order you want.']);
            }
            foreach ($given as $position => $id) {
                MediaUpload::query()->whereKey($id)->update(['position' => $position + 1]);
            }
        });
        $this->cache = [];

        return $this->for((int) $listing->id);
    }

    /** @return list<array{id: int, url: string, w: int, h: int}> the photos left */
    public function remove(Listing $listing, int $photoId): array
    {
        $photo = MediaUpload::query()->where('id', $photoId)->where('listing_id', $listing->id)->firstOrFail();
        DB::transaction(function () use ($photo, $listing): void {
            $photo->delete();
            // Close the gap so positions stay 1..n and the next photo is the cover.
            foreach (MediaUpload::query()->where('listing_id', $listing->id)->orderBy('position')->orderBy('id')->get() as $i => $left) {
                $left->forceFill(['position' => $i + 1])->save();
            }
        });
        Storage::disk(MediaStore::disk())->delete($photo->key);
        $this->cache = [];

        return $this->for((int) $listing->id);
    }

    /**
     * @param  list<MediaUpload>  $uploads
     * @return list<array{id: int, url: string, w: int, h: int}>
     */
    private function present(array $uploads): array
    {
        return array_map(fn (MediaUpload $u): array => ['id' => (int) $u->id, 'url' => $this->urls->for($u), 'w' => (int) $u->width, 'h' => (int) $u->height], $uploads);
    }
}
