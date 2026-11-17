<?php
// @target input-run/app/Mcp/Tools/ListVisibleDealsTool.php
namespace App\Mcp\Tools;

use WardenKobo\Parties\VisibleDeals;

final class ListVisibleDealsTool
{
    public function __construct(private readonly VisibleDeals $deals)
    {
    }

    public function handle(): array
    {
        return $this->deals->refs();
    }
}
