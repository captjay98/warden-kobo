<?php

declare(strict_types=1);

namespace WardenKobo\Kobo;

use RuntimeException;

/** A ledger operation was refused before any row was written. */
final class KoboException extends RuntimeException
{
}
