<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use RuntimeException;

/** The hash the approver saw is not the stored payload hash (R5.2). */
final class PayloadHashMismatchException extends RuntimeException
{
}
