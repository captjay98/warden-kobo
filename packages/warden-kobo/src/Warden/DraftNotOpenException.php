<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use RuntimeException;

/** The draft is approved, cancelled or expired, so it can no longer be approved or cancelled (R20.1, design 19.5). */
class DraftNotOpenException extends RuntimeException
{
}
