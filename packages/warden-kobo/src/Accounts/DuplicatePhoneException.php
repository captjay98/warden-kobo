<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use RuntimeException;

final class DuplicatePhoneException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('That phone number already has an account. Sign in instead.');
    }
}
