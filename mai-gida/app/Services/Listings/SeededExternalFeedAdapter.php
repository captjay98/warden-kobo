<?php

declare(strict_types=1);

namespace App\Services\Listings;

use App\Contracts\ListingFeedInterface;

/**
 * Design §5 sandbox driver: realistic Kaduna, Abuja and Lagos sample listings, each clearly
 * tagged with its source. The live HTTP RSS/JSON partner-feed adapter lands with M2.3/M4.
 */
final class SeededExternalFeedAdapter implements ListingFeedInterface
{
    public function fetch(?string $city = null): array
    {
        $seeded = [
            new ExternalListingDto(
                title: '3-bedroom flat, Barnawa GRA',
                sourceName: 'Jiji partner feed',
                sourceUrl: 'https://example-partner.jiji.ng/seeded/barnawa-3bed',
                state: 'KD',
                city: 'Kaduna',
                neighborhood: 'Barnawa GRA',
                streetAddress: '5 Dandi Street',
                bedrooms: 3,
                rentMinor: 150_000_000,
                agencyFeeMinor: 15_000_000,
                legalFeeMinor: 15_000_000,
                cautionMinor: 10_000_000,
            ),
            new ExternalListingDto(
                title: '2-bedroom flat, Gwarinpa',
                sourceName: 'PropertyPro partner feed',
                sourceUrl: 'https://example-partner.propertypro.ng/seeded/gwarinpa-2bed',
                state: 'FC',
                city: 'Abuja',
                neighborhood: 'Gwarinpa',
                streetAddress: '18 3rd Avenue',
                bedrooms: 2,
                rentMinor: 180_000_000,
                agencyFeeMinor: 18_000_000,
                legalFeeMinor: 18_000_000,
                cautionMinor: 0,
            ),
            new ExternalListingDto(
                title: 'Mini flat, Yaba',
                sourceName: 'WhatsApp agent group',
                sourceUrl: 'https://wa.maigida.test/seeded/yaba-mini-flat',
                state: 'LA',
                city: 'Lagos',
                neighborhood: 'Yaba',
                streetAddress: '7 Herbert Macaulay Way',
                bedrooms: 1,
                rentMinor: 120_000_000,
                agencyFeeMinor: 12_000_000,
                legalFeeMinor: 12_000_000,
                cautionMinor: 5_000_000,
            ),
        ];

        if ($city === null) {
            return $seeded;
        }

        return array_values(array_filter(
            $seeded,
            fn (ExternalListingDto $dto): bool => strcasecmp($dto->city, $city) === 0,
        ));
    }
}
