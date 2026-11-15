<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use RuntimeException;

/** The deal is not `arrived`, so codes cannot be issued and none is valid (R7.3). */
final class CodesNotOpenException extends RuntimeException
{
}
