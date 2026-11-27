<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\PropertyProofType;
use App\Models\LandlordKycCheck;
use App\Models\PropertyVerification;
use App\Services\Banks\BankDirectory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One verification outcome over /api/v1 (MG-R4, design §8): the honest status word and the masked
 * evidence only — never a full NUBAN, NIN or hash (R7.4). Serves both the bank identity check
 * (`LandlordKycCheck`) and a property proof (`PropertyVerification`).
 *
 * @mixin LandlordKycCheck|PropertyVerification
 */
final class VerificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        if ($this->resource instanceof LandlordKycCheck) {
            return [
                'kind' => 'bank_identity',
                'id' => (int) $this->id,
                'status' => (string) $this->status,
                'bank' => (string) $this->bank,
                'bank_name' => app(BankDirectory::class)->name((string) $this->bank),
                'account_number_masked' => (string) $this->account_number_masked,
                'account_name' => (string) $this->account_name,
                'provider' => (string) $this->provider,
                'id_kind' => (string) ($this->id_kind ?? 'nin'),
                // The sandbox says it is a fixture; the live driver only matched the bank's name, never a NIN or BVN.
                'label' => (string) $this->provider === 'sandbox' ? 'Sandbox check: no real NIN or BVN lookup' : 'Bank name matched',
                'verified_at' => $this->nin_verified_at?->toISOString(),
            ];
        }

        /** @var PropertyVerification $this */
        return [
            'kind' => 'property_proof',
            'id' => (int) $this->id,
            'status' => (string) $this->status,
            'proof_type' => $this->proof_type instanceof PropertyProofType ? $this->proof_type->value : (string) $this->proof_type,
            'property_fingerprint' => (string) $this->property_fingerprint,
            'verified_owner_name' => (string) $this->verified_owner_name,
            'verified_address' => (string) $this->verified_address,
            'verified_at' => $this->verified_at?->toISOString(),
        ] + ($this->proof_type === PropertyProofType::LiveVideo || $this->proof_type === 'live_video'
            // The capture source and GPS are the phone's own claim; the server cannot see the camera.
            ? ['capture_basis' => 'client_claim'] : []);
    }
}
