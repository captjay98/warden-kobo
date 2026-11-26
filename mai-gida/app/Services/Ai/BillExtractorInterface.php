<?php

declare(strict_types=1);

namespace App\Services\Ai;

/**
 * The Invisible-AI boundary for Option B bills (MG-R9.3b, design §9). Extraction only: it never dates a bill
 * into validity itself, never treats a >90-day bill as fresh, and never touches money — the deterministic
 * PropertyVerificationService owns the 90-day window.
 */
interface BillExtractorInterface
{
    /**
     * @param  array<string, mixed>  $meta  the upload's metadata (owner_name, address, bill_date)
     *
     * @throws BillExtractionException when no bill date can be established
     */
    public function extract(string $mediaKey, array $meta): ExtractedBill;
}
