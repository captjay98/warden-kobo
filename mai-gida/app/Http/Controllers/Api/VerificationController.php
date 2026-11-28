<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\BankResolveRequest;
use App\Http\Requests\Api\BankVerificationRequest;
use App\Http\Requests\Api\BillVerificationRequest;
use App\Http\Requests\Api\LiveVideoVerificationRequest;
use App\Http\Requests\Api\MeterVerificationRequest;
use App\Http\Resources\VerificationResource;
use App\Services\Media\MediaStore;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyAddress;
use App\Services\Verification\PropertyVerificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use WardenKobo\Accounts\PayoutAccountStore;

/** The verification endpoints over /api/v1 (MG-R4, design §8): the 3-path property proof + KYC. */
final class VerificationController extends ApiController
{
    public function __construct(
        private readonly BankIdentityService $identity,
        private readonly PropertyVerificationService $properties,
        private readonly PayoutAccountStore $payouts,
        private readonly MediaStore $media,
    ) {}

    /** Screen 04: the name behind a NUBAN, so the app can show "Matched" before the member saves anything. */
    public function resolveBank(BankResolveRequest $request): JsonResponse
    {
        return $this->envelope($this->identity->resolve(
            (string) $request->validated('bank'),
            (string) $request->validated('account_number'),
            (string) $request->user()->name,
        ));
    }

    public function bank(BankVerificationRequest $request): JsonResponse
    {
        $check = $this->identity->verifyAndRecord(
            (int) $request->user()->workspace_id,
            (int) $request->user()->id,
            (string) $request->validated('bank'),
            (string) $request->validated('account_number'),
            (string) $request->validated('nin'),
            (string) $request->user()->name, // the profile name, never a name the client sent (N7)
            idKind: $request->idKind(),
        );

        // The matched account becomes the member's payout account, through the package (MG-R4.1, R21): without one a
        // landlord or agent cannot be a party to a letting. The app never writes the payout table itself.
        $this->payouts->save($request->user(), (string) $request->validated('bank'), (string) $request->validated('account_number'));

        return $this->envelope(new VerificationResource($check));
    }

    public function meter(MeterVerificationRequest $request): JsonResponse
    {
        $proof = $this->properties->verifyMeter(
            (int) $request->user()->workspace_id,
            (int) $request->user()->id,
            (string) $request->validated('disco'),
            (string) $request->validated('meter_number'),
            $request->validated('unit_label') === null ? null : (string) $request->validated('unit_label'),
        );

        return $this->envelope(new VerificationResource($proof));
    }

    public function meterLookup(MeterVerificationRequest $request): JsonResponse
    {
        return $this->envelope($this->properties->lookupMeter(
            (int) $request->user()->workspace_id,
            (string) $request->validated('disco'),
            (string) $request->validated('meter_number'),
            $request->validated('unit_label') === null ? null : (string) $request->validated('unit_label'),
        ));
    }

    public function bill(BillVerificationRequest $request): JsonResponse
    {
        $upload = $this->media->owned($request->user(), (string) $request->validated('media_key'), 'utility_bill');
        $proof = $this->properties->verifyUtilityBill(
            (int) $request->user()->workspace_id,
            (int) $request->user()->id,
            (string) $request->validated('media_key'),
            $this->address($request),
            is_array($request->validated('meta')) ? $request->validated('meta') : [],
        );
        $this->media->markAttached($upload, $request->user());

        return $this->envelope(new VerificationResource($proof));
    }

    public function liveVideo(LiveVideoVerificationRequest $request): JsonResponse
    {
        $upload = $this->media->owned($request->user(), (string) $request->validated('media_key'), 'live_video');
        // The upload recorded what the phone claimed; this call may not claim anything else (no silent trust of a new claim).
        if ($upload->claimed_capture_source !== (string) $request->validated('capture_source')
            || abs((float) $upload->claimed_lat - (float) $request->validated('lat')) > 0.000001
            || abs((float) $upload->claimed_lng - (float) $request->validated('lng')) > 0.000001) {
            throw ValidationException::withMessages(['media_key' => 'The capture source and GPS must be the ones sent with the video.']);
        }

        $proof = $this->properties->verifyLiveVideo(
            (int) $request->user()->workspace_id,
            (int) $request->user()->id,
            (string) $request->validated('media_key'),
            (string) $request->validated('capture_source'),
            (float) $request->validated('lat'),
            (float) $request->validated('lng'),
            $this->address($request),
        );
        $this->media->markAttached($upload, $request->user());

        return $this->envelope(new VerificationResource($proof));
    }

    /** The canonical address tuple Options B and C assert the proof against. */
    private function address(BillVerificationRequest|LiveVideoVerificationRequest $request): PropertyAddress
    {
        return new PropertyAddress(
            (string) $request->validated('state'),
            (string) $request->validated('lga'),
            (string) $request->validated('street_address'),
            $request->validated('unit_label') === null ? null : (string) $request->validated('unit_label'),
        );
    }
}
