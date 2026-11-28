<?php

declare(strict_types=1);

namespace App\Services\Listings;

use App\Services\Agents\CarrierKinds;
use App\Enums\ListingSource;
use App\Enums\ListingStatus;
use App\Enums\ListingVerificationStatus;
use App\Models\Listing;
use App\Services\Lettings\LettingLookup;
use App\Services\Lettings\LettingRefusedException;
use App\Services\Quotes\QuoteCheckService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Money\Money;
use WardenKobo\Workspace\Workspace;

/**
 * The Explore-side listing service (MG-R3): 20-sec direct publishing, the two-tier feed and the
 * external bridge ingest. Hold flips live in `ListingHoldService` so the letting flow (M1.4) can
 * call them inside the funded-hold transaction.
 */
final class ListingService
{
    public function __construct(private readonly LettingLookup $lookup) {}

    /**
     * Publish a direct listing in one quick step (MG-R3.2). The Year-1 total is always recomputed
     * server-side from the integer-kobo parts via `Money` — a client-supplied total never lands.
     *
     * @param  array<string, mixed>  $input  validated request fields
     */
    public function create(WkUser $actor, array $input): Listing
    {
        // An agent names the landlord by phone: the landlord owns the listing, the agent is its carrier. The landlord must have
        // linked this agent first, so nobody can list a flat in a stranger's name (R23.9).
        $owner = $actor;
        if (($input['landlord_phone'] ?? null) !== null) {
            $landlord = $this->lookup->linkedLandlord($actor, (string) $input['landlord_phone']);
            if ((int) $landlord->id !== (int) $actor->id) {
                $owner = $landlord;
                $input['agent_user_id'] = (int) $actor->id;
            }
        }

        $rent = (int) $input['rent_minor'];
        $agency = isset($input['agency_fee_bps'])
            ? intdiv(Money::kobo($rent)->mul((int) $input['agency_fee_bps'])->minor(), 10_000)
            : (int) $input['agency_fee_minor'];
        // A caretaker listing carries no fee: refused, never quietly zeroed.
        app(CarrierKinds::class)->assertPayable((int) $owner->id, isset($input['agent_user_id']) ? (int) $input['agent_user_id'] : null, $agency);
        $legal = (int) ($input['legal_fee_minor'] ?? 0);
        $caution = (int) ($input['caution_minor'] ?? 0);
        // A fee over the state's cap is refused here, so Explore never shows a flat that cannot be let (same check and detail as /listings/check).
        $check = app(QuoteCheckService::class)->checkListing($owner, ['state' => (string) $input['state'], 'rent_minor' => $rent, 'agency_fee_minor' => $agency, 'legal_fee_minor' => $legal, 'caution_minor' => $caution]);
        if ($check['violations'] !== []) {
            throw LettingRefusedException::overCap($check['violations']);
        }
        $input['title'] ??= sprintf('%s flat, %s', isset($input['bedrooms']) ? $input['bedrooms'].'-bed' : 'A', $input['city']);

        $total = Money::kobo($rent)->add(Money::kobo($agency))->add(Money::kobo($legal))->add(Money::kobo($caution));

        return Listing::query()->create([
            'workspace_id' => (int) $owner->workspace_id,
            'owner_user_id' => (int) $owner->id,
            'agent_user_id' => isset($input['agent_user_id']) ? (int) $input['agent_user_id'] : null,
            'source' => ListingSource::Direct,
            // A Property Proof attached upfront earns the verified badge; otherwise zero KYC wall (MG-R3.2).
            'verification_status' => ($input['property_verification_id'] ?? null) !== null
                ? ListingVerificationStatus::Verified
                : ListingVerificationStatus::PendingVerification,
            'property_verification_id' => $input['property_verification_id'] ?? null,
            'property_fingerprint' => $input['property_fingerprint'] ?? null,
            'state' => (string) $input['state'],
            'city' => (string) $input['city'],
            'neighborhood' => $input['neighborhood'] ?? null,
            'street_address' => (string) $input['street_address'],
            'unit_label' => $input['unit_label'] ?? null,
            'bedrooms' => $input['bedrooms'] ?? null,
            'title' => (string) $input['title'],
            'rent_minor' => $rent,
            'agency_fee_minor' => $agency,
            'legal_fee_minor' => $legal,
            'caution_minor' => $caution,
            'total_year_one_minor' => $total->minor(),
            'photos_json' => $input['photos_json'] ?? null,
            'status' => ListingStatus::Available,
        ]);
    }

    /**
     * The active two-tier Explore feed (MG-R3.1): verified flats first, then direct
     * pending_verification, then the honest external tier. Held/let/archived listings never show.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Listing>
     */
    public function explore(array $filters): Collection
    {
        $query = Listing::query()
            ->where('status', ListingStatus::Available->value)
            ->orderByRaw("CASE verification_status WHEN 'verified' THEN 0 WHEN 'pending_verification' THEN 1 ELSE 2 END")
            ->orderByDesc('id');

        foreach (['state', 'city'] as $exact) {
            if (isset($filters[$exact]) && $filters[$exact] !== null && $filters[$exact] !== '') {
                $query->where($exact, (string) $filters[$exact]);
            }
        }

        if (isset($filters['bedrooms']) && $filters['bedrooms'] !== null && $filters['bedrooms'] !== '') {
            $query->where('bedrooms', (int) $filters['bedrooms']);
        }

        if (isset($filters['min_total_year_one_minor']) && $filters['min_total_year_one_minor'] !== null) {
            $query->where('total_year_one_minor', '>=', (int) $filters['min_total_year_one_minor']);
        }

        if (isset($filters['max_total_year_one_minor']) && $filters['max_total_year_one_minor'] !== null) {
            $query->where('total_year_one_minor', '<=', (int) $filters['max_total_year_one_minor']);
        }

        if (! empty($filters['verified_only'])) {
            $query->where('verification_status', ListingVerificationStatus::Verified->value);
        }

        return $query->get();
    }

    /** One Explore card by id (design §8) — external/unowned listings resolve too (MG-R3.5). */
    public function find(int $id): Listing
    {
        return Listing::query()->findOrFail($id);
    }

    /**
     * Ingest an external/partner feed (MG-R3.5): idempotent on `source_url`, honestly badged
     * `external_unverified` with source attribution, always status `available` until held.
     *
     * @param  list<ExternalListingDto>  $dtos
     */
    public function syncExternalFeed(array $dtos): int
    {
        $ingested = 0;

        DB::transaction(function () use ($dtos, &$ingested): void {
            foreach ($dtos as $dto) {
                $exists = Listing::query()
                    ->where('source', ListingSource::ExternalFeed->value)
                    ->where('source_url', $dto->sourceUrl)
                    ->exists();
                if ($exists) {
                    continue;
                }

                $total = Money::kobo($dto->rentMinor)
                    ->add(Money::kobo($dto->agencyFeeMinor))
                    ->add(Money::kobo($dto->legalFeeMinor))
                    ->add(Money::kobo($dto->cautionMinor));

                Listing::query()->create([
                    'workspace_id' => $this->liveWorkspaceId(),
                    'owner_user_id' => null,
                    'source' => ListingSource::ExternalFeed,
                    'verification_status' => ListingVerificationStatus::ExternalUnverified,
                    'state' => $dto->state,
                    'city' => $dto->city,
                    'neighborhood' => $dto->neighborhood,
                    'street_address' => $dto->streetAddress ?? (string) $dto->title,
                    'bedrooms' => $dto->bedrooms,
                    'title' => $dto->title,
                    'rent_minor' => $dto->rentMinor,
                    'agency_fee_minor' => $dto->agencyFeeMinor,
                    'legal_fee_minor' => $dto->legalFeeMinor,
                    'caution_minor' => $dto->cautionMinor,
                    'total_year_one_minor' => $total->minor(),
                    'source_name' => $dto->sourceName,
                    'source_url' => $dto->sourceUrl,
                    'status' => ListingStatus::Available,
                ]);
                $ingested++;
            }
        });

        return $ingested;
    }

    private function liveWorkspaceId(): int
    {
        $id = DB::table('workspaces')->where('kind', 'live')->value('id');
        if ($id === null) {
            Workspace::live();
            $id = DB::table('workspaces')->where('kind', 'live')->value('id');
        }

        return (int) $id;
    }
}
