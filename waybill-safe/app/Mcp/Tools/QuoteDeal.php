<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Deals\DealDrafting;
use App\Mcp\Tools\Concerns\DealTerms;
use InvalidArgumentException;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;

/** `quote_deal`: what the buyer pays and what the vendor receives. Creates nothing. */
final class QuoteDeal extends ReadTool
{
    use DealTerms;

    protected string $name = 'quote_deal';

    protected string $description = 'Work out what the buyer pays and what the vendor receives for a price and a driver fee. Creates nothing.';

    public function fields(): array
    {
        return $this->termFields();
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        try {
            $quote = app(DealDrafting::class)->quote($this->dealInput($input) + ['origin' => 'jibowu', 'destination' => 'kawo']);
        } catch (InvalidArgumentException $e) {
            return ToolResult::error($e->getMessage());
        }

        return ToolResult::ok($this->money($quote));
    }
}
