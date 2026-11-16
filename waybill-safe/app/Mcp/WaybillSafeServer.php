<?php

declare(strict_types=1);

namespace App\Mcp;

use App\Mcp\Resources\VendorProfileResource;
use App\Mcp\Tools\CancelDealLink;
use App\Mcp\Tools\DraftDealLink;
use App\Mcp\Tools\ExplainDeal;
use App\Mcp\Tools\GetDealStatus;
use App\Mcp\Tools\ListMyDeals;
use App\Mcp\Tools\ListParks;
use App\Mcp\Tools\QuoteDeal;
use App\Mcp\Tools\ShareMessageTool;
use WardenKobo\Mcp\Resources\DealRulesResource;
use WardenKobo\Mcp\Servers\GuardedServer;
use WardenKobo\Mcp\Tools\VerifyLedger;

/** The vendor's AI door (design 19.11): it can quote, draft, share and cancel open drafts. Only the buyer approves; only Warden pays. */
final class WaybillSafeServer extends GuardedServer
{
    public const ABILITY = 'mcp:waybill-safe';

    public const REVIEWED_TOOLS = [
        'list_parks', 'quote_deal', 'draft_deal_link', 'share_message', 'cancel_deal_link',
        'explain_deal', 'get_deal_status', 'list_my_deals', 'verify_ledger',
    ];

    protected string $name = 'waybill-safe';

    protected string $version = '0.1.0';

    protected string $instructions = 'Your AI can draft. Only you can approve. Only Warden can pay. Quote a deal, draft the link, send it to the buyer in your chat. The buyer approves; the sandbox moves no real money.';

    protected array $tools = [
        ListParks::class, QuoteDeal::class, DraftDealLink::class, ShareMessageTool::class, CancelDealLink::class,
        ExplainDeal::class, GetDealStatus::class, ListMyDeals::class, VerifyLedger::class,
    ];

    protected function boot(): void
    {
        $this->resources = [
            new VendorProfileResource(),
            new DealRulesResource(null, (array) config('escrow.sample'), 'waybillsafe://deal-rules'),
        ];
    }
}
