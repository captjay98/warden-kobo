<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\MoneyPlan;
use WardenKobo\Warden\LiveCondition;

/**
 * Commit-time double-letting re-check (MG-R5.2, design §4.2): re-reads the active lettings for this deal's
 * fingerprint inside the Warden transaction and refuses with zero ledger rows when another overlapping hold
 * survives. Registered on the app's live-condition tag so every Warden of the app runs it.
 */
final class PropertyDoubleLettingCondition implements LiveCondition
{
    public function __construct(private readonly PropertyDoubleLettingGuard $guard) {}

    public function name(): string
    {
        return 'property_double_letting';
    }

    public function check(Deal $deal, array $payload, MoneyPlan $plan): bool
    {
        $letting = DB::table('lettings')
            ->where('workspace_id', $deal->workspaceId)
            ->where('deal_id', $deal->id)
            ->first(['id', 'property_fingerprint', 'tenancy_start_date', 'tenancy_end_date']);

        if ($letting === null || (string) $letting->property_fingerprint === '') {
            return true;
        }

        return $this->guard->conflictFor(
            (int) $deal->workspaceId,
            (string) $letting->property_fingerprint,
            (string) $letting->tenancy_start_date,
            (string) $letting->tenancy_end_date,
            (int) $letting->id,
        ) === null;
    }
}
