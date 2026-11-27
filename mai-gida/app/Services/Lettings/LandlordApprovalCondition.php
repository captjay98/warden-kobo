<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Models\LandlordKycCheck;
use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\LiveCondition;

/**
 * Commit-time landlord-consent re-check (MG-R5.1, design §4.1): the latest append-only
 * `landlord_approvals` row for this letting must still hash the exact approved payload, and the
 * landlord's locked payout NUBAN must be the account that was signed. Any mismatch refuses with
 * `WardenTamperException` (zero ledger rows — the Warden rolls back).
 */
final class LandlordApprovalCondition implements LiveCondition
{
    public function name(): string
    {
        return 'landlord_approval';
    }

    /** @param array<string, mixed> $payload */
    public function check(Deal $deal, array $payload, MoneyPlan $plan): bool
    {
        $letting = DB::table('lettings')
            ->where('workspace_id', $deal->workspaceId)
            ->where('deal_id', $deal->id)
            ->first(['id']);

        if ($letting === null) {
            return true;
        }

        $approval = DB::table('landlord_approvals')
            ->where('letting_id', (int) $letting->id)
            ->orderByDesc('id')
            ->first(['approved_payload_hash', 'locked_account_hash', 'landlord_user_id']);

        if ($approval === null) {
            return false;
        }

        if (! hash_equals((string) $approval->approved_payload_hash, Canonical::hash($payload))) {
            return false;
        }

        $kyc = DB::table('landlord_kyc_checks')
            ->where('workspace_id', $deal->workspaceId)
            ->where('user_id', (int) $approval->landlord_user_id)
            ->whereIn('status', LandlordKycCheck::MATCHED_STATUSES)
            ->orderByDesc('id')
            ->first(['account_number_hash']);

        return $kyc !== null
            && (string) $kyc->account_number_hash !== ''
            && hash_equals((string) $approval->locked_account_hash, (string) $kyc->account_number_hash);
    }
}
