<?php

declare(strict_types=1);

namespace App\Deals;

use App\Catalog\CatalogQuery;
use App\Escrow\PayoutAccounts;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/** What Break It uses in InputRun: a fresh 10-bag order from Kano Feed Mill, and a direct write to the mill's payout account. */
final class BreakItDemo implements BreakItAdapter
{
    public function __construct(private readonly OrderDrafting $drafting, private readonly Engine $engine) {}

    public function fundedDemoDeal(): array
    {
        $item = collect(CatalogQuery::search('layer feed'))->firstWhere('mill', 'Kano Feed Mill');
        $draft = $this->drafting->draft([['item_id' => $item['item_id'], 'qty' => 10]], 'standard', DraftOrigin::App, 'Break It demo order')['draft'];
        $deal = $this->engine->warden()->approve($draft, $draft->payloadHash, (string) $draft->payload['parties']['approver']);

        return ['draft' => $draft, 'deal' => $deal->id];
    }

    public function swapPayeeAccount(Draft $draft): void
    {
        PayoutAccounts::store($this->engine->workspaceId(), (string) $draft->payload['parties']['seller'], 'Kuda', '9999999999');
    }
}
