<?php

declare(strict_types=1);

namespace App\Services\Verification;

use App\Contracts\MeterVerifierInterface;
use App\Enums\PropertyProofType;
use App\Models\PropertyVerification;
use App\Services\Ai\BillExtractorInterface;
use App\Services\Lettings\PropertyDoubleLettingGuard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clocks;

/**
 * The one place a property proof is verified and landed (MG-R4, R4.2). It accepts any ONE of the three
 * interchangeable paths and always emits a canonical `property_fingerprint`:
 *   Option A — normalized meter number (via MeterVerifierInterface / VtpassMeterVerifier).
 *   Option B — SHA-256 of the normalized address, refusing any bill older than 90 days on the workspace clock.
 *   Option C — SHA-256 of the normalized address, refusing a gallery upload and any GPS outside the stated
 *              city/LGA bounding box.
 *
 * Time is the workspace clock (Time Machine), and the 90-day window is a date comparison so a bill dated
 * exactly 90 days ago still passes.
 */
final class PropertyVerificationService
{
    public const BILL_MAX_AGE_DAYS = 90;

    public const LIVE_CAPTURE_SOURCE = 'live_camera';

    public function __construct(
        private readonly MeterVerifierInterface $meters,
        private readonly BillExtractorInterface $bills,
    ) {}

    /** Option A — a verified prepaid electricity meter (MG-R4.2a). */
    public function verifyMeter(int $workspaceId, int $userId, string $disco, string $meterNumber, ?string $unitLabel = null): PropertyVerification
    {
        $reading = $this->meters->verify($disco, $meterNumber);

        return PropertyVerification::query()->create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'proof_type' => PropertyProofType::PrepaidMeter->value,
            'disco' => $reading->disco,
            'meter_number' => $reading->meterNumber,
            'property_fingerprint' => self::meterFingerprint($reading->meterNumber, $unitLabel),
            'verified_owner_name' => $reading->customerName,
            'verified_address' => $reading->address,
            'status' => 'verified',
            'verified_at' => $this->now($workspaceId),
        ]);
    }

    /**
     * The meter as the DisCo reports it, before anything is bound (screen 05): holder, address, the meter masked to its last four
     * and how many active lettings already sit on it. Writes nothing.
     *
     * @return array{disco: string, meter_masked: string, holder_name: string, address: string, active_lettings: int}
     */
    public function lookupMeter(int $workspaceId, string $disco, string $meterNumber, ?string $unitLabel = null): array
    {
        $reading = $this->meters->verify($disco, $meterNumber);
        $fingerprint = self::meterFingerprint($reading->meterNumber, $unitLabel);
        $meter = SandboxMeterVerifier::normalizeMeter($reading->meterNumber);

        return [
            'disco' => $reading->disco,
            // shortcut: the meter is always masked to its last four digits (as VerifiedLandlordSummary does); unmask only if policy allows.
            'meter_masked' => str_repeat('•', max(0, strlen($meter) - 4)).substr($meter, -4),
            'holder_name' => $reading->customerName,
            'address' => $reading->address,
            'active_lettings' => DB::table('lettings')
                ->join('escrow_deals', 'escrow_deals.id', '=', 'lettings.deal_id')
                ->where('lettings.workspace_id', $workspaceId)
                ->where('lettings.property_fingerprint', $fingerprint)
                ->whereIn('escrow_deals.state', PropertyDoubleLettingGuard::ACTIVE_STATES)
                ->count(),
        ];
    }

    /**
     * One meter often feeds several flats (R-08), so the flat is the meter plus its unit label. No unit label keeps the
     * plain meter number, which is the whole-meter claim.
     */
    public static function meterFingerprint(string $meterNumber, ?string $unitLabel): string
    {
        $meter = SandboxMeterVerifier::normalizeMeter($meterNumber);
        $unit = PropertyAddress::normalizeUnit($unitLabel);

        return $unit === '' ? $meter : "{$meter}#{$unit}";
    }

    /** Option B — an estate service-charge / postpaid utility bill dated within 90 days (MG-R4.2b). */
    public function verifyUtilityBill(int $workspaceId, int $userId, string $mediaKey, PropertyAddress $address, array $meta = []): PropertyVerification
    {
        $meta += ['address' => (string) $address];
        $extracted = $this->bills->extract($mediaKey, $meta);
        $now = $this->now($workspaceId);

        if ($extracted->billDate->toDateString() < $now->subDays(self::BILL_MAX_AGE_DAYS)->toDateString()) {
            throw new VerificationRefusedException('bill_stale', 'the bill is older than 90 days on the workspace clock.');
        }

        return PropertyVerification::query()->create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'proof_type' => PropertyProofType::UtilityBill->value,
            'bill_date' => $extracted->billDate->toDateString(),
            'bill_media_key' => $mediaKey,
            'property_fingerprint' => $address->fingerprint(),
            'verified_owner_name' => $extracted->ownerName,
            'verified_address' => $extracted->address,
            'status' => 'verified',
            'verified_at' => $now,
        ]);
    }

    /** Option C — a 10-second live camera walkthrough with in-bounds GPS (MG-R4.2c). */
    public function verifyLiveVideo(int $workspaceId, int $userId, string $mediaKey, string $captureSource, float $lat, float $lng, PropertyAddress $address): PropertyVerification
    {
        if ($captureSource !== self::LIVE_CAPTURE_SOURCE) {
            throw new VerificationRefusedException('capture_not_live', 'Option C accepts only an in-app live camera capture; a gallery upload is refused.');
        }

        if (! CityBounds::contains($address->state, $address->locality(), $lat, $lng)) {
            throw new VerificationRefusedException('gps_out_of_bounds', "the capture was not taken inside {$address->locality()}, {$address->state}.");
        }

        return PropertyVerification::query()->create([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'proof_type' => PropertyProofType::LiveVideo->value,
            'video_media_key' => $mediaKey,
            'gps_lat' => $lat,
            'gps_lng' => $lng,
            'capture_source' => self::LIVE_CAPTURE_SOURCE,
            'property_fingerprint' => $address->fingerprint(),
            'verified_address' => (string) $address,
            'status' => 'verified',
            'verified_at' => $this->now($workspaceId),
        ]);
    }

    private function now(int $workspaceId): CarbonImmutable
    {
        return Clocks::forWorkspace($workspaceId)->now();
    }
}
