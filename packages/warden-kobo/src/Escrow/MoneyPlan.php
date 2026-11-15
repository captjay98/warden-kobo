<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/**
 * The money legs for one event (design 6.3). Built only by PayoutPlanner; executed only
 * through Warden::execute. All amounts are integer kobo.
 */
final readonly class MoneyPlan
{
    /**
     * @param  list<array{role: string, ref: string, amount_minor: int}>  $captures  payouts from the hold
     * @param  int  $refundMinor  refund to the paying party
     * @param  int  $freezeMinor  amount to freeze (a flag, no entries)
     * @param  bool  $releaseFrozen  clear the frozen flag before the legs post
     */
    public function __construct(
        public array $captures = [],
        public int $refundMinor = 0,
        public ?string $refundRef = null,
        public int $freezeMinor = 0,
        public bool $releaseFrozen = false,
    ) {}

    /** Kobo that leaves the hold: captures plus refund. */
    public function total(): int
    {
        $sum = $this->refundMinor;
        foreach ($this->captures as $leg) {
            $sum += $leg['amount_minor'];
        }

        return $sum;
    }

    public function isEmpty(): bool
    {
        return $this->captures === [] && $this->refundMinor === 0;
    }
}
