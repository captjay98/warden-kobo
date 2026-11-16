<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\InvalidCredentialsException;
use WardenKobo\Workspace\TooManyAttemptsException;

/**
 * Member sign-in by phone and password (R21.8). One message for an unknown phone and a wrong password. Five failures in 15
 * minutes lock the IP address, and five lock the phone number, for 15 minutes.
 */
final class MemberSignIn
{
    private const MAX_FAILURES = 5;

    private const DECAY_SECONDS = 900;

    private const MESSAGE = 'The phone number or password is not right.';

    /**
     * @throws TooManyAttemptsException
     * @throws InvalidCredentialsException
     */
    public function attempt(string $phone, string $password, string $ip): WkUser
    {
        try {
            $e164 = PhoneNumber::parse($phone)->format();
        } catch (InvalidPhoneException) {
            $e164 = 'invalid:'.mb_strtolower(trim($phone));
        }
        $ipKey = 'member:ip:'.$ip;
        $phoneKey = 'member:phone:'.$e164;
        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_FAILURES) || RateLimiter::tooManyAttempts($phoneKey, self::MAX_FAILURES)) {
            throw new TooManyAttemptsException('Too many failed attempts. Try again in 15 minutes.');
        }

        $user = str_starts_with($e164, '+') ? WkUser::query()->where('kind', 'member')->where('phone', $e164)->first() : null;
        // Always spend one hash check, so an unknown phone takes as long as a wrong password.
        $hash = $user !== null ? (string) $user->password : Hash::make('not-a-real-password');
        if (! Hash::check($password, $hash) || $user === null) {
            RateLimiter::hit($ipKey, self::DECAY_SECONDS);
            RateLimiter::hit($phoneKey, self::DECAY_SECONDS);

            throw new InvalidCredentialsException(self::MESSAGE);
        }
        RateLimiter::clear($phoneKey);

        return $user;
    }
}
