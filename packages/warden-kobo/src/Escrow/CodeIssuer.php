<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Clock\Clock;

/**
 * Issues the buyer's Release and Reject Codes (design 6.5). Plaintext exists only in the return value of issue():
 * the database holds an HMAC with a per-code salt, and nothing logs, audits or queues the digits (R7.1, R7.4).
 */
final class CodeIssuer
{
    public function __construct(private readonly int $workspaceId, private readonly Clock $clock)
    {
    }

    /** HMAC of salt + code under the application key. */
    public static function hash(string $salt, string $code): string
    {
        return hash_hmac('sha256', $salt.$code, (string) config('app.key'));
    }

    /**
     * Issue a fresh pair; any earlier unconsumed pair is revoked. Only while the deal is `arrived`.
     *
     * @return array{release: string, reject: string}
     *
     * @throws CodesNotOpenException
     */
    public function issue(int $dealId): array
    {
        return DB::transaction(function () use ($dealId): array {
            $deal = DB::table('escrow_deals')->where('id', $dealId)->where('workspace_id', $this->workspaceId)->lockForUpdate()->first()
                ?? throw new RuntimeException("deal {$dealId} not found in this workspace");
            if ($deal->state !== DealState::Arrived->value) {
                throw new CodesNotOpenException("deal {$dealId} is {$deal->state}; codes exist only while it is arrived");
            }

            $now = $this->clock->now()->toIso8601String();
            DB::table('escrow_codes')->where('deal_id', $dealId)->whereNull('revoked_at')->whereNull('consumed_at')->update(['revoked_at' => $now]);

            $release = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            do {
                $reject = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
            } while ($reject === $release);

            foreach (['release' => $release, 'reject' => $reject] as $kind => $code) {
                $salt = bin2hex(random_bytes(16));
                DB::table('escrow_codes')->insert([
                    'workspace_id' => $this->workspaceId, 'deal_id' => $dealId, 'kind' => $kind,
                    'code_hash' => self::hash($salt, $code), 'salt' => $salt, 'created_at' => $now,
                ]);
            }

            return ['release' => $release, 'reject' => $reject];
        });
    }
}
