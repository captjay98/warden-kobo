<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\DisputeRequest;
use App\Http\Requests\Api\ResolveRequest;
use App\Services\Disputes\DisputeService;
use App\Services\Lettings\LettingLookup;
use App\Services\Media\MediaStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * The dispute endpoints over /api/v1 (MG-R7.4, design §8): the tenant opens a dispute with
 * photo/video evidence keys, and the human resolver allocates the exact-sum integer-kobo split.
 * Both moves go through `PartyGate`; the resolver's summary is computed for the resolver screen.
 */
final class DisputeController extends ApiController
{
    public function __construct(
        private readonly DisputeService $disputes,
        private readonly LettingLookup $lookup,
        private readonly MediaStore $media,
    ) {}

    /** `arrived` -> `disputed_pending_resolution`: clocks stopped, hold frozen (MG-R7.4). */
    public function store(DisputeRequest $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forParty($request->user(), $ref);
        $evidence = is_array($request->validated('evidence')) ? $request->validated('evidence') : [];

        $reasons = is_array($request->validated('reasons')) ? array_values($request->validated('reasons')) : [];

        // Every evidence key must be this member's own, unused dispute upload of the same type (photo or video).
        $uploads = [];
        foreach ($evidence as $i => $item) {
            $upload = $this->media->owned($request->user(), (string) $item['key'], 'dispute_evidence', "evidence.{$i}.key");
            if ($upload->kind !== $item['type']) {
                throw ValidationException::withMessages(["evidence.{$i}.type" => 'The type does not match the uploaded file.']);
            }
            $uploads[] = $upload;
        }

        $result = $this->disputes->open($request->user(), $letting, $evidence, $reasons);
        foreach ($uploads as $upload) {
            $this->media->markAttached($upload, $request->user());
        }

        return $this->envelope($result);
    }

    /**
     * The resolver's exact-sum split — a total off by one kobo is refused with zero ledger rows. A party who
     * reaches this is refused by `PartyGate`; a member with no resolver grant gets "not found".
     */
    public function resolve(ResolveRequest $request, string $ref): JsonResponse
    {
        $letting = $this->lookup->forPartyOrResolver($request->user(), $ref);

        $result = $this->disputes->resolve($request->user(), $letting, $request->allocation());

        return $this->envelope($result);
    }
}
