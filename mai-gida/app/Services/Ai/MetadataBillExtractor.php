<?php

declare(strict_types=1);

namespace App\Services\Ai;

use Carbon\CarbonImmutable;
use Throwable;

/**
 * The default, zero-cost bill extractor (MG-R9.3, design §9): reads the upload's own metadata rather than
 * calling any model, so sandbox and CI are deterministic and a bill never depends on an AI guess.
 */
final class MetadataBillExtractor implements BillExtractorInterface
{
    public function extract(string $mediaKey, array $meta): ExtractedBill
    {
        $date = $meta['bill_date'] ?? null;
        if (! is_string($date) || trim($date) === '') {
            throw new BillExtractionException;
        }

        try {
            $billDate = CarbonImmutable::parse($date);
        } catch (Throwable $e) {
            throw new BillExtractionException('the uploaded bill date is unreadable: '.$e->getMessage());
        }

        return new ExtractedBill(
            ownerName: (string) ($meta['owner_name'] ?? ''),
            address: (string) ($meta['address'] ?? ''),
            billDate: $billDate,
        );
    }
}
