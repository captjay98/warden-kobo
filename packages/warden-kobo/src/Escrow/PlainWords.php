<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use RuntimeException;
use WardenKobo\Money\NairaFormatter;

/**
 * Turns a MoneyPlan into the sentences a role screen shows (design 18.5). It reads only the plan's legs, so a sentence is
 * made from the same numbers Warden::execute posts. Text comes from the app's `lang/en/outcomes.php`, keyed by
 * `outcomes.{event}.{role}` (neutral role names); `:amount` is always NairaFormatter::forRole().
 */
final class PlainWords
{
    /**
     * @return list<Sentence> one per leg that pays $viewer, in plan order
     *
     * @throws RuntimeException when a leg has no sentence in the language file
     */
    public static function for(MoneyPlan $plan, string $viewer, string $event, ?string $namespace = null): array
    {
        $out = [];
        foreach (self::legsFor($plan, $viewer) as $amount) {
            $key = ($namespace === null ? '' : $namespace.'::')."outcomes.{$event}.{$viewer}";
            $translator = app('translator');
            if (! $translator->has($key, 'en')) {
                throw new RuntimeException("No plain-words sentence '{$key}' for a leg of {$amount} kobo.");
            }
            $out[] = new Sentence("outcomes.{$event}.{$viewer}", $amount, (string) $translator->get($key, ['amount' => NairaFormatter::forRole($amount)], 'en'));
        }

        return $out;
    }

    /**
     * Like for(), but a viewer with no leg gets an explicit "nothing" sentence (design 19.7), so an explanation is never
     * empty: `outcomes.{event}.{viewer}_none`, else the generic `outcomes.nothing`.
     *
     * @return list<Sentence>
     */
    public static function forOrNothing(MoneyPlan $plan, string $viewer, string $event, ?string $namespace = null): array
    {
        $sentences = self::for($plan, $viewer, $event, $namespace);
        if ($sentences !== []) {
            return $sentences;
        }
        $prefix = $namespace === null ? '' : $namespace.'::';
        $translator = app('translator');
        $key = $translator->has("{$prefix}outcomes.{$event}.{$viewer}_none", 'en') ? "outcomes.{$event}.{$viewer}_none" : 'outcomes.nothing';

        return [new Sentence($key, 0, (string) $translator->get($prefix.$key, [], 'en'))];
    }

    /**
     * The legs of a plan that pay one viewer. The buyer is paid by the refund; seller, carrier and platform by captures.
     *
     * @return list<int>
     */
    public static function legsFor(MoneyPlan $plan, string $viewer): array
    {
        if ($viewer === 'buyer') {
            return $plan->refundMinor > 0 ? [$plan->refundMinor] : [];
        }
        $legs = [];
        foreach ($plan->captures as $leg) {
            if ($leg['role'] === $viewer) {
                $legs[] = $leg['amount_minor'];
            }
        }

        return $legs;
    }
}
