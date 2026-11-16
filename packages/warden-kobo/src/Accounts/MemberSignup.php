<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Workspace\AccountCapReachedException;
use WardenKobo\Workspace\TooManyAttemptsException;
use WardenKobo\Workspace\Workspace;

/**
 * Member sign-up (R21.1, R21.4, R21.5): a name, a phone number and a password, no email. The account lives in the live
 * workspace and gets a 6-digit code in its own simulated inbox.
 */
final class MemberSignup
{
    public function __construct(private readonly PhoneVerification $verification)
    {
    }

    /**
     * @throws InvalidArgumentException a missing name or a password under 8 characters
     * @throws InvalidPhoneException
     * @throws DuplicatePhoneException
     */
    public function register(string $name, string $phone, string $password, ?string $ip = null): WkUser
    {
        $name = trim($name);
        if ($name === '' || mb_strlen($name) > 60) {
            throw new InvalidArgumentException('Enter a name of 1 to 60 characters.');
        }
        if (mb_strlen($password) < 8) {
            throw new InvalidArgumentException('Choose a password of at least 8 characters.');
        }
        $e164 = PhoneNumber::parse($phone)->format();
        if ($ip !== null) {
            $key = 'member:signup:'.$ip;
            if (RateLimiter::tooManyAttempts($key, (int) config('warden-kobo.members.signups_per_hour_per_ip', 10))) {
                throw new TooManyAttemptsException('Too many sign-ups from this address. Try again later.');
            }
            RateLimiter::hit($key, 3600);
        }

        try {
            $registered = DB::transaction(function () use ($name, $e164, $password): WkUser {
                if (DB::table('users')->where('kind', 'member')->count() >= (int) config('warden-kobo.members.max_accounts', 200)) {
                    throw new AccountCapReachedException();
                }
                if (DB::table('users')->where('kind', 'member')->where('phone', $e164)->exists()) {
                    throw new DuplicatePhoneException();
                }
                $now = Clocks::base()->now()->toIso8601String();
                $id = (int) DB::table('users')->insertGetId([
                    'name' => $name, 'email' => null, 'password' => Hash::make($password), 'kind' => 'member', 'phone' => $e164,
                    'workspace_id' => Workspace::live()->id, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $user = WkUser::query()->findOrFail($id);
                $this->verification->issue($user);

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw new DuplicatePhoneException();
        }
        event(new MemberRegistered($registered));

        return $registered;
    }
}
