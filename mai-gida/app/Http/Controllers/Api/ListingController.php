<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Contracts\ListingFeedInterface;
use App\Http\Requests\Api\CreateListingRequest;
use App\Http\Requests\Api\ExploreListingsRequest;
use App\Http\Requests\Api\ImportListingRequest;
use App\Http\Requests\Api\ListingCheckRequest;
use App\Http\Resources\ListingResource;
use App\Services\Listings\ListingImportService;
use App\Services\Listings\ListingPhotos;
use App\Services\Listings\ListingService;
use App\Services\Quotes\QuoteCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

/** Thin controller (R-soc): FormRequest in, Service call, API Resource out. Zero queries here. */
final class ListingController extends Controller
{
    public function __construct(
        private readonly ListingService $listings,
        private readonly ListingImportService $imports,
        private readonly QuoteCheckService $checks,
    ) {}

    public function store(CreateListingRequest $request): JsonResponse
    {
        $listing = $this->listings->create($request->user(), $request->validated());

        return $this->envelope(new ListingResource($listing), 201);
    }

    public function index(ExploreListingsRequest $request): JsonResponse
    {
        // Tier 2 rides along: sync the external feed before the ranked query (MG-R3.1, MG-R3.5).
        $this->listings->syncExternalFeed(app(ListingFeedInterface::class)->fetch($request->validated('city')));

        $found = $this->listings->explore($request->validated());
        app(ListingPhotos::class)->preload($found->pluck('id')->map(fn ($id): int => (int) $id)->all());

        return $this->envelope([
            'listings' => ListingResource::collection($found)->resolve(),
            'total' => $found->count(),
        ]);
    }

    /** Live rule check for a listing form: values not saved yet, nothing written (the quote audit with `persist: false`). */
    public function check(ListingCheckRequest $request): JsonResponse
    {
        return $this->envelope($this->checks->checkListing($request->user(), $request->validated()));
    }

    public function import(ImportListingRequest $request): JsonResponse
    {
        return $this->envelope($this->imports->import($request->user(), $request->validated()));
    }

    /** One Explore card by id (design §8) — external/unowned listings resolve too (MG-R3.5). */
    public function show(int $id): JsonResponse
    {
        return $this->envelope(new ListingResource($this->listings->find($id)));
    }

    private function envelope(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'data' => $data,
            'meta' => ['workspace' => app()->environment('production') ? 'live' : 'sandbox'],
        ], $status);
    }
}
