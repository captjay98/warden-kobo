<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\CreateLettingRequest;
use App\Http\Requests\Api\LettingsIndexRequest;
use App\Services\Handover\TenantPresence;
use App\Services\Lettings\LettingBoard;
use App\Http\Resources\LettingResource;
use App\Services\Lettings\DoubleLettingException;
use App\Services\Lettings\LettingLookup;
use App\Services\Lettings\LettingService;
use App\Services\Payments\VirtualAccountService;
use Carbon\CarbonImmutable;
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
        private readonly LettingBoard $board,
    ) {}

    /** The member's own lettings — the Holds list (Screen 21). */
    public function index(LettingsIndexRequest $request): JsonResponse
    {
        $result = $this->board->index($request->user(), $request->validated());

        return $this->envelope([
            'lettings' => LettingResource::collection($result['lettings'])->resolve(),
            'counts' => $result['counts'],
            'estates' => $result['estates'],
            'page' => $result['page'],
        ]);
    }

    public function store(CreateLettingRequest $request): JsonResponse
    {
        $letting = $this->lettings->draftFor($request->user(), $request->validated());

        return $this->envelope(new LettingResource($letting), 201);
    }

    public function show(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forPartyOrResolver($request->user(), $ref);
        app(TenantPresence::class)->seen($request->user(), $letting); // Fix 10: the tenant's own read after arrival

        return $this->envelope(new LettingResource($letting));
    }

    /** Flow step 2 — the landlord signs the canonical deed hash (MG-R5.1). */
    public function landlordLock(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);

        $this->lettings->approveDeed($request->user(), $letting);

        return $this->envelope(new LettingResource($letting->refresh()));
    }

    /**
     * Flow step 3 — the letting's own dedicated NIP virtual account (MG-R6.1). Once money is in and the flat can no longer be
     * held, the answer is 200 with the same `transfer` view as GET /lettings/{ref} (state partial or refund_due, refunds[]).
     */
    public function checkout(Request $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);
        try {
            $account = $this->accounts->issueFor($letting);
        } catch (DoubleLettingException $e) {
            // The flat is taken. A tenant whose money is already in sees where it is (part payment or refund due), never a wall.
            $account = $this->accounts->hasMoneyIn($letting) ? $this->accounts->latestAccount($letting) : null;
            if ($account === null) {
                throw $e;
            }
        }

        return $this->envelope([
            'bank_name' => (string) $account->bank_name,
            'account_number' => (string) $account->account_number,
            'account_name' => (string) $account->account_name,
            'expected_minor' => (int) $account->expected_minor,
            'expected_display' => NairaFormatter::format(Money::kobo((int) $account->expected_minor)),
            'status' => (string) $account->status,
            'expires_at' => $account->expires_at === null ? null : CarbonImmutable::parse((string) $account->expires_at)->toIso8601String(),
            'transfer' => $this->accounts->transferStatus($letting),
        ]);
    }
}
