<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use App\Services\Agents\CarrierKinds;
use App\Models\LandlordKycCheck;
use App\Models\Letting as LettingModel;
use App\Models\Listing;
use App\Models\PropertyVerification;
use App\Models\StateRulePack;
use App\Services\Handover\RentWindowService;
use App\Services\Listings\ListingHoldService;
use App\Services\Listings\ListingService;
use App\Services\Verification\PropertyVerificationService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\Deal;
use WardenKobo\Inbox\Notifier;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Mcp\Gateway\DraftGateway;
use WardenKobo\Money\Money;
use WardenKobo\Parties\Parties;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\WardenTamperException;

/**
 * The letting flow (design §4): draft through `DraftGateway`, landlord lock (append-only
 * `landlord_approvals`), tenant fund through `PartyGate::approve` — never `Warden::approve` or
 * `Escrow::apply` directly. The fund transaction flips the listing to `held` atomically.
 */
final class LettingService
{
    public function __construct(
        private readonly ListingHoldService $holds,
        private readonly PayoutAccountStore $payouts,
        private readonly Parties $parties,
    ) {}

    /**
     * The draft request as the API takes it: an existing `listing_id`, or a new `listing` posted in the same request. Both are
     * one transaction, so a refusal (no payout account, caretaker fee, over-cap fee, no agent) leaves no listing behind.
     *
     * @param  array<string, mixed>  $input  validated CreateLettingRequest fields
     */
    public function draftFor(WkUser $actor, array $input): LettingModel
    {
        return DB::transaction(function () use ($actor, $input): LettingModel {
            if (isset($input['listing'])) {
                $input['listing_id'] = (int) app(ListingService::class)->create($actor, (array) $input['listing'])->id;
                unset($input['listing']);
            }
            [$listing, $input] = app(LettingLookup::class)->draftRequest($actor, (int) $input['listing_id'], $input);

            return $this->draft($actor, $listing, $input);
        });
    }

    /**
     * Flow step 1 — draft: validate the deed's fees against the listing's State Rule Pack
     * (refusing an over-cap draft outright), then create the canonical version-2 deed through
     * `DraftGateway` and the domain letting row that links it to the listing.
     *
     * @param  array<string, mixed>  $input  tenant_id, agent_id?, tenancy dates, inspection_minor?
     */
    public function draft(WkUser $actor, Listing $listing, array $input): LettingModel
    {
        if ($listing->owner_user_id === null) {
            throw new LettingRefusedException('listing_unowned');
        }

        $workspaceId = (int) $listing->workspace_id;
        $pack = StateRulePack::query()->whereKey((string) $listing->state)->first()
            ?? StateRulePack::query()->findOrFail('NG_DEFAULT');

        $rent = (int) $listing->rent_minor;
        $agency = (int) $listing->agency_fee_minor;
        $legal = (int) $listing->legal_fee_minor;
        $inspection = (int) ($input['inspection_minor'] ?? 0);

        $this->assertFeesWithinPack($pack, $rent, $agency, $legal, $inspection, (int) ($input['advance_rent_months'] ?? 0), (int) $listing->caution_minor);

        $tenantId = (int) $input['tenant_id'];
        $agentId = $this->agentFor($listing, isset($input['agent_id']) ? (int) $input['agent_id'] : null, $agency);
        $ref = sprintf('MG-%s-%s', strtoupper((string) $listing->state), strtoupper(bin2hex(random_bytes(3))));

        $gateway = DraftGateway::forWorkspace($workspaceId, Clocks::forWorkspace($workspaceId), 'maigida', null, "user:{$actor->id}");
        $draft = $gateway->draft($this->payloadFor($listing, $rent, $agency, $legal, $tenantId, $agentId, $ref, $inspection), DraftOrigin::App, $ref);

        $this->addParties($draft, $actor, $listing, $tenantId, $agentId);

        // Item = every landlord-bound kobo; carrier = the agent's fee. The hold total is the
        // honest all-in: rent + agency + legal + caution, integer kobo through `Money`.
        $item = Money::kobo($rent)->add(Money::kobo($legal))->add(Money::kobo((int) $listing->caution_minor));

        return LettingModel::query()->create([
            'ref' => $ref,
            'workspace_id' => $workspaceId,
            'draft_id' => $draft->id,
            'listing_id' => (int) $listing->id,
            'state' => $pack->state,
            'rule_pack_version' => (int) $pack->version,
            'tenant_user_id' => $tenantId,
            'landlord_user_id' => (int) $listing->owner_user_id,
            'agent_user_id' => $agentId,
            'property_verification_id' => $listing->property_verification_id,
            'property_fingerprint' => $listing->property_fingerprint,
            'rent_minor' => $rent,
            'agency_fee_minor' => $agency,
            'legal_fee_minor' => $legal,
            'caution_minor' => (int) $listing->caution_minor,
            'platform_fee_minor' => 0,
            'total_hold_minor' => $item->add(Money::kobo($agency))->minor(),
            'tenancy_start_date' => (string) $input['tenancy_start_date'],
            'tenancy_end_date' => (string) $input['tenancy_end_date'],
        ]);
    }

    /**
     * The draft-only door (MG-R8, design §7): an open, tenant-less deed made through the MCP `DraftGateway` the
     * caller supplies. Fees are checked against the listing's State Rule Pack first and an over-cap deed is refused.
     * It writes no letting row, adds no party, and moves no money; the tenant is added in the app.
     *
     * @throws LettingRefusedException
     */
    public function draftOpen(DraftGateway $gateway, DraftOrigin $origin, ?WkUser $actor, Listing $listing, int $rent, int $agency, int $legal, ?int $tenantId = null): Draft
    {
        if ($listing->owner_user_id === null) {
            throw new LettingRefusedException('listing_unowned');
        }

        $pack = StateRulePack::query()->whereKey((string) $listing->state)->first()
            ?? StateRulePack::query()->findOrFail('NG_DEFAULT');
        $this->assertFeesWithinPack($pack, $rent, $agency, $legal, 0, 0, (int) $listing->caution_minor);

        $ref = sprintf('MG-%s-%s', strtoupper((string) $listing->state), strtoupper(bin2hex(random_bytes(3))));
        $agentId = $this->agentFor($listing, null, $agency);

        $draft = $gateway->draft($this->payloadFor($listing, $rent, $agency, $legal, $tenantId, $agentId, $ref, 0), $origin, $ref);

        // The proposer and the landlord see the open deed (VisibleDeals reads party rows). No tenant, buyer or agent row yet.
        // A judge's sandbox has no member actor: the judge holds every role there, so no party rows are written.
        if ($actor !== null) {
            $this->parties->add($draft, 'proposer', $actor);
            $this->parties->add($draft, 'seller', WkUser::query()->findOrFail((int) $listing->owner_user_id));
        }

        return $draft;
    }

    /**
     * Flow step 2 — landlord lock: the landlord signs the canonical deed hash and the append-only
     * approval row keeps the payload hash plus the NUBAN hash the `LandlordApprovalCondition`
     * re-checks at commit time (MG-R5.1). Requires the locked KYC and a Property Proof first.
     */
    public function approveDeed(WkUser $landlord, LettingModel $letting): void
    {
        // The agent drafts, the landlord locks: nobody else on the letting may sign the landlord's deed.
        if ((int) $landlord->id !== (int) $letting->landlord_user_id) {
            throw new AccessDeniedHttpException('Only the landlord can lock this deed.');
        }

        if ($letting->deal_id !== null) {
            throw LettingRefusedException::alreadyFunded();
        }

        $kyc = $this->lockedKyc($letting);
        $proof = $this->assertPropertyProof($letting);
        $this->linkProof($letting, $proof);
        $this->assertFlatFree($letting); // refused here, not at the second transfer
        $draft = $this->openDraft($letting);

        DB::table('landlord_approvals')->insert([
            'letting_id' => (int) $letting->id,
            'landlord_user_id' => (int) $landlord->id,
            'approved_payload_hash' => $draft->payloadHash,
            'locked_account_hash' => (string) $kyc->account_number_hash,
            'approved_at' => Clocks::forWorkspace($letting->workspace_id)->now()->toIso8601String(),
        ]);

        // The tenant and the agent hear that the landlord has locked (screen 19). The notice never names a code.
        $notifier = new Notifier;
        $ids = array_filter([(int) $letting->tenant_user_id, $letting->agent_user_id === null ? null : (int) $letting->agent_user_id]);
        foreach (WkUser::query()->whereIn('id', array_unique($ids))->orderBy('id')->get() as $recipient) {
            $notifier->to($recipient, 'locked', 'landlord_locked', ['name' => (string) $landlord->name, 'last4' => substr((string) $kyc->account_number_masked, -4)], null, 'member');
        }
    }

    /**
     * Flow step 3 — tenant approve & fund: `PartyGate::approve` places the Kobo hold, and the same
     * transaction flips the listing available → held (MG-R3.4). Refused unless the landlord has
     * locked NUBAN+NIN, a Property Proof and a signed deed (MG-R6, design §4).
     */
    public function fund(WkUser $tenant, LettingModel $letting): Deal
    {
        return DB::transaction(function () use ($tenant, $letting): Deal {
            $this->assertLandlordLocked($letting);
            // The flat must be free before the tenant's money is held, not only when it is paid out (MG-R5.2, MGP3).
            $this->assertFlatFree($letting);

            $draft = $this->openDraft($letting);
            $deal = app(PartyGate::class)->approve($tenant, $draft, $draft->payloadHash);

            $letting->forceFill(['deal_id' => $deal->id])->save();
            $this->holds->markHeld((int) $letting->listing_id);
            app(RentWindowService::class)->alignDispatch($letting); // R-07: counted from the tenancy start

            return $deal;
        });
    }

    /**
     * The one overlap rule (MG-R5.2): no other letting holds this flat for these dates. Asked at the landlord's lock, at the
     * checkout (before an account is issued) and when the hold is placed.
     *
     * @throws DoubleLettingException
     */
    public function assertFlatFree(LettingModel $letting): void
    {
        app(PropertyDoubleLettingGuard::class)->assertAvailable(
            (int) $letting->workspace_id, (string) $letting->property_fingerprint,
            (string) $letting->tenancy_start_date, (string) $letting->tenancy_end_date, (int) $letting->id,
        );
    }

    /** Re-read the letting's stored package draft. */
    public function openDraft(LettingModel $letting): Draft
    {
        $row = DB::table('warden_drafts')
            ->where('id', $letting->draft_id)
            ->where('workspace_id', $letting->workspace_id)
            ->first();

        if ($row === null) {
            throw new WardenTamperException('draft', "letting {$letting->ref} has no stored draft");
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode((string) $row->payload, true, 512, JSON_THROW_ON_ERROR);

        return new Draft(
            id: (int) $row->id,
            workspaceId: (int) $row->workspace_id,
            token: (string) $row->token,
            payload: $payload,
            payloadHash: (string) $row->payload_hash,
            proposerRef: (string) $row->proposer_ref,
            expiresAt: CarbonImmutable::parse($row->expires_at),
            ref: $row->ref === null ? null : (string) $row->ref,
            origin: (string) $row->origin,
            originLabel: $row->origin_label === null ? null : (string) $row->origin_label,
        );
    }

    /** The landlord has a verified KYC row with a locked NUBAN hash (MG-R4.1). */
    public function lockedKyc(LettingModel $letting): object
    {
        $kyc = DB::table('landlord_kyc_checks')
            ->where('workspace_id', $letting->workspace_id)
            ->where('user_id', $letting->landlord_user_id)
            ->whereIn('status', LandlordKycCheck::MATCHED_STATUSES)
            ->orderByDesc('id')
            ->first(['id', 'account_number_hash', 'account_number_masked']);

        if ($kyc === null || (string) $kyc->account_number_hash === '') {
            throw LettingRefusedException::landlordKycMissing();
        }

        return $kyc;
    }

    private function assertLandlordLocked(LettingModel $letting): void
    {
        $this->lockedKyc($letting);
        $this->assertPropertyProof($letting);

        $signed = DB::table('landlord_approvals')->where('letting_id', $letting->id)->exists();
        if (! $signed) {
            throw LettingRefusedException::deedNotSigned();
        }
    }

    /** Any ONE of the three Property Proof paths, verified for the letting's landlord (MG-R4.2). */
    private function assertPropertyProof(LettingModel $letting): PropertyVerification
    {
        $proof = $letting->property_verification_id !== null
            ? PropertyVerification::query()->find((int) $letting->property_verification_id)
            : $this->proofForUnit($letting);

        if ($proof === null) {
            throw LettingRefusedException::propertyProofMissing();
        }

        return $proof;
    }

    /**
     * R-08: a landlord with several flats on one meter verifies it once per unit. Take the newest meter proof for this
     * listing's unit; with none, the newest proof of any kind (the address paths carry their own unit).
     */
    private function proofForUnit(LettingModel $letting): ?PropertyVerification
    {
        $proofs = PropertyVerification::query()
            ->where('workspace_id', $letting->workspace_id)
            ->where('user_id', $letting->landlord_user_id)
            ->where('status', 'verified')
            ->orderByDesc('id')
            ->get();
        $unit = (string) Listing::query()->whereKey((int) $letting->listing_id)->value('unit_label');

        return $proofs->first(fn (PropertyVerification $p): bool => $p->meter_number !== null
            && (string) $p->property_fingerprint === PropertyVerificationService::meterFingerprint((string) $p->meter_number, $unit))
            ?? $proofs->first();
    }

    /**
     * The proof the landlord signs on becomes the letting's own: its fingerprint is what `PropertyDoubleLettingCondition`
     * reads at commit time (MG-R5.2). Without this a proof verified after the draft never reached the letting row and
     * the double-letting guard saw an empty fingerprint.
     */
    private function linkProof(LettingModel $letting, PropertyVerification $proof): void
    {
        if ((string) $letting->property_fingerprint !== '' && $letting->property_verification_id !== null) {
            return;
        }

        $letting->forceFill([
            'property_verification_id' => (int) $proof->id,
            'property_fingerprint' => (string) $proof->property_fingerprint,
        ])->save();
    }

    /**
     * Draft-time fee validation against the pack (MG-R2, MG-R5.3): an over-cap Lagos draft is
     * refused outright, before any deed exists. Basis-point caps compared through `Money` only.
     *
     * @return list<array{code: string, message: string}>
     */
    private function feeViolations(StateRulePack $pack, int $rentMinor, int $agencyMinor, int $legalMinor, int $inspectionMinor, int $advanceMonths, int $cautionMinor = 0): array
    {
        $violations = [];

        if ($this->overCap($agencyMinor, $rentMinor, (int) $pack->agency_cap_bps)) {
            $violations[] = [
                'code' => 'agency_over_cap',
                'message' => sprintf('The agency fee exceeds the %s cap of %s%%.', $pack->name, $pack->capPercent((int) $pack->agency_cap_bps)),
            ];
        }

        if ($pack->legal_cap_bps !== null && $this->overCap($legalMinor, $rentMinor, (int) $pack->legal_cap_bps)) {
            $violations[] = [
                'code' => 'legal_over_cap',
                'message' => sprintf('The legal fee exceeds the %s cap of %s%%.', $pack->name, $pack->capPercent((int) $pack->legal_cap_bps)),
            ];
        }

        if ($pack->refuse_inspection_fee && $inspectionMinor > 0) {
            $violations[] = [
                'code' => 'inspection_fee_refused',
                'message' => sprintf('The %s rule pack refuses inspection fees.', $pack->name),
            ];
        }

        if ($pack->refuse_caution_deposit && $cautionMinor > 0) {
            $violations[] = [
                'code' => 'caution_deposit_refused',
                'message' => sprintf('The %s rule pack bans caution deposits.', $pack->name),
            ];
        }

        if ($pack->advance_cap_enabled && $pack->advance_rent_months_cap !== null
            && $advanceMonths > (int) $pack->advance_rent_months_cap) {
            $violations[] = [
                'code' => 'advance_over_cap',
                'message' => sprintf('%d months upfront exceeds the %s cap of %d months.', $advanceMonths, $pack->name, (int) $pack->advance_rent_months_cap),
            ];
        }

        return $violations;
    }

    /** fee × 10 000 > rent × cap_bps, entirely in `Money` (no raw arithmetic on `*_minor`). */
    private function overCap(int $feeMinor, int $rentMinor, int $capBps): bool
    {
        return Money::kobo($feeMinor)->mul(10_000)->greaterThan(Money::kobo($rentMinor)->mul($capBps));
    }

    /** The refusal guard for `draft()` — throws when any fee breaks the pack. */
    private function assertFeesWithinPack(StateRulePack $pack, int $rentMinor, int $agencyMinor, int $legalMinor, int $inspectionMinor, int $advanceMonths, int $cautionMinor = 0): void
    {
        $violations = $this->feeViolations($pack, $rentMinor, $agencyMinor, $legalMinor, $inspectionMinor, $advanceMonths, $cautionMinor);
        if ($violations !== []) {
            throw LettingRefusedException::overCap($violations);
        }
    }

    /**
     * @param  list<array{code: string, message: string}>  $violations
     * @return array<string, mixed>
     */
    private function payloadFor(Listing $listing, int $rent, int $agency, int $legal, ?int $tenantId, ?int $agentId, string $ref, int $inspection): array
    {
        $item = Money::kobo($rent)->add(Money::kobo($legal))->add(Money::kobo((int) $listing->caution_minor));

        $payoutAccounts = [];
        foreach ($this->payees((int) $listing->owner_user_id, $agentId) as $role => $userId) {
            $payoutAccounts[$role] = $this->payouts->fingerprintFor($userId);
        }

        return [
            'item' => ['description' => "Rent hold {$ref} — {$listing->title}", 'amount_minor' => $item->minor()],
            'carrier_fee_minor' => $agency,
            'return_fee_minor' => $agency,
            'fee_bps' => 0,
            'locations' => [
                'origin' => "{$listing->street_address}, {$listing->city}",
                'destination' => "{$listing->street_address}, {$listing->city}",
            ],
            'parties' => array_filter([
                'seller' => 'user:'.$listing->owner_user_id,
                'carrier' => $agentId === null ? null : 'user:'.$agentId,
                'approver' => $tenantId === null ? null : 'user:'.$tenantId,
                'buyer' => $tenantId === null ? null : 'user:'.$tenantId,
            ], fn ($r) => $r !== null),
            'payout_accounts' => $payoutAccounts,
            'extras' => [
                'letting_ref' => $ref,
                'state' => (string) $listing->state,
                'inspection_minor' => $inspection,
                'caution_minor' => (int) $listing->caution_minor,
            ] + ($tenantId === null ? ['awaiting_tenant' => true] : []),
        ];
    }

    /**
     * Who carries the letting: the agent the caller names, else the listing's agent, else the landlord's default linked
     * agent (the first one they accepted). An agency fee with no agent is refused now, because nobody could ever confirm
     * the keys on site or be paid, so the deed could never be released.
     */
    private function agentFor(Listing $listing, ?int $named, int $agencyMinor): ?int
    {
        $agentId = $named ?? ($listing->agent_user_id !== null ? (int) $listing->agent_user_id : null)
            ?? app(CarrierLinks::class)->defaultFor((int) $listing->owner_user_id);

        if ($agentId === null && $agencyMinor > 0) {
            throw new LettingRefusedException('no_agent', [[
                'code' => 'no_agent',
                'message' => 'Link your letting agent first (Settings, Your letting agent), or set the agency fee to ₦0.',
            ]]);
        }

        // A caretaker is never paid a fee, whoever drafted: the payout plan would otherwise pay them the agency fee.
        app(CarrierKinds::class)->assertPayable((int) $listing->owner_user_id, $agentId, $agencyMinor);

        return $agentId;
    }

    /** @return array<string, int> the payee roles and the user each one pays. */
    private function payees(int $landlordId, ?int $agentId): array
    {
        return $agentId === null
            ? ['seller' => $landlordId]
            : ['seller' => $landlordId, 'carrier' => $agentId];
    }

    private function addParties(Draft $draft, WkUser $actor, Listing $listing, int $tenantId, ?int $agentId): void
    {
        $this->parties->add($draft, 'proposer', $actor);
        $this->parties->add($draft, 'seller', WkUser::query()->findOrFail((int) $listing->owner_user_id));
        $this->parties->add($draft, 'approver', WkUser::query()->findOrFail($tenantId));
        $this->parties->add($draft, 'buyer', WkUser::query()->findOrFail($tenantId));
        if ($agentId !== null) {
            $this->parties->add($draft, 'carrier', WkUser::query()->findOrFail($agentId));
        }
    }
}
