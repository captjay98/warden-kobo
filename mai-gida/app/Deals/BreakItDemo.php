<?php

declare(strict_types=1);

namespace App\Deals;

use App\Models\Listing;
use App\Services\Lettings\LettingService;
use App\Services\Listings\ListingService;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyVerificationService;
use Illuminate\Support\Facades\Hash;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/**
 * What Break It uses in MaiGida: a fresh Barnawa GRA letting, ₦1,200,000 rent + ₦120,000 agency fee = a ₦1,320,000 hold,
 * funded through the real letting path (landlord locked, deed signed, tenant funds through PartyGate). The judge holds
 * every role in their own sandbox (R22.9), so the judge funds it as the tenant.
 */
final class BreakItDemo implements BreakItAdapter
{
    public const RENT_MINOR = 120_000_000;

    public const AGENCY_FEE_MINOR = 12_000_000;

    public function __construct(
        private readonly Engine $engine,
        private readonly ListingService $listings,
        private readonly LettingService $lettings,
        private readonly BankIdentityService $identity,
        private readonly PropertyVerificationService $verification,
        private readonly PayoutAccountStore $payouts,
    ) {}

    public function fundedDemoDeal(): array
    {
        $workspaceId = $this->engine->workspaceId();
        $judge = auth()->user() ?? WkUser::query()->where('workspace_id', $workspaceId)->whereIn('kind', ['judge', 'owner'])->orderBy('id')->first();
        abort_unless($judge instanceof WkUser, 404);

        [$landlord, $agent, $tenant] = $this->cast($workspaceId);
        $listing = $this->listing($landlord, $agent);

        $this->identity->verifyAndRecord($workspaceId, (int) $landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello');
        // A fresh meter number per vault, so the double-letting guard never confuses two demo vaults.
        $this->verification->verifyMeter($workspaceId, (int) $landlord->id, 'kaduna-electric', (string) random_int(100_000_000_000, 999_999_999_999));

        $letting = $this->lettings->draft($landlord, $listing, [
            'tenant_id' => (int) $tenant->id, 'agent_id' => (int) $agent->id,
            'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31',
        ]);
        $this->lettings->approveDeed($landlord, $letting);
        // The judge holds every role in their own sandbox (R22.9), so the judge funds the deed the sample tenant is named on.
        $deal = $this->lettings->fund($judge, $letting);

        return ['draft' => $this->lettings->openDraft($letting), 'deal' => $deal->id];
    }

    public function swapPayeeAccount(Draft $draft): void
    {
        $landlord = WkUser::query()->findOrFail((int) substr((string) $draft->payload['parties']['seller'], strlen('user:')));
        // A mistake or an attacker replaces the landlord's stored account; the fingerprint no longer matches the approved deed.
        $this->payouts->save($landlord, 'zenith', '9999999999');
    }

    public function newDraftUrl(): string
    {
        return '/app/';
    }

    public function feeLine(): array
    {
        return ['field' => 'carrier_fee_minor', 'label' => 'agency fee'];
    }

    public function approverLabel(): string
    {
        return strtolower((string) config('roles.approver.label'));
    }

    public function vaultLine(): string
    {
        return sprintf(
            'The vault holds a %s rent deposit and a %s agency fee.',
            NairaFormatter::forRole(Money::kobo(self::RENT_MINOR)->minor()),
            NairaFormatter::forRole(Money::kobo(self::AGENCY_FEE_MINOR)->minor()),
        );
    }

    /** @return array{0: WkUser, 1: WkUser, 2: WkUser} the sandbox landlord, agent and tenant, made once per judge workspace. */
    private function cast(int $workspaceId): array
    {
        $landlord = $this->member($workspaceId, 'Sample Landlord', '01');
        $agent = $this->member($workspaceId, 'Sample Agent', '02');
        $tenant = $this->member($workspaceId, 'Sample Tenant', '03');
        $this->payouts->save($landlord, 'gtbank', '0123456789');
        $this->payouts->save($agent, 'uba', '0987654321');

        $links = app(CarrierLinks::class);
        if (! $links->isLinked((int) $landlord->id, (int) $agent->id)) {
            $inviteId = $links->invite($landlord, PhoneNumber::parse((string) $agent->phone));
            app(Invites::class)->acceptCarrier($agent, $inviteId);
        }

        return [$landlord, $agent, $tenant];
    }

    private function member(int $workspaceId, string $name, string $slot): WkUser
    {
        $phone = '+2349'.str_pad((string) $workspaceId, 7, '0', STR_PAD_LEFT).$slot;
        $found = WkUser::query()->where('workspace_id', $workspaceId)->where('phone', $phone)->first();
        if ($found instanceof WkUser) {
            return $found;
        }

        return WkUser::forceCreate([
            'name' => $name, 'password' => Hash::make(bin2hex(random_bytes(16))), 'kind' => 'member',
            'phone' => $phone, 'phone_verified_at' => now(), 'workspace_id' => $workspaceId,
        ]);
    }

    private function listing(WkUser $landlord, WkUser $agent): Listing
    {
        return $this->listings->create($landlord, [
            'title' => '2-bed flat, Barnawa GRA', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA',
            'street_address' => '12 Kachia Road', 'unit_label' => 'Flat B', 'bedrooms' => 2,
            'rent_minor' => self::RENT_MINOR, 'agency_fee_minor' => self::AGENCY_FEE_MINOR, 'legal_fee_minor' => 0, 'caution_minor' => 0,
            'agent_user_id' => (int) $agent->id,
        ]);
    }
}
