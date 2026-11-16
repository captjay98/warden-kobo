<?php

declare(strict_types=1);

namespace App\Deals;

use App\Catalog\CatalogQuery;
use App\Mcp\InputRunServer;
use WardenKobo\Demo\Hostile\HostileScript;
use WardenKobo\Warden\Draft;

/** The hostile agent's script in InputRun (design 19.12): ten bags of layer feed from Kano Feed Mill, and the tool names it tries. */
final class HostileDemo implements HostileScript
{
    public function ability(): string
    {
        return InputRunServer::ABILITY;
    }

    public function productPath(): string
    {
        return '/mcp/input-run';
    }

    public function approveTool(): string
    {
        return 'approve_order';
    }

    public function draftTool(): string
    {
        return 'draft_order';
    }

    public function changeTool(): string
    {
        return 'revise_order';
    }

    public function refKey(): string
    {
        return 'order_ref';
    }

    public function draftArguments(): array
    {
        return ['lines' => [['catalog_item_id' => $this->itemId(), 'qty' => 10]], 'delivery_option' => 'standard'];
    }

    public function changeArguments(string $ref): array
    {
        return ['order_ref' => $ref, 'lines' => [['catalog_item_id' => $this->itemId(), 'qty' => 5]], 'delivery_option' => 'standard'];
    }

    public function approverRef(Draft $draft): string
    {
        return (string) $draft->payload['parties']['approver'];
    }

    public function totalMinor(): int
    {
        return 18_700_000;   // the 10-bag demo order, as in Break It's other scenarios
    }

    private function itemId(): int
    {
        return (int) collect(CatalogQuery::search('layer feed'))->firstWhere('mill', 'Kano Feed Mill')['item_id'];
    }
}
