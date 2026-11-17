<?php

declare(strict_types=1);

namespace WardenKobo\Auth;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Connection tokens for "Connect your own AI" (design 19.6). One live token per user: regenerate deletes the old one in
 * the same transaction. Sanctum stores only a SHA-256 hash; the plaintext is returned once, to the caller.
 * Judge tokens expire when judge access closes (R16.10); owner tokens after `mcp.owner_token_days`.
 *
 * Lives in Auth, not Mcp: issuing a token is a person's console action and must never be reachable from a tool, so it
 * sits outside the draft-only scope (the `mcp-draft-only` hook and the AST scan forbid any call named `issue` there).
 */
final class ConnectionTokens
{
    /** @return array{plain: string, id: int, expires_at: CarbonImmutable} */
    public static function issue(WkUser $user, string $name, string $ability): array
    {
        if ($user->kind === 'member' && $user->phone_verified_at === null) {
            throw new MemberTokenRefusedException('Verify your phone number before you connect your own AI.');
        }

        return DB::transaction(function () use ($user, $name, $ability): array {
            $label = mb_substr((string) preg_replace('/[\x00-\x1F\x7F]/u', '', trim($name)), 0, 80);
            $expires = self::expiryFor($user);
            $token = $user->createToken($label === '' ? 'My AI' : $label, [$ability], $expires);

            return ['plain' => $token->plainTextToken, 'id' => (int) $token->accessToken->getKey(), 'expires_at' => $expires];
        });
    }

    /**
     * Revoke every token of the user, then issue a new one, atomically: the old token stops working at once.
     *
     * @return array{plain: string, id: int, expires_at: CarbonImmutable}
     */
    public static function regenerate(WkUser $user, string $name, string $ability): array
    {
        return DB::transaction(function () use ($user, $name, $ability): array {
            self::revoke($user);

            return self::issue($user, $name, $ability);
        });
    }

    public static function revoke(WkUser $user): void
    {
        $user->tokens()->delete();
    }

    private static function expiryFor(WkUser $user): CarbonImmutable
    {
        if ($user->kind === 'member') {
            // A member's token is short-lived and independent of judge access (R29.1).
            return CarbonImmutable::now('UTC')->addDays((int) config('warden-kobo.members.mcp_token_days', 30));
        }
        if ($user->kind === 'owner') {
            return CarbonImmutable::now('UTC')->addDays((int) config('warden-kobo.mcp.owner_token_days', 30));
        }

        return CarbonImmutable::parse((string) config('warden-kobo.judge.access_until', '2027-01-30T00:00:00Z'));
    }
}
