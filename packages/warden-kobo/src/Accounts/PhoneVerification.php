<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Inbox\Notifier;

/**
 * The phone check (R21.6, design 20.3). The code goes to the member's own simulated inbox; it is stored as an HMAC, expires
 * after 10 minutes, works once, five wrong entries lock checking for 15 minutes and at most 3 codes are sent an hour. In the
 * sandbox this proves nothing about who owns the number (R21.12).
 */
final class PhoneVerification
{
    public const TTL_MINUTES = 10;

    public const LOCK_MINUTES = 15;

    public const MAX_FAILURES = 5;

    public const MAX_SENDS_PER_HOUR = 3;

    public const SPENT_MASK = '••••••';

    public function __construct(private readonly Notifier $notifier)
    {
    }

    public static function hash(string $salt, string $code): string
    {
        return hash_hmac('sha256', $salt.$code, (string) config('app.key'));
    }

    /** @throws VerificationFailedException too_many_sends */
    public function issue(WkUser $user): void
    {
        $now = Clocks::forWorkspace((int) $user->workspace_id)->now();
        DB::transaction(function () use ($user, $now): void {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            $recent = DB::table('wk_phone_codes')->where('user_id', $user->id)->where('created_at', '>', $now->subHour()->toIso8601String())->count();
            if ($recent >= self::MAX_SENDS_PER_HOUR) {
                throw new VerificationFailedException('too_many_sends');
            }
            $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);
            $salt = bin2hex(random_bytes(16));
            $messageId = $this->notifier->to($user, 'otp', 'otp', ['code' => $code]);
            DB::table('wk_phone_codes')->insert([
                'workspace_id' => $user->workspace_id, 'user_id' => $user->id, 'code_hash' => self::hash($salt, $code), 'salt' => $salt,
                'message_id' => $messageId, 'expires_at' => $now->addMinutes(self::TTL_MINUTES)->toIso8601String(), 'attempts' => 0,
                'created_at' => $now->toIso8601String(),
            ]);
        });
        $this->scrubSpent($user);
    }

    /** @throws VerificationFailedException */
    public function check(WkUser $user, string $code): void
    {
        $now = Clocks::forWorkspace((int) $user->workspace_id)->now();
        $failure = DB::transaction(function () use ($user, $code, $now): ?string {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->first();
            $latest = DB::table('wk_phone_codes')->where('user_id', $user->id)->orderByDesc('id')->first();
            if ($latest === null) {
                return 'none';
            }
            $locked = DB::table('wk_phone_codes')->where('user_id', $user->id)->where('locked_until', '>', $now->toIso8601String())->exists();
            if ($locked) {
                return 'locked';
            }
            if ($latest->consumed_at !== null) {
                return 'used';
            }
            if (! $now->lessThan(\Carbon\CarbonImmutable::parse($latest->expires_at))) {
                return 'expired';
            }
            if (! hash_equals((string) $latest->code_hash, self::hash((string) $latest->salt, trim($code)))) {
                $attempts = (int) $latest->attempts + 1;
                $lock = $attempts >= self::MAX_FAILURES ? $now->addMinutes(self::LOCK_MINUTES)->toIso8601String() : null;
                DB::table('wk_phone_codes')->where('id', $latest->id)->update(['attempts' => $attempts, 'locked_until' => $lock]);

                return $lock === null ? 'wrong' : 'locked';
            }
            DB::table('wk_phone_codes')->where('id', $latest->id)->update(['consumed_at' => $now->toIso8601String(), 'attempts' => 0, 'locked_until' => null]);
            DB::table('users')->where('id', $user->id)->update(['phone_verified_at' => $now->toIso8601String()]);

            return null;
        });
        $this->scrubSpent($user);
        if ($failure !== null) {
            throw new VerificationFailedException($failure);
        }
    }

    /** R24.6: a code stays readable only until it is used or has expired (or a newer one replaced it). */
    public function scrubSpent(WkUser $user): void
    {
        $now = Clocks::forWorkspace((int) $user->workspace_id)->now();
        $rows = DB::table('wk_phone_codes')->where('user_id', $user->id)->whereNotNull('message_id')->orderByDesc('id')->get();
        foreach ($rows as $i => $row) {
            $spent = $i > 0 || $row->consumed_at !== null || ! $now->lessThan(\Carbon\CarbonImmutable::parse($row->expires_at));
            if (! $spent) {
                continue;
            }
            $body = (string) DB::table('sms_messages')->where('id', $row->message_id)->value('body');
            $clean = (string) preg_replace('/\b\d{6}\b/', self::SPENT_MASK, $body);
            if ($clean !== $body) {
                DB::table('sms_messages')->where('id', $row->message_id)->update(['body' => $clean]);
            }
        }
    }
}
