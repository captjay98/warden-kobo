<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use WardenKobo\Auth\WkUser;

/** Dispatched once, after a member's account is committed. An app listens to add its own first records (a profile, a scoped grant). */
final class MemberRegistered
{
    public function __construct(public readonly WkUser $user)
    {
    }
}
