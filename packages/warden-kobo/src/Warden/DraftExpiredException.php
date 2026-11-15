<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use RuntimeException;

/** Approval attempted at or after the draft's expires_at (R5.7). */
final class DraftExpiredException extends RuntimeException
{
}
