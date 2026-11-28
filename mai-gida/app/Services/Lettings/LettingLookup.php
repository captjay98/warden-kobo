<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Models\Letting;
use App\Models\Listing;
use App\Policies\LettingPolicy;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\DealState;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Parties\Grants;

/**
 * Letting lookups for the API layer (M2.3, design §8): a letting resolves for a member ONLY when
 * they are a party on it — a non-party (even a member of the same workspace) gets the same answer
 * as an unknown ref: "not found" (MG-R10.1, the M2.3 contract test). The rule lives here so every
 * controller asks one policy-shaped question and no controller holds a query of its own.
 */
final class LettingLookup
{
    /**
     * The letting this member may see by ref, or a 404-shaped ModelNotFoundException.
     *
     * @throws ModelNotFoundException
     */
    public function forParty(WkUser $user, string $ref): Letting
    {
        $letting = Letting::query()
            ->where('ref', $ref)
            ->where('workspace_id', (int) $user->workspace_id)
            ->first();

        if ($letting === null || ! app(LettingPolicy::class)->isParty($user, $letting)) {
            throw (new ModelNotFoundException)->setModel(Letting::class, [$ref]);
        }

        return $letting;
    }

    /**
     * A party, or the person granted `resolver` on a disputed letting. Parties keep their own answer; anyone else is "not found".
     *
     * @throws ModelNotFoundException
     */
    public function forPartyOrResolver(WkUser $user, string $ref): Letting
    {
        $letting = Letting::query()->where('ref', $ref)->where('workspace_id', (int) $user->workspace_id)->first();
        $policy = app(LettingPolicy::class);
        if ($letting === null || ! ($policy->isParty($user, $letting) || $policy->isResolver($user, $letting))) {
            throw (new ModelNotFoundException)->setModel(Letting::class, [$ref]);
        }

        return $letting;
    }

    /** Every letting this member is a party on, newest first (the Holds list); a resolver also sees the disputed ones. */
    public function forUser(WkUser $user): array
    {
        $resolver = in_array('resolver', array_column(app(Grants::class)->forUser((int) $user->id), 'role'), true);

        return Letting::query()
            ->where('workspace_id', (int) $user->workspace_id)
            ->where(fn ($query) => $query
                ->where('tenant_user_id', (int) $user->id)
                ->orWhere('landlord_user_id', (int) $user->id)
                ->orWhere('agent_user_id', (int) $user->id)
                ->when($resolver, fn ($q) => $q->orWhereIn('deal_id', DB::table('escrow_deals')
                    ->where('workspace_id', (int) $user->workspace_id)->where('state', 'disputed_pending_resolution')->select('id'))))
            ->orderByDesc('id')
            ->get()
            ->all();
    }

    /**
     * False once the letting is done, refunded, cancelled or expired: My lettings counts and totals only the open ones.
     * A letting with no deal yet is closed when its draft was cancelled or ran out.
     */
    public function isOpen(Letting $letting, ?string $dealState, string $transferState): bool
    {
        if ($dealState !== null) {
            return ! (DealState::tryFrom($dealState)?->isTerminal() ?? false);
        }
        if ($transferState === 'refund_due') {
            return false;
        }

        return $letting->draft_id === null || ! $letting->memoized('draft_cancelled', fn (): bool => DB::table('warden_drafts')->where('id', $letting->draft_id)->whereNotNull('cancelled_at')->exists());
    }

    /**
     * Is there a Kobo hold on this letting right now (for "Protected rent in hold")? Only from paid to the keys being accepted,
     * and while money that cannot fund a hold waits to be returned. A draft, a lock or a part payment holds nothing.
     */
    public function holdsMoney(?string $dealState, string $transferState): bool
    {
        return in_array($dealState, PropertyDoubleLettingGuard::ACTIVE_STATES, true) || ($dealState === null && $transferState === 'refund_due');
    }

    public function isDisputed(Letting $letting): bool
    {
        return $this->dealState($letting) === 'disputed_pending_resolution';
    }

    /**
     * The listing a landlord drafts a letting from — resolvable only to its owner.
     *
     * @throws ModelNotFoundException
     */
    public function ownListing(WkUser $user, int $listingId): Listing
    {
        $listing = Listing::query()
            ->where('id', $listingId)
            ->where('workspace_id', (int) $user->workspace_id)
            ->where('owner_user_id', (int) $user->id)
            ->first();

        return $listing ?? throw (new ModelNotFoundException)->setModel(Listing::class, [$listingId]);
    }

    /**
     * The listing a member may draft a deed for: its owner, or the agent named on it.
     *
     * @throws ModelNotFoundException
     */
    public function draftableListing(WkUser $user, int $listingId): Listing
    {
        $listing = Listing::query()
            ->where('id', $listingId)
            ->where('workspace_id', (int) $user->workspace_id)
            ->where(fn ($q) => $q->where('owner_user_id', (int) $user->id)->orWhere('agent_user_id', (int) $user->id))
            ->first();

        return $listing ?? throw (new ModelNotFoundException)->setModel(Listing::class, [$listingId]);
    }

    /**
     * A judge's sandbox: every listing in the judge's own workspace is theirs.
     *
     * @throws ModelNotFoundException
     */
    public function sandboxListing(int $workspaceId, int $listingId): Listing
    {
        return Listing::query()->where('id', $listingId)->where('workspace_id', $workspaceId)->first()
            ?? throw (new ModelNotFoundException)->setModel(Listing::class, [$listingId]);
    }

    /**
     * The verified member a landlord names by phone, in the landlord's own workspace, or a 404-shaped refusal.
     *
     * @throws ModelNotFoundException
     */
    public function tenantByPhone(WkUser $landlord, string $phone): int
    {
        $formatted = PhoneNumber::parse($phone)->format();
        $id = WkUser::query()->where('workspace_id', (int) $landlord->workspace_id)->where('kind', 'member')
            ->where('phone', $formatted)->whereNotNull('phone_verified_at')->value('id');

        return $id === null ? throw (new ModelNotFoundException)->setModel(WkUser::class, [$phone]) : (int) $id;
    }

    /**
     * The landlord an agent names by phone: a verified member of the agent's workspace who has linked this agent (R23.9). The
     * caller's own phone names themselves. Anyone else is "not found", so a phone number never confirms who has an account.
     *
     * @throws ModelNotFoundException
     */
    public function linkedLandlord(WkUser $actor, string $phone): WkUser
    {
        $id = $this->tenantByPhone($actor, $phone);
        if ($id !== (int) $actor->id && ! app(CarrierLinks::class)->isLinked($id, (int) $actor->id)) {
            throw (new ModelNotFoundException)->setModel(WkUser::class, [$phone]);
        }

        return WkUser::query()->findOrFail($id);
    }

    /**
     * Who may draft a deed for a listing, and for which tenant (design §4 step 1, MG-R3). The listing's owner names the
     * tenant (by phone or id). Any other verified member may only lock an available direct flat for themselves: the
     * tenant is the caller, and naming anyone else is "not found". The landlord still signs the exact deed before funding.
     *
     * @param  array<string, mixed>  $input
     * @return array{0: Listing, 1: array<string, mixed>}
     *
     * @throws ModelNotFoundException
     */
    public function draftRequest(WkUser $user, int $listingId, array $input): array
    {
        $listing = Listing::query()->where('id', $listingId)->where('workspace_id', (int) $user->workspace_id)->first();
        if ($listing === null) {
            throw (new ModelNotFoundException)->setModel(Listing::class, [$listingId]);
        }

        // The owner, or the agent the listing names, drafts for a tenant they name; the landlord still signs the deed.
        if ((int) $listing->owner_user_id === (int) $user->id || ($listing->agent_user_id !== null && (int) $listing->agent_user_id === (int) $user->id)) {
            if (! isset($input['tenant_id'])) {
                if (! isset($input['tenant_phone'])) {
                    throw ValidationException::withMessages(['tenant_phone' => "Enter the tenant's phone number."]);
                }
                $input['tenant_id'] = $this->tenantByPhone($user, (string) $input['tenant_phone']);
            }

            return [$listing, $input];
        }

        $self = isset($input['tenant_id']) || isset($input['tenant_phone'])
            ? (isset($input['tenant_id']) ? (int) $input['tenant_id'] === (int) $user->id : $this->samePhone($user, (string) $input['tenant_phone']))
            : true;
        if (! $self || $listing->source->value !== 'direct' || $listing->status->value !== 'available') {
            throw (new ModelNotFoundException)->setModel(Listing::class, [$listingId]);
        }
        $input['tenant_id'] = (int) $user->id;
        unset($input['agent_id']); // a tenant does not choose the landlord's agent

        return [$listing, $input];
    }

    private function samePhone(WkUser $user, string $phone): bool
    {
        return PhoneNumber::parse($phone)->format() === (string) $user->phone;
    }

    /** The letting's escrow state word (`funded`, `arrived`, `completed_released`, …), null on a draft. */
    public function dealState(Letting $letting): ?string
    {
        if ($letting->deal_id === null) {
            return null;
        }

        $state = $this->dealRow($letting)?->state;

        return $state === null ? null : (string) $state;
    }

    /** The letting's escrow deal row (null on a draft), read once per view. */
    public function dealRow(Letting $letting): ?object
    {
        return $letting->deal_id === null ? null : $letting->memoized('deal_row', fn (): ?object => DB::table('escrow_deals')->where('id', (int) $letting->deal_id)->first());
    }
}
