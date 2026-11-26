<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\StateRulePack;
use App\Services\Quotes\QuoteCheckService;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/** `check_rent_quote`: reads an agent's quote against the state's rules and says which fees are over the cap. Creates no draft. */
final class CheckRentQuote extends ReadTool
{
    protected string $name = 'check_rent_quote';

    protected string $description = 'Check a pasted rent quote against a state\'s rules. Returns the fees that break them and what they add up to. Creates nothing.';

    public function fields(): array
    {
        return [
            'raw_text' => Field::text('The agent\'s quote, pasted as written (English or Pidgin).', 1200),
            'jurisdiction' => Field::enum('The state rule pack to check against.', $this->packs()),
        ];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $member = $context->member();
        if ($member === null) {
            return ToolResult::error('Sign in as a member to check a quote.');
        }

        $audit = app(QuoteCheckService::class)->checkApi($member, (string) $input['raw_text'], (string) $input['jurisdiction']);

        return ToolResult::ok([
            'verdict' => $audit['verdict'],
            'violations' => $audit['violations'],
            'blocked_fees_naira' => NairaFormatter::format(Money::kobo($audit['blocked_fees_minor'])),
        ]);
    }

    /** @return list<string> */
    private function packs(): array
    {
        $keys = StateRulePack::query()->orderBy('state')->pluck('state')->all();

        return $keys === [] ? ['KD', 'FC', 'LA', 'NG_DEFAULT'] : array_values(array_map('strval', $keys));
    }
}
