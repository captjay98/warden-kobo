<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\SubmitCodeRequest;
use App\Services\Handover\HandoverService;
use App\Services\Handover\RentWindowService;
use App\Services\Lettings\LettingLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The handover endpoints over /api/v1 (MG-R7, design §8): flat ready, keys ready, the single-use
 * codes revealed to the tenant only, and the code submit that splits or refunds the hold. The
 * plaintext codes exist only inside the response that issues them — never stored, logged or
 * re-sent (R7.4).
 */
final class HandoverController extends ApiController
{
    public function __construct(
        private readonly HandoverService $handover,
        private readonly LettingLookup $lookup,
    ) {}

    /** `funded` -> `dispatched`: the landlord confirms the flat is ready (MG-R7.1). */
    public function flatReady(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);

        return $this->envelope($this->handover->flatReady($request->user(), $letting));
    }

    /** `dispatched` -> `arrived`: the keys are confirmed on site, the 48h window opens (MG-R7.1). */
    public function keysReady(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);

        return $this->envelope($this->handover->keysReady($request->user(), $letting));
    }

    /** R-07: the tenant's one extra 48 hours to test the keys before the rent is paid out on silence. */
    public function extend(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);
        $windows = app(RentWindowService::class);
        $windows->extendPickup($request->user(), $letting);

        return $this->envelope(['window' => $windows->status($letting)]);
    }

    /** The tenant alone receives the Release and Reject Codes, once (MG-R7.1, R22.11). */
    public function revealCodes(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);

        return $this->envelope($this->handover->revealCodes($request->user(), $letting, $request->boolean('confirm_replace')));
    }

    /** Row 8 (`release`) or Row 18 (`reject`), by the code kind the client enters (MG-R7.2/7.3). */
    public function submitCodes(SubmitCodeRequest $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);
        $code = (string) $request->validated('code');
        $key = (string) $request->validated('key');

        $result = $request->validated('kind') === 'release'
            ? $this->handover->submitRelease($request->user(), $letting, $code, $key)
            : $this->handover->submitReject($request->user(), $letting, $code, $key);

        return $this->envelope($result);
    }
}
