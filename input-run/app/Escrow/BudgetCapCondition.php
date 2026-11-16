<?php

declare(strict_types=1);

namespace App\Escrow;

use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Warden\LiveCondition;

/** Re-reads the farmer's live `order_requests.budget_cap_minor` at commit time; a total over it blocks the payout (R5.4). */
final class BudgetCapCondition implements LiveCondition
{
    public function name(): string
    {
        return 'budget_cap';
    }

    public function check(Deal $deal, array $payload, MoneyPlan $plan): bool
    {
        $cap = DB::table('order_requests')->where('id', (int) ($payload['extras']['request_id'] ?? 0))->where('workspace_id', $deal->workspaceId)->value('budget_cap_minor');

        return $cap !== null && $plan->total() <= (int) $cap;
    }
}
