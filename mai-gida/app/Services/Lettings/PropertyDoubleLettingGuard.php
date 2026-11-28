<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use Illuminate\Support\Facades\DB;

/**
 * Anti-double-letting guard (MG-R5.2, design §4.2). Two lettings conflict when a second one shares the same
 * `property_fingerprint` and its tenancy period overlaps a first that is still active. The active states are
 * those where money is still held: `funded`, `dispatched`, `arrived` and `disputed_pending_resolution`.
 *
 * The conflict read takes `FOR UPDATE` on the candidate rows so two concurrent holds cannot both pass; the
 * Warden execute path (PropertyDoubleLettingCondition) runs it inside the deal transaction.
 */
final class PropertyDoubleLettingGuard
{
    /** @var list<string> Deal states that hold the property. */
    public const ACTIVE_STATES = ['funded', 'dispatched', 'arrived', 'disputed_pending_resolution'];

    /**
     * @var list<string> States that block a second, overlapping letting: the active ones plus a letting already released
     *                   to the landlord. A completed tenancy keeps the flat until its `tenancy_end_date` (R-08); the date
     *                   overlap test below is what ends the guard, so a refunded or expired deal never blocks.
     */
    public const GUARD_STATES = [...self::ACTIVE_STATES, 'completed_released', 'completed_auto_released'];

    /**
     * @return object|null the conflicting active letting row, or null when the flat is free
     */
    public function conflictFor(int $workspaceId, string $fingerprint, string $startDate, string $endDate, ?int $excludeLettingId = null): ?object
    {
        if ($fingerprint === '') {
            return null;
        }

        return DB::table('lettings')
            ->join('escrow_deals', 'escrow_deals.id', '=', 'lettings.deal_id')
            ->where('lettings.workspace_id', $workspaceId)
            ->where('lettings.property_fingerprint', $fingerprint)
            ->whereIn('escrow_deals.state', self::GUARD_STATES)
            ->where('lettings.tenancy_start_date', '<=', $endDate)
            ->where('lettings.tenancy_end_date', '>=', $startDate)
            ->when($excludeLettingId !== null, fn ($q) => $q->where('lettings.id', '!=', $excludeLettingId))
            ->lockForUpdate()
            ->first(['lettings.id', 'lettings.ref', 'lettings.tenancy_start_date', 'lettings.tenancy_end_date']);
    }

    /**
     * @throws DoubleLettingException when another active letting overlaps this flat
     */
    public function assertAvailable(int $workspaceId, string $fingerprint, string $startDate, string $endDate, ?int $excludeLettingId = null): void
    {
        $conflict = $this->conflictFor($workspaceId, $fingerprint, $startDate, $endDate, $excludeLettingId);
        if ($conflict !== null) {
            throw DoubleLettingException::blockedBy($conflict);
        }
    }
}
