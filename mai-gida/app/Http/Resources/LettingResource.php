<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Letting;
use App\Policies\LettingPolicy;
use App\Services\Banks\BankDirectory;
use App\Services\Disputes\DisputeService;
use App\Services\Handover\RentWindowService;
use App\Services\Lettings\LettingLookup;
use App\Services\Lettings\LettingNextAction;
use App\Services\Payments\VirtualAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\DealState;
use WardenKobo\Kobo\Kobo;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * One letting over /api/v1 (design §8): integer kobo on the wire plus honest Naira display
 * strings, and the escrow state word the Holds screen shows. Never a code, hash or token.
 *
 * @mixin Letting
 */
final class LettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $transfer = app(VirtualAccountService::class)->transferStatus($this->resource);
        $dealState = app(LettingLookup::class)->dealState($this->resource);

        return [
            'ref' => $this->ref,
            'state' => $this->state,
            'deal_state' => $dealState,
            // False once the letting is done, refunded, cancelled or expired: My lettings counts and totals only the open ones.
            'is_open' => $this->isOpen($dealState, (string) $transfer['state']),
            'listing_id' => (int) $this->listing_id,
            'tenant_user_id' => (int) $this->tenant_user_id,
            'landlord_user_id' => (int) $this->landlord_user_id,
            'agent_user_id' => $this->agent_user_id === null ? null : (int) $this->agent_user_id,
            // Display names of the two principals: this resource is only served to the letting's own parties.
            'tenant_name' => WkUser::query()->whereKey((int) $this->tenant_user_id)->value('name'),
            'landlord_name' => WkUser::query()->whereKey((int) $this->landlord_user_id)->value('name'),
            'rent_minor' => (int) $this->rent_minor,
            'agency_fee_minor' => (int) $this->agency_fee_minor,
            'legal_fee_minor' => (int) $this->legal_fee_minor,
            'caution_minor' => (int) $this->caution_minor,
            'total_hold_minor' => (int) $this->total_hold_minor,
            'rent_display' => NairaFormatter::format(Money::kobo((int) $this->rent_minor)),
            'agency_fee_display' => NairaFormatter::format(Money::kobo((int) $this->agency_fee_minor)),
            'legal_fee_display' => NairaFormatter::format(Money::kobo((int) $this->legal_fee_minor)),
            'caution_display' => NairaFormatter::format(Money::kobo((int) $this->caution_minor)),
            'total_hold_display' => NairaFormatter::format(Money::kobo((int) $this->total_hold_minor)),
            'unit_label' => DB::table('listings')->where('id', (int) $this->listing_id)->value('unit_label'),
            'next_action' => app(LettingNextAction::class)->for($request->user() instanceof WkUser ? $request->user() : null, $this->resource, app(LettingLookup::class)->dealState($this->resource)),
            'tenancy_start_date' => $this->tenancy_start_date?->toDateString(),
            'tenancy_end_date' => $this->tenancy_end_date?->toDateString(),
            'keys_ready_at' => $this->keys_ready_at?->toISOString(),
            'receipt_ready' => $this->receipt_pdf_key !== null,
            'transfer' => $transfer,
            'window' => app(RentWindowService::class)->status($this->resource),
        ] + $this->landlordPayoutBlock($request) + $this->disputeBlock($request);
    }

    private function isOpen(?string $dealState, string $transferState): bool
    {
        if ($dealState !== null) {
            return ! (DealState::tryFrom($dealState)?->isTerminal() ?? false);
        }
        if ($transferState === 'refund_due') {
            return false;
        }

        // No deal yet: closed when its draft was cancelled or ran out.
        return $this->draft_id === null || ! DB::table('warden_drafts')->where('id', $this->draft_id)->whereNotNull('cancelled_at')->exists();
    }

    /**
     * The landlord's payout account as the letting's own parties may see it (screen 10): the bank and the last four digits
     * only, and a verified flag, and only once the landlord has signed the deed (the account is locked then). Anyone else
     * who reaches this resource, such as the human resolver, gets neither. Nothing here can rebuild the account number.
     *
     * @return array{landlord_payout: string|null, landlord_verified: bool}
     */
    private function landlordPayoutBlock(Request $request): array
    {
        $user = $request->user();
        $isParty = $user instanceof WkUser
            && in_array((int) $user->id, [(int) $this->tenant_user_id, (int) $this->landlord_user_id, (int) ($this->agent_user_id ?? 0)], true);
        $locked = $isParty && DB::table('landlord_approvals')->where('letting_id', $this->id)->exists();

        return [
            'landlord_payout' => $locked ? app(BankDirectory::class)->maskedLabel((int) $this->landlord_user_id) : null,
            'landlord_verified' => $locked,
        ];
    }

    /**
     * What the letting says about its dispute: the reasons and evidence keys for anyone who may read it, and the
     * neutral three-bullet timeline for the human resolver only (MG-R9.3d).
     *
     * @return array<string, mixed>
     */
    private function disputeBlock(Request $request): array
    {
        $lookup = app(LettingLookup::class);
        $state = $lookup->dealState($this->resource);
        if ($state === null || ! in_array($state, ['disputed_pending_resolution', 'resolved'], true)) {
            return [];
        }
        $disputes = app(DisputeService::class);
        $block = ['reasons' => $disputes->reasonsFor($this->resource), 'evidence' => $disputes->evidenceFor($this->resource)];
        $user = $request->user();
        if ($user instanceof WkUser && $state === 'disputed_pending_resolution' && app(LettingPolicy::class)->isResolver($user, $this->resource)) {
            $block['summary'] = $disputes->summary($this->resource);
            $ws = (int) $this->workspace_id;
            $remaining = (new Kobo($ws, Clocks::forWorkspace($ws)))->snapshot((int) $this->deal_id)['remaining'];
            $block['remaining_minor'] = $remaining;
            $block['remaining_display'] = NairaFormatter::format(Money::kobo($remaining));
        }

        return ['dispute' => $block];
    }
}
