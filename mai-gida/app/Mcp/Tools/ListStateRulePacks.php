<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Models\StateRulePack;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;

/** `list_state_rule_packs`: every state's fee rules with their legal status and where each comes from. */
final class ListStateRulePacks extends ReadTool
{
    protected string $name = 'list_state_rule_packs';

    protected string $description = 'The state rent rules MaiGida checks: fee caps, what is refused, and whether each rule is law, proposed or a platform rule.';

    public function fields(): array
    {
        return [];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $packs = [];
        foreach (StateRulePack::query()->orderBy('state')->get() as $pack) {
            $packs[] = [
                'state' => (string) $pack->state,
                'name' => (string) $pack->name,
                'agency_cap_percent' => $pack->capPercent((int) $pack->agency_cap_bps),
                'legal_cap_percent' => $pack->capPercent($pack->legal_cap_bps === null ? null : (int) $pack->legal_cap_bps),
                'refuses_inspection_fee' => (bool) $pack->refuse_inspection_fee,
                'refuses_caution_deposit' => (bool) $pack->refuse_caution_deposit,
                'legal_status' => $pack->legal_status->value,
                'citation' => $pack->citation_text,
                'footnote' => $pack->footnote_text,
            ];
        }

        return ToolResult::ok(['packs' => $packs]);
    }
}
