<?php

declare(strict_types=1);

namespace WardenKobo\Clock;

use Carbon\CarbonImmutable;

/**
 * The only source of time for Escrow, Warden and Kobo (design section 7).
 *
 * shortcut: now() takes no Workspace argument as design section 7 shows; the Workspace model arrives in
 * task 8.1, so a workspace's offset is bound into a WorkspaceClock instead. Revisit when 6.2/8.1 land.
 */
interface Clock
{
    public function now(): CarbonImmutable;
}
