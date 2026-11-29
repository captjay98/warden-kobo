<?php

declare(strict_types=1);

namespace App\Services\Handover;

use App\Models\Letting;
use App\Models\MediaUpload;
use App\Services\Lettings\LettingRefusedException;
use App\Services\Listings\ListingHoldService;
use App\Services\Media\MediaStore;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Inbox\Notifier;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;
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
 * - the agent enters the Reject Code (the tenant reads it out)  -> Row 18 `reject_no_return`, `completed_rejected_refunded`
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
    public function keysReady(WkUser $agent, Letting $letting, ?MediaUpload $evidence = null): array
    {
        $result = $this->gate()->apply($agent, $this->deal($letting), EscrowEvent::Arrive, $this->key($letting, 'keys-ready'));

        if ($letting->keys_ready_at === null) {
            $now = Clocks::forWorkspace((int) $letting->workspace_id)->now();
            $letting->forceFill(['keys_ready_at' => $now])->save();
            if ($evidence !== null) {
                // Fix 10: the optional photo or live video that goes with "the keys are here". Stored once, with the first arrival.
                $letting->forceFill(['arrival_media_key' => $evidence->key, 'arrival_media_purpose' => $evidence->purpose, 'arrival_media_kind' => $evidence->kind, 'arrival_media_at' => $now])->save();
                app(MediaStore::class)->markAttached($evidence, $agent);
            }
            app(RentWindowService::class)->alignPickup($letting); // R-07: five days, never before the tenancy start
            $this->askTenantToConfirm($letting);
        }

        return $result;
    }

    /** Fix 10: the tenant is asked at once whether the keys really were handed over, so a false arrival is reported early. */
    private function askTenantToConfirm(Letting $letting): void
    {
        $tenant = WkUser::query()->find((int) $letting->tenant_user_id);
        if ($tenant === null) {
            return;
        }
        (new Notifier)->to($tenant, 'arrival_ask', 'arrival_notice', ['place' => (string) $letting->ref], (int) $letting->deal_id, 'member');
        (new SimulatedSmsGateway((int) $letting->workspace_id, Clocks::forWorkspace((int) $letting->workspace_id)))->deliverForUser((int) $tenant->id);
    }

    /**
     * Fix 10: the tenant says the keys were handed over. Records the time once and changes no deal state: the tenant's codes
     * still decide the money.
     */
    public function keysReceived(WkUser $tenant, Letting $letting): void
    {
        if ((int) $tenant->id !== (int) $letting->tenant_user_id) {
            throw new AccessDeniedHttpException('Only the tenant can confirm the keys were received.');
        }
        if ($letting->keys_ready_at === null) {
            throw new LettingRefusedException('keys_received', [['code' => 'not_arrived', 'message' => 'The keys are not marked ready yet.']]);
        }
        $this->markKeysReceived($letting, Clocks::forWorkspace((int) $letting->workspace_id)->now()->toIso8601String());
        $letting->refresh();
    }

    private function markKeysReceived(Letting $letting, string $at): void
    {
        DB::table('lettings')->where('id', $letting->id)->whereNull('tenant_keys_received_at')->update(['tenant_keys_received_at' => $at]);
        DB::table('lettings')->where('id', $letting->id)->whereNull('tenant_seen_at')->update(['tenant_seen_at' => $at]);
    }

    /**
     * MG-R7.1 / R22.11: the single-use Release and Reject Codes go to the tenant only, through the
     * package issuer. The plaintext exists only in this return value: never stored, logged or sent.
     *
     * @return array{release: string, reject: string}
     */
    public function revealCodes(WkUser $tenant, Letting $letting, bool $confirmReplace = false): array
    {
        // The package keeps only a salted hash of each code, so a second open can only issue a new pair and revoke the
        // old one. The tenant must say so first, or a reload would silently break the code already read to the agent.
        return DB::transaction(function () use ($tenant, $letting, $confirmReplace): array {
            $locked = Letting::query()->whereKey($letting->id)->lockForUpdate()->firstOrFail();
            if ($locked->codes_revealed_at !== null && ! $confirmReplace && (int) $tenant->id === (int) $locked->tenant_user_id) {
                throw new LettingRefusedException('codes_already_revealed', [['code' => 'codes_already_revealed', 'message' => 'You already opened your codes. Opening them again makes a new pair and the old pair stops working.']]);
            }

            $codes = $this->gate()->issueCodes($tenant, $this->deal($letting));
            if ($locked->codes_revealed_at === null) {
                $locked->forceFill(['codes_revealed_at' => Clocks::forWorkspace((int) $locked->workspace_id)->now()])->save();
            }
            $letting->codes_revealed_at = $locked->codes_revealed_at;
            // Opening "Test the keys" means the tenant is at the flat with the keys: it counts as Keys received.
            $this->markKeysReceived($letting, Clocks::forWorkspace((int) $locked->workspace_id)->now()->toIso8601String());

            return $codes;
        });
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
        // The package verifies the hashed code, applies Row 18 and consumes the code in one place.
        return DB::transaction(function () use ($actor, $letting, $code, $key): array {
            $result = $this->gate()->enterCode($actor, $this->deal($letting), $code, $key, EscrowEvent::RejectNoReturn);
            $this->holds->markAvailable((int) $letting->listing_id);

            // The tenant is told the whole hold is back (screen 19). The notice names an amount, never a code.
            $tenant = WkUser::query()->find((int) $letting->tenant_user_id);
            if ($tenant !== null) {
                (new Notifier)->to($tenant, 'refunded', 'letting_refunded', ['amount' => NairaFormatter::format(Money::kobo((int) $letting->total_hold_minor))], (int) $letting->deal_id, 'member');
            }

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
            throw LettingRefusedException::notFunded();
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
