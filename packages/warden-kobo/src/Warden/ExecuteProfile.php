<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

/** Which re-checks Warden::execute runs (design 5.3). Resolver skips the payload hash and live conditions. */
enum ExecuteProfile: string
{
    case Standard = 'standard';
    case Resolver = 'resolver';
}
