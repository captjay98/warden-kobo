<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Models\StateRulePack;
use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Money\Money;
use WardenKobo\Warden\LiveCondition;

/**
 * Commit-time State Rule Pack re-check (MG-R5.3, design §4.3): the deal's fees are re-evaluated
 * against the pack version recorded on the letting. A pack published after the deed was signed, or
 * a fee that no longer satisfies the caps, refuses with `WardenTamperException` (zero ledger rows).
 */
final class StateRulePackCondition implements LiveCondition
{
    public function name(): string
    {
        return 'state_rule_pack';
    }

    /** @param array<string, mixed> $payload */
    public function check(Deal $deal, array $payload, MoneyPlan $plan): bool
    {
        $letting = DB::table('lettings')
            ->where('workspace_id', $deal->workspaceId)
            ->where('deal_id', $deal->id)
            ->first(['id', 'state', 'rule_pack_version', 'rent_minor', 'agency_fee_minor', 'legal_fee_minor']);

        if ($letting === null) {
            return true;
        }

        $pack = StateRulePack::query()->whereKey((string) $letting->state)->first();
        if ($pack === null) {
            return false;
        }

        // The pack the deed was signed under must still be the active version.
        if ((int) $pack->version !== (int) $letting->rule_pack_version) {
            return false;
        }

        $rent = (int) $letting->rent_minor;
        if ($this->overCap((int) $letting->agency_fee_minor, $rent, (int) $pack->agency_cap_bps)) {
            return false;
        }

        if ($pack->legal_cap_bps !== null && $this->overCap((int) $letting->legal_fee_minor, $rent, (int) $pack->legal_cap_bps)) {
            return false;
        }

        $extras = is_array($payload['extras'] ?? null) ? $payload['extras'] : [];
        if ($pack->refuse_inspection_fee && (int) ($extras['inspection_minor'] ?? 0) > 0) {
            return false;
        }

        if ($pack->refuse_caution_deposit && (int) ($extras['caution_minor'] ?? 0) > 0) {
            return false;
        }

        if ($pack->advance_cap_enabled && $pack->advance_rent_months_cap !== null
            && (int) ($extras['advance_rent_months'] ?? 0) > (int) $pack->advance_rent_months_cap) {
            return false;
        }

        return true;
    }

    /** fee × 10 000 > rent × cap_bps, entirely in `Money` (no raw arithmetic on `*_minor`). */
    private function overCap(int $feeMinor, int $rentMinor, int $capBps): bool
    {
        return Money::kobo($feeMinor)->mul(10_000)->greaterThan(Money::kobo($rentMinor)->mul($capBps));
    }
}
