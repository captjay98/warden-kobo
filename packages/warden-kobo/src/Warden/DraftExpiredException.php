<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

/** Approval attempted at or after the draft's expires_at (R5.7). */
class DraftExpiredException extends DraftNotOpenException
{
}
