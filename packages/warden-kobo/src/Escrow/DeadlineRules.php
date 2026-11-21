<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Carbon\CarbonImmutable;

/** The deadline a deal gets on entering a state (design 6.1). Durations come from config so tests can shorten them. */
final class DeadlineRules
{
    private const DEFAULTS = ['dispatch' => 24, 'transit' => 72, 'pickup' => 48, 'return' => 72, 'collection' => 48];

    public static function hours(string $kind): int
    {
        return (int) config("warden-kobo.deadlines.{$kind}", self::DEFAULTS[$kind]);
    }

    /** The deadline kind for a state; null when none runs (arrived waits for the SMS, disputed and terminal states have none). */
    public static function kindFor(DealState $state): ?string
    {
        return match ($state) {
            DealState::Funded => 'dispatch',
            DealState::Dispatched => 'transit',
            DealState::RejectedInReturnTransit => 'return',
            DealState::ReturnAtOrigin => 'collection',
            default => null,
        };
    }

    /** @return array{0: ?string, 1: ?CarbonImmutable} kind and instant, both null when no deadline runs */
    public static function on(DealState $state, CarbonImmutable $now, ?DealWindows $windows = null): array
    {
        $kind = self::kindFor($state);

        return $kind === null ? [null, null] : [$kind, $now->addHours(DealWindows::hoursFor($windows, $kind))];
    }
}
