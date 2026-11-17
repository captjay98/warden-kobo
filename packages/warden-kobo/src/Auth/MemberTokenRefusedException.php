<?php

declare(strict_types=1);

namespace WardenKobo\Auth;

use RuntimeException;

/** A member may not have a connection token yet (phone not verified). The message is for the member. */
final class MemberTokenRefusedException extends RuntimeException
{
}
