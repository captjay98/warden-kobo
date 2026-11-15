<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use RuntimeException;

/** The workspace already holds the maximum number of open drafts (R20.14). */
final class DraftLimitException extends RuntimeException
{
}
