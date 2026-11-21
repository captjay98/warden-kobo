<?php

declare(strict_types=1);

namespace App\Deals;

use WardenKobo\Escrow\DealWindows;

/** The default windows of a route (deal-deadlines DL-R2): a tier from the two parks, then the tier's transit hours. */
final class Routes
{
    /** @return 'same_city'|'same_region'|'cross_country' */
    public static function tier(string $origin, string $destination): string
    {
        $a = config("parks.list.{$origin}");
        $b = config("parks.list.{$destination}");
        if (! is_array($a) || ! is_array($b)) {
            throw new \InvalidArgumentException('Choose both motor parks from the list.');
        }
        if ($a['city'] === $b['city']) {
            return 'same_city';
        }

        return $a['region'] === $b['region'] ? 'same_region' : 'cross_country';
    }

    /** @return array{dispatch: int, transit: int} */
    public static function defaultWindows(string $origin, string $destination): array
    {
        return [
            'dispatch' => DealWindows::defaults()->hours('dispatch'),
            'transit' => (int) config('parks.transit_hours.'.self::tier($origin, $destination)),
        ];
    }
}
