<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use RuntimeException;

/** A resolver allocation is not integer kobo, or does not sum exactly to the remaining hold (R8.3). */
final class AllocationMismatchException extends RuntimeException
{
}
