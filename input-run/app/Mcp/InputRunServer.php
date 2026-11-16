<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Mcp\Prompts\BuyInputs;
use App\Mcp\Resources\CatalogResource;
use App\Mcp\Resources\FarmProfileResource;
use App\Mcp\Tools\CancelDraft;
use App\Mcp\Tools\CompareOffers;
use App\Mcp\Tools\DraftOrder;
use App\Mcp\Tools\ExplainOrder;
use App\Mcp\Tools\GetOrderStatus;
use App\Mcp\Tools\ListMyOrders;
use App\Mcp\Tools\ReviseOrder;
use App\Mcp\Tools\SearchCatalog;
use WardenKobo\Mcp\Resources\DealRulesResource;
use WardenKobo\Mcp\Servers\GuardedServer;
use WardenKobo\Mcp\Tools\VerifyLedger;

/** The farmer's AI door (design 19.11): it can search, compare, draft, revise and cancel open orders. Only the farmer approves; only Warden pays. */
final class InputRunServer extends GuardedServer
{
    public const ABILITY = 'mcp:input-run';

    public const REVIEWED_TOOLS = [
        'search_catalog', 'compare_offers', 'draft_order', 'revise_order', 'cancel_draft',
        'explain_order', 'get_order_status', 'list_my_orders', 'verify_ledger',
    ];

    protected string $name = 'input-run';

    protected string $version = '0.1.0';

    protected string $instructions = 'Your AI can draft. Only you can approve. Only Warden can pay. Search the Sample Feed Mill Catalog, compare mills, draft an order and give the farmer the approval link. Your AI cannot approve, even with the link.';

    protected array $tools = [
        SearchCatalog::class, CompareOffers::class, DraftOrder::class, ReviseOrder::class, CancelDraft::class,
        ExplainOrder::class, GetOrderStatus::class, ListMyOrders::class, VerifyLedger::class,
    ];

    protected array $prompts = [BuyInputs::class];

    protected function boot(): void
    {
        $this->resources = [
            new CatalogResource(),
            new FarmProfileResource(),
            new DealRulesResource(null, (array) config('escrow.sample'), 'inputrun://deal-rules'),
        ];
    }
}
