<?php

declare(strict_types=1);

namespace WardenKobo\Demo;

use WardenKobo\Warden\Draft;

/**
 * What Break It needs from an app (design 9): a fresh funded deal of the app's own kind, and a way to replace the payee's
 * stored payout account directly, the way a mistake or an attacker would. The package knows no app words.
 */
interface BreakItAdapter
{
    /** @return array{draft: Draft, deal: int} a new approved deal in `funded`, in the current workspace */
    public function fundedDemoDeal(): array;

    /** Replace the payee's payout account with another one by a direct database write. */
    public function swapPayeeAccount(Draft $draft): void;
}
