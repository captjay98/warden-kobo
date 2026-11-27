<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\CreateLettingRequest;
use App\Http\Resources\LettingResource;
use App\Services\Lettings\LettingLookup;
use App\Services\Lettings\LettingService;
use App\Services\Payments\VirtualAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * The letting endpoints over /api/v1 (design §8): draft, list, show, the landlord's deed lock and
 * the NIP checkout account. Every resolution of a letting by ref goes through `LettingLookup`, so
 * a non-party gets "not found" and no controller holds a query of its own (MG-R10.1).
 */
final class LettingController extends ApiController
{
    public function __construct(
        private readonly LettingService $lettings,
        private readonly LettingLookup $lookup,
        private readonly VirtualAccountService $accounts,
    ) {}

    /** The member's own lettings — the Holds list (Screen 21). */
    public function index(Request $request): JsonResponse
    {
        return $this->envelope([
            'lettings' => LettingResource::collection($this->lookup->forUser($request->user()))->resolve(),
        ]);
    }

    public function store(CreateLettingRequest $request): JsonResponse
    {
        $listing = $this->lookup->ownListing($request->user(), (int) $request->validated('listing_id'));

        $input = $request->validated();
        // A landlord knows the tenant's phone, not an internal id: resolve it to a verified member of the same workspace.
        if (! isset($input['tenant_id'])) {
            $input['tenant_id'] = $this->lookup->tenantByPhone($request->user(), (string) $input['tenant_phone']);
        }

        $letting = $this->lettings->draft($request->user(), $listing, $input);

        return $this->envelope(new LettingResource($letting), 201);
    }

    public function show(Request $request, string $ref): JsonResponse
    {
        return $this->envelope(new LettingResource($this->lookup->forParty($request->user(), $ref)));
    }

    /** Flow step 2 — the landlord signs the canonical deed hash (MG-R5.1). */
    public function landlordLock(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);

        $this->lettings->approveDeed($request->user(), $letting);

        return $this->envelope(new LettingResource($letting->refresh()));
    }

    /** Flow step 3 — the letting's own dedicated NIP virtual account (MG-R6.1). */
    public function checkout(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);
        $account = $this->accounts->issueFor($letting);

        return $this->envelope([
            'bank_name' => (string) $account->bank_name,
            'account_number' => (string) $account->account_number,
            'account_name' => (string) $account->account_name,
            'expected_minor' => (int) $account->expected_minor,
            'expected_display' => NairaFormatter::format(Money::kobo((int) $account->expected_minor)),
            'status' => (string) $account->status,
        ]);
    }
}
