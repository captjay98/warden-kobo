<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use Carbon\CarbonImmutable;
use RuntimeException;

/** A second overlapping hold on the same `property_fingerprint` was attempted (MG-R5.2, MGP3). */
final class DoubleLettingException extends RuntimeException
{
    /** The refusal names the blocking window, never the other party (N6). */
    public static function blockedBy(object $conflict): self
    {
        $day = fn (mixed $d): string => CarbonImmutable::parse((string) $d)->format('j M Y');

        return new self(sprintf('This flat already has a paid letting from %s to %s.', $day($conflict->tenancy_start_date), $day($conflict->tenancy_end_date)));
    }

    public function __construct(string $message = 'this property already holds an active letting for an overlapping tenancy.')
    {
        parent::__construct($message);
    }
}
