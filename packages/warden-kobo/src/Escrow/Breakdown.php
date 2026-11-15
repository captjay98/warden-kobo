<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use WardenKobo\Money\NairaFormatter;

/** The rows of `<x-wk::breakdown>`: what the buyer pays, the platform fee, what the viewer receives (design 18.5). */
final class Breakdown
{
    /**
     * @return list<Sentence>
     */
    public static function rows(MoneyPlan $plan, string $viewer, ?string $namespace = null): array
    {
        $prefix = $namespace === null ? '' : $namespace.'::';
        $row = function (string $name, int $amount) use ($prefix): Sentence {
            $text = (string) app('translator')->get("{$prefix}outcomes.breakdown.{$name}", ['amount' => NairaFormatter::forRole($amount)], 'en');

            return new Sentence("outcomes.breakdown.{$name}", $amount, $text);
        };

        $rows = [$row('total', $plan->total() + $plan->freezeMinor)];
        $platform = array_sum(PlainWords::legsFor($plan, 'platform'));
        if ($platform > 0) {
            $rows[] = $row('platform', $platform);
        }
        $mine = array_sum(PlainWords::legsFor($plan, $viewer));
        if ($mine > 0) {
            $rows[] = $row('you_get', $mine);
        }

        return $rows;
    }
}
