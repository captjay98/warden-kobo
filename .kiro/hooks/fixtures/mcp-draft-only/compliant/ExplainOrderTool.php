<?php
// @target waybill-safe/app/Mcp/Tools/ExplainOrderTool.php
namespace App\Mcp\Tools;

use WardenKobo\Queries\DealStatusQuery;
use WardenKobo\Words\OutcomeExplainer;

final class ExplainOrderTool
{
    public function __construct(
        private readonly DealStatusQuery $status,
        private readonly OutcomeExplainer $explainer,
    ) {
    }

    public function handle(string $orderRef): array
    {
        return ['text' => $this->explainer->forSeller($this->status->find($orderRef))];
    }
}
