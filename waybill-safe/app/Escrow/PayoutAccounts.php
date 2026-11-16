<?php

declare(strict_types=1);

namespace App\Escrow;

use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Warden\PayoutAccountResolver;

/**
 * WaybillSafe's payout accounts (sandbox): one per party ref, stored as a bank name, a masked number and a fingerprint.
 * The resolver gives Warden the CURRENT fingerprint of a deal's seller or carrier, so an account swapped after approval
 * is caught at execute time (R5.3, design 5.3). The full account number is never stored.
 */
final class PayoutAccounts implements PayoutAccountResolver
{
    public static function fingerprintOf(string $bank, string $number): string
    {
        return 'pa_'.substr(hash('sha256', strtolower(trim($bank)).'|'.preg_replace('/\D/', '', $number)), 0, 24);
    }

    /** Create or replace a party's payout account. Returns the fingerprint. */
    public static function store(int $workspaceId, string $partyRef, string $bank, string $number): string
    {
        $digits = (string) preg_replace('/\D/', '', $number);
        $fingerprint = self::fingerprintOf($bank, $digits);
        DB::table('payout_accounts')->updateOrInsert(
            ['workspace_id' => $workspaceId, 'party_ref' => $partyRef],
            ['bank' => $bank, 'account_number_masked' => '••••'.substr($digits, -4), 'fingerprint' => $fingerprint, 'updated_at' => now(), 'created_at' => now()],
        );

        return $fingerprint;
    }

    public static function forParty(int $workspaceId, string $partyRef): ?object
    {
        return DB::table('payout_accounts')->where('workspace_id', $workspaceId)->where('party_ref', $partyRef)->first();
    }

    public function fingerprint(string $dealRef, string $role): string
    {
        $deal = DB::table('escrow_deals')->where('id', (int) $dealRef)->first() ?? throw new RuntimeException("deal {$dealRef} not found");
        $payload = json_decode((string) DB::table('warden_drafts')->where('id', $deal->draft_id)->value('payload'), true) ?: [];
        $party = $payload['parties'][$role] ?? null;
        if (! is_string($party)) {
            throw new RuntimeException("deal {$dealRef} names no {$role}");
        }
        $account = self::forParty((int) $deal->workspace_id, $party);

        return $account === null ? 'none' : (string) $account->fingerprint;
    }
}
