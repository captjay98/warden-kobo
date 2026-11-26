<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use WardenKobo\Clock\Clock;

/**
 * Judge sign-up and sign-in (design 12, R16.9-R16.11): the shared access code, a judge name and a password; no email, no
 * third-party sign-in. The code is compared with hash_equals, access closes on the real clock, accounts are capped, attempts
 * are throttled by IP and by name, and each account gets its own workspace and a seeded sample deal.
 */
final class JudgeSignup
{
    /** Container key for the real (never Time Machine) clock that decides when access closes. */
    public const REAL_CLOCK = 'wk.real_clock';

    private const PER_IP = 10;

    private const PER_NAME = 5;

    public function __construct(private readonly Clock $realClock)
    {
    }

    /**
     * @throws TooManyAttemptsException
     * @throws AccessClosedException
     * @throws InvalidAccessCodeException
     * @throws AccountCapReachedException
     * @throws JudgeNameTakenException
     */
    public function signUp(string $code, string $name, string $password, string $ip): JudgeAccount
    {
        $name = trim($name);
        $this->throttle($ip, $name);

        if (! $this->realClock->now()->lessThan(\Carbon\CarbonImmutable::parse((string) config('warden-kobo.judge.access_until')))) {
            throw new AccessClosedException();
        }
        $expected = (string) config('warden-kobo.judge.access_code');
        if ($expected === '' || ! hash_equals($expected, $code)) {
            throw new InvalidAccessCodeException();
        }
        if (mb_strlen($name) < 2 || mb_strlen($name) > 40 || mb_strlen($password) < 8) {
            throw new InvalidArgumentException('Choose a judge name of 2 to 40 characters and a password of at least 8.');
        }

        try {
            return DB::transaction(function () use ($name, $password): JudgeAccount {
                if (DB::table('users')->where('kind', 'judge')->count() >= (int) config('warden-kobo.judge.max_accounts', 200)) {
                    throw new AccountCapReachedException();
                }
                if (DB::table('users')->where('kind', 'judge')->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
                    throw new JudgeNameTakenException();
                }
                $now = now();
                $workspace = Workspace::create(['name' => $name]);
                $userId = (int) DB::table('users')->insertGetId([
                    'name' => $name, 'email' => null, 'password' => Hash::make($password), 'kind' => 'judge',
                    'workspace_id' => $workspace->id, 'created_at' => $now, 'updated_at' => $now,
                ]);
                if (app()->bound(SampleDealSeeder::class)) {
                    app(SampleDealSeeder::class)->seed($workspace->id);
                }

                return new JudgeAccount($userId, $workspace->id, $name);
            });
        } catch (UniqueConstraintViolationException) {
            throw new JudgeNameTakenException();
        }
    }

    /** @throws TooManyAttemptsException @throws InvalidCredentialsException */
    public function authenticate(string $name, string $password, string $ip): JudgeAccount
    {
        $name = trim($name);
        $this->throttle($ip, $name);

        $user = DB::table('users')->where('kind', 'judge')->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first();
        if ($user === null || ! Hash::check($password, (string) $user->password)) {
            throw new InvalidCredentialsException();
        }

        return new JudgeAccount((int) $user->id, (int) $user->workspace_id, (string) $user->name);
    }

    private function throttle(string $ip, string $name): void
    {
        $ipKey = 'wk-judge:ip:'.$ip;
        $nameKey = 'wk-judge:name:'.mb_strtolower($name);
        if (RateLimiter::tooManyAttempts($ipKey, self::PER_IP) || RateLimiter::tooManyAttempts($nameKey, self::PER_NAME)) {
            throw new TooManyAttemptsException();
        }
        RateLimiter::hit($ipKey, 60);
        RateLimiter::hit($nameKey, 60);
    }
}
