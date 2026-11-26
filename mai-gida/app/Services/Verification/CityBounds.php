<?php

declare(strict_types=1);

namespace App\Services\Verification;

/**
 * Deterministic bounding boxes for the localities MaiGida serves, used by Option C to refuse a "live"
 * walkthrough filmed outside the flat's stated city/LGA (MG-R4.2c). Fails closed: an unknown locality
 * is refused rather than allowed.
 */
final class CityBounds
{
    /** Locality keyed by lowercased LGA/city name, then a lowercased state fallback. */
    public static function contains(string $state, string $locality, float $lat, float $lng): bool
    {
        /** @var array<string, array{0: float, 1: float, 2: float, 3: float}> $bounds */
        $bounds = (array) config('mai-gida.geo.bounds', []);
        $box = $bounds[strtolower(trim($locality))] ?? $bounds[strtolower(trim($state))] ?? null;

        if ($box === null) {
            return false;
        }

        [$latMin, $latMax, $lngMin, $lngMax] = $box;

        return $lat >= $latMin && $lat <= $latMax && $lng >= $lngMin && $lng <= $lngMax;
    }
}
