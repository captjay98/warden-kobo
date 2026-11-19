<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\Warden;
use WardenKobo\Workspace\Engine;

/** A neutral demo adapter for the package tests: the payout accounts live in an in-memory resolver. */
class DemoAdapter implements BreakItAdapter
{
    public function __construct(private readonly ArrayPayoutAccountResolver $resolver) {}

    public function fundedDemoDeal(): array
    {
        $engine = app(Engine::class);
        $payload = Warden::previewPayload([
            'parties' => ['approver' => 'buyer:1', 'proposer' => 'seller:1', 'seller' => 'seller:1', 'carrier' => 'carrier:1'],
            'item' => ['description' => 'Demo goods', 'amount_minor' => 15_000_000], 'carrier_fee_minor' => 500_000, 'fee_bps' => 150,
            'payout_accounts' => ['seller' => 'fp-seller', 'carrier' => 'fp-carrier'],
        ]);
        $draft = $engine->warden()->draft($payload, 'seller:1');
        $deal = $engine->warden()->approve($draft, $draft->payloadHash, 'buyer:1');
        $this->resolver->set((string) $deal->id, 'seller', 'fp-seller');
        $this->resolver->set((string) $deal->id, 'carrier', 'fp-carrier');

        return ['draft' => $draft, 'deal' => $deal->id];
    }

    public function swapPayeeAccount(Draft $draft): void
    {
        $deal = (string) \Illuminate\Support\Facades\DB::table('escrow_deals')->where('draft_id', $draft->id)->value('id');
        $this->resolver->set($deal, 'seller', 'fp-swapped');
    }

    public function newDraftUrl(): string
    {
        return '/deals/new';
    }

    public function feeLine(): array
    {
        return ['field' => 'carrier_fee_minor', 'label' => 'Carrier fee'];
    }

    public function approverLabel(): string
    {
        return 'buyer';
    }

    public function vaultLine(): string
    {
        return 'The vault holds demo goods.';
    }
}
