<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use RuntimeException;

/**
 * The letting flow refused a step (MG-R5, design §4): a fee over the State Rule Pack cap, a landlord
 * without locked NUBAN+NIN or Property Proof, or an unsigned deed. `$reason` is a stable code and
 * `$violations` carries the exact rule breaks where the refusal is about fees.
 */
final class LettingRefusedException extends RuntimeException
{
    /** @param list<array{code: string, message: string}> $violations */
    public function __construct(
        public readonly string $reason,
        public readonly array $violations = [],
    ) {
        parent::__construct($violations[0]['message'] ?? "letting refused: {$reason}");
    }

    /** @param list<array{code: string, message: string}> $violations */
    public static function overCap(array $violations): self
    {
        return new self('fees_over_cap', $violations);
    }

    public static function landlordKycMissing(): self
    {
        return new self('landlord_kyc_missing');
    }

    public static function propertyProofMissing(): self
    {
        return new self('property_proof_missing');
    }

    public static function deedNotSigned(): self
    {
        return new self('deed_not_signed');
    }

    /** The step needs a paid letting and nobody has paid for this one yet. */
    public static function notFunded(): self
    {
        return new self('not_funded', [['code' => 'not_funded', 'message' => 'This letting has not been paid for yet, so this step is not available.']]);
    }

    /** The letting is already paid for: it cannot be locked again or take a second account. */
    public static function alreadyFunded(): self
    {
        return new self('already_funded', [['code' => 'already_funded', 'message' => 'This letting has already been paid for.']]);
    }
}
