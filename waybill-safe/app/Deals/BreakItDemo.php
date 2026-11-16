<?php

declare(strict_types=1);

namespace App\Deals;

use App\Escrow\PayoutAccounts;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/** What Break It uses in WaybillSafe: a fresh ₦150,000 + ₦5,000 deal, and a direct write to the vendor's payout account. */
final class BreakItDemo implements BreakItAdapter
{
    public function __construct(private readonly DealDrafting $drafting, private readonly Engine $engine) {}

    public function fundedDemoDeal(): array
    {
        $draft = $this->drafting->draft(['item' => 'Break It demo parcel', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], DraftOrigin::App);
        // The judge holds every role in their own sandbox, so the gate lets them approve as the buyer (R22.9).
        $judge = auth()->user() ?? WkUser::query()->where('workspace_id', $this->engine->workspaceId())->whereIn('kind', ['judge', 'owner'])->orderBy('id')->first();
        abort_unless($judge instanceof WkUser, 404);
        $deal = app(PartyGate::class)->approve($judge, $draft, $draft->payloadHash);

        return ['draft' => $draft, 'deal' => $deal->id];
    }

    public function swapPayeeAccount(Draft $draft): void
    {
        PayoutAccounts::store($this->engine->workspaceId(), (string) $draft->payload['parties']['seller'], 'Test Bank', '9999999999');
    }
}
