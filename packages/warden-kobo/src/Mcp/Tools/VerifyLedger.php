<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools;

use Illuminate\Support\Facades\DB;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Queries\DraftLookup;
use WardenKobo\Queries\LedgerVerifier;

/**
 * The shared `verify_ledger` tool (design 19.8): takes a draft ref, resolves it inside the caller's workspace (the global
 * scope), and returns the verifier's report. Another workspace's ref and an unknown ref get the same "Not found."
 */
final class VerifyLedger extends ReadTool
{
    protected string $name = 'verify_ledger';

    protected string $description = 'Recompute the ledger of a deal from its entries and check it against the hold. Read-only.';

    public function fields(): array
    {
        return ['ref' => Field::ref('The deal or order reference.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        // DraftLookup applies the workspace and, for a member's token, the proposer rule (R29.2); an unknown ref and another's are the same answer.
        $found = DraftLookup::byRef($context->workspaceId, (string) $input['ref'], $context->member());
        if ($found === null) {
            return ToolResult::error('Not found.');
        }
        $dealId = DB::table('escrow_deals')->where('workspace_id', $context->workspaceId)->where('draft_id', $found->id)->value('id');
        if ($dealId === null) {
            return ToolResult::ok(['ok' => true, 'note' => 'No money has moved for this draft.', 'checks' => []]);
        }

        return ToolResult::ok(LedgerVerifier::verify($context->workspaceId, (int) $dealId));
    }
}
