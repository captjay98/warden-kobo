<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Tools;

use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Mcp\Input\Field;
use WardenKobo\Models\DealRecord;
use WardenKobo\Models\DraftRecord;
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
        $draft = DraftRecord::query()->where('ref', $input['ref'])->first();
        if ($draft === null || (int) $draft->workspace_id !== $context->workspaceId) {
            return ToolResult::error('Not found.');
        }
        $deal = DealRecord::query()->where('draft_id', $draft->id)->first();
        if ($deal === null) {
            return ToolResult::ok(['ok' => true, 'note' => 'No money has moved for this draft.', 'checks' => []]);
        }

        return ToolResult::ok(LedgerVerifier::verify($context->workspaceId, (int) $deal->id));
    }
}
