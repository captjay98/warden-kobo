<?php

declare(strict_types=1);

namespace App\Escrow;

use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Warden\LiveCondition;

/** Re-reads `suppliers.allowlisted` at commit time: a mill removed after approval cannot be paid (R5.4). The payout account itself is re-checked by Warden. */
final class SupplierAllowlistCondition implements LiveCondition
{
    public function name(): string
    {
        return 'supplier_allowlist';
    }

    public function check(Deal $deal, array $payload, MoneyPlan $plan): bool
    {
        return DB::table('suppliers')->where('id', (int) ($payload['extras']['supplier_id'] ?? 0))->where('workspace_id', $deal->workspaceId)->where('allowlisted', true)->exists();
    }
}
