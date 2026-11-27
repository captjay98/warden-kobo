<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Letting;
use App\Services\Lettings\LettingLookup;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\Deal;
use WardenKobo\Parties\PartyGate;

/**
 * Who may read what a letting produced (R22.2). Only the three people on the letting — tenant,
 * landlord, agent — may download its stamped receipt; anyone else is forbidden, including a member
 * of the same workspace who was never a party (M2.3's "non-party gets 404/403, never the data").
 */
final class LettingPolicy
{
    public function viewReceipt(WkUser $user, Letting $letting): bool
    {
        return $this->isParty($user, $letting);
    }

    /** The three people on the letting — and only they see anything it produced (M2.3). */
    public function isParty(WkUser $user, Letting $letting): bool
    {
        if ((int) $user->workspace_id !== (int) $letting->workspace_id) {
            return false;
        }

        return in_array((int) $user->id, $this->parties($letting), true);
    }

    /**
     * A person the owner granted `resolver` for this workspace, on a letting waiting for that decision (M3.5). The grant
     * check is the package's own (`PartyGate::roles`); a party is not a resolver here, and the deal must be disputed.
     */
    public function isResolver(WkUser $user, Letting $letting): bool
    {
        if ((int) $user->workspace_id !== (int) $letting->workspace_id || $letting->deal_id === null) {
            return false;
        }
        $deal = Deal::find((int) $letting->workspace_id, (int) $letting->deal_id);
        if ($deal === null || ! app(LettingLookup::class)->isDisputed($letting)) {
            return false;
        }

        return in_array('resolver', app(PartyGate::class)->roles($user, $deal), true);
    }

    /** @return list<int> */
    private function parties(Letting $letting): array
    {
        return array_values(array_filter([
            (int) $letting->tenant_user_id,
            (int) $letting->landlord_user_id,
            $letting->agent_user_id === null ? null : (int) $letting->agent_user_id,
        ], fn (?int $id): bool => $id !== null));
    }
}
