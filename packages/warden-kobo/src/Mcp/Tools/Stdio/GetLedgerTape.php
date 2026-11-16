<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools\Stdio;

use Illuminate\Support\Facades\DB;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Tools\ReadTool;
use WardenKobo\Mcp\Tools\ToolResult;
use WardenKobo\Queries\LedgerTapeQuery;

/** `get_ledger_tape` on the read-only stdio server (9.2, 9B.11): every ledger entry of a deal, in kobo. */
final class GetLedgerTape extends ReadTool
{
    protected string $name = 'get_ledger_tape';

    protected string $description = 'Every ledger entry of a deal by its reference, oldest first, in kobo.';

    public function fields(): array
    {
        return ['ref' => Field::ref('The deal reference.')];
    }

    protected function run(ToolContext $context, array $input): ToolResult
    {
        $draftId = DB::table('warden_drafts')->where('workspace_id', $context->workspaceId)->where('ref', $input['ref'])->value('id');
        $dealId = $draftId === null ? null : DB::table('escrow_deals')->where('workspace_id', $context->workspaceId)->where('draft_id', $draftId)->value('id');
        if ($draftId === null) {
            return ToolResult::error('Not found.');
        }

        return ToolResult::ok(['ref' => $input['ref'], 'rows' => $dealId === null ? [] : LedgerTapeQuery::forDeal($context->workspaceId, (int) $dealId)]);
    }
}
