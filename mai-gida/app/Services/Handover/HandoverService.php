<?php

declare(strict_types=1);

namespace App\Services\Handover;

use App\Models\Letting;
use App\Services\Listings\ListingHoldService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Parties\PartyGate;

/**
 * Key handover (MG-R7.1–R7.3, design §4 step 4/5). Every state change goes through `PartyGate`, so a
 * non-party gets "not found" and a party in the wrong role is refused; the app never touches the
 * escrow engine or the approval gate directly.
 *
 * - the landlord confirms the flat is ready   -> `dispatch`  (`funded` -> `dispatched`)
 * - the keys are confirmed on site at the flat -> `arrive`    (`dispatched` -> `arrived`)
 * - the tenant receives the single-use Release and Reject Codes (package `CodeIssuer`)
 * - the agent enters the Release Code          -> Row 8, `completed_released`
 * - the tenant or the agent enters the Reject Code -> Row 18 `reject_no_return`, `completed_rejected_refunded`
 */
final class HandoverService
{
    public function __construct(
        private readonly ListingHoldService $holds,
        private readonly ReceiptService $receipts,
    ) {}

    /**
     * MG-R7.1: the landlord confirms the flat is ready for handover.
     *
     * @return array<string, mixed>
     */
    public function flatReady(WkUser $landlord, Letting $letting): array
    {
        return $this->gate()->apply($landlord, $this->deal($letting), EscrowEvent::Dispatch, $this->key($letting, 'flat-ready'));
    }

    /**
     * MG-R7.1: the keys are confirmed on site at the flat — `arrived`, the 48h handover window opens.
     *
     * @return array<string, mixed>
     */
    public function keysReady(WkUser $agent, Letting $letting): array
    {
        $result = $this->gate()->apply($agent, $this->deal($letting), EscrowEvent::Arrive, $this->key($letting, 'keys-ready'));

        if ($letting->keys_ready_at === null) {
            $letting->forceFill(['keys_ready_at' => Clocks::forWorkspace((int) $letting->workspace_id)->now()])->save();
        }

        return $result;
    }

    /**
     * MG-R7.1 / R22.11: the single-use Release and Reject Codes go to the tenant only, through the
     * package issuer. The plaintext exists only in this return value: never stored, logged or sent.
     *
     * @return array{release: string, reject: string}
     */
    public function revealCodes(WkUser $tenant, Letting $letting): array
    {
        return $this->gate()->issueCodes($tenant, $this->deal($letting));
    }

    /**
     * MG-R7.2: the agent enters the tenant's Release Code through the package `CodeEntry`, which applies
     * `release` (Row 8) and pays the landlord the landlord-bound item and the agent the capped agency fee.
     *
     * @return array<string, mixed>
     */
    public function submitRelease(WkUser $agent, Letting $letting, string $code, string $key): array
    {
        $result = $this->gate()->enterCode($agent, $this->deal($letting), $code, $key);

        $this->receipts->issueFor($letting); // MG-R7.5: receipt + Year-2 renewal

        return $result;
    }

    /**
     * MG-R7.3: the Reject Code applies Row 18 (`reject_no_return`): 100% of the hold back to the tenant,
     * ₦0 to the agent, and the flat returns to the Explore feed (MGP5).
     *
     * @return array<string, mixed>
     */
    public function submitReject(WkUser $actor, Letting $letting, string $code, string $key): array
    {
        $deal = $this->deal($letting);
        $codes = new HandoverCodes($deal->workspaceId, Clocks::forWorkspace($deal->workspaceId));
        $codeRow = $codes->verifyReject($deal->id, $code);

        return DB::transaction(function () use ($actor, $letting, $deal, $codeRow, $codes, $key): array {
            $result = $this->gate()->apply($actor, $deal, EscrowEvent::RejectNoReturn, $key);
            $codes->consume($codeRow);
            $this->holds->markAvailable((int) $letting->listing_id);

            return $result;
        });
    }

    private function gate(): PartyGate
    {
        return app(PartyGate::class);
    }

    private function deal(Letting $letting): Deal
    {
        if ($letting->deal_id === null) {
            throw new RuntimeException("letting {$letting->ref} has no funded deal");
        }

        return Deal::find((int) $letting->workspace_id, (int) $letting->deal_id)
            ?? throw new RuntimeException("deal {$letting->deal_id} not found in workspace {$letting->workspace_id}");
    }

    /** One deterministic key per step: a retried handover step replays instead of moving money twice. */
    private function key(Letting $letting, string $step): string
    {
        return "letting:{$letting->ref}:{$step}";
    }
}
