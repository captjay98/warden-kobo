<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Letting;
use App\Policies\LettingPolicy;
use App\Services\Banks\BankDirectory;
use App\Services\Disputes\DisputeEvidence;
use App\Services\Disputes\DisputeService;
use App\Services\Handover\RentWindowService;
use App\Services\Lettings\LettingDetail;
use App\Services\Lettings\LettingLookup;
use App\Services\Lettings\LettingNextAction;
use App\Services\Payments\VirtualAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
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
        $this->resource->beginMemo();
        try {
            return $this->view($request);
        } finally {
            $this->resource->endMemo();
        }
    }

    /** @return array<string, mixed> */
    private function view(Request $request): array
    {
        $transfer = app(VirtualAccountService::class)->transferStatus($this->resource);
        $dealState = app(LettingLookup::class)->dealState($this->resource);
        $listing = $this->resource->memoized('listing', fn (): ?object => DB::table('listings')->where('id', (int) $this->listing_id)->first(['unit_label', 'neighborhood']));
        $names = $this->resource->memoized('names', fn () => WkUser::query()->whereIn('id', [(int) $this->tenant_user_id, (int) $this->landlord_user_id])->pluck('name', 'id'));

        return [
            'ref' => $this->ref,
            'state' => $this->state,
            'deal_state' => $dealState,
            // False once the letting is done, refunded, cancelled or expired: My lettings counts and totals only the open ones.
            // True only while a Kobo hold exists (paid up to the keys being accepted, or money waiting to be returned): "Protected rent in hold" adds these only.
            'holds_money' => app(LettingLookup::class)->holdsMoney($dealState, (string) $transfer['state']),
            'is_open' => app(LettingLookup::class)->isOpen($this->resource, $dealState, (string) $transfer['state']),
            'listing_id' => (int) $this->listing_id,
            'tenant_user_id' => (int) $this->tenant_user_id,
            'landlord_user_id' => (int) $this->landlord_user_id,
            'agent_user_id' => $this->agent_user_id === null ? null : (int) $this->agent_user_id,
            // Display names of the two principals: this resource is only served to the letting's own parties.
            'tenant_name' => $names[(int) $this->tenant_user_id] ?? null,
            'landlord_name' => $names[(int) $this->landlord_user_id] ?? null,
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
            'unit_label' => $listing?->unit_label,
            // The listing's neighbourhood (or null), for the web list's estate filter; my_role is the caller's part on this letting.
            'estate' => $listing === null || $listing->neighborhood === '' ? null : $listing->neighborhood,
            'my_role' => $request->user() instanceof WkUser ? app(LettingNextAction::class)->displayRoleOf($request->user(), $this->resource) : null,
            'next_action' => app(LettingNextAction::class)->for($request->user() instanceof WkUser ? $request->user() : null, $this->resource, app(LettingLookup::class)->dealState($this->resource)),
            'tenancy_start_date' => $this->tenancy_start_date?->toDateString(),
            'tenancy_end_date' => $this->tenancy_end_date?->toDateString(),
            'keys_ready_at' => $this->keys_ready_at?->toISOString(),
            // Null until the tenant first opens the codes. The app asks before a second open, which replaces the pair.
            'codes_revealed_at' => $this->codes_revealed_at?->toISOString(),
            // Fix 10: null until the tenant says the keys were handed over (Keys received, or opening Test the keys).
            'tenant_keys_received_at' => $this->tenant_keys_received_at?->toISOString(),
            'arrival_confirmed_by_tenant' => $this->tenant_keys_received_at?->toISOString(),
            'hold_months_estimate' => app(LettingDetail::class)->holdMonthsEstimate($this->resource),
            'receipt_ready' => $this->receipt_pdf_key !== null,
            'transfer' => $transfer,
            'window' => app(RentWindowService::class)->status($this->resource),
        ] + $this->landlordPayoutBlock($request) + $this->disputeBlock($request) + $this->detailBlock($request);
    }

    /**
     * The extras only the single-letting read carries (timeline, part payments, evidence): the list stays light.
     *
     * @return array<string, mixed>
     */
    private function detailBlock(Request $request): array
    {
        $user = $request->user();
        if (! $user instanceof WkUser || ! $request->isMethod('GET') || $request->route('ref') === null) {
            return [];
        }
        $detail = app(LettingDetail::class);

        return [
            'timeline' => $detail->timeline($this->resource),
            'arrival' => $detail->arrival($this->resource, $user),
            'part_payments' => $detail->partPayments($this->resource, $user),
            'evidence' => $detail->evidence($this->resource, app(DisputeEvidence::class)),
        ];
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
        $locked = $isParty && $this->resource->deedSigned();

        return [
            'landlord_payout' => $locked ? $this->resource->memoized('payout_label', fn (): ?string => app(BankDirectory::class)->maskedLabel((int) $this->landlord_user_id)) : null,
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
            // Fix 10: resolver only. True when the tenant had not confirmed the keys when the dispute opened.
            $arrival = DB::table('lettings')->where('id', $this->id)->first(['dispute_arrival_unconfirmed', 'arrival_media_kind']);
            $block['arrival_unconfirmed'] = (bool) $arrival?->dispute_arrival_unconfirmed;
            $block['arrival_evidence_kind'] = $arrival?->arrival_media_kind;
            $ws = (int) $this->workspace_id;
            $remaining = (new Kobo($ws, Clocks::forWorkspace($ws)))->snapshot((int) $this->deal_id)['remaining'];
            $block['remaining_minor'] = $remaining;
            $block['remaining_display'] = NairaFormatter::format(Money::kobo($remaining));
        }

        return ['dispute' => $block];
    }
}
