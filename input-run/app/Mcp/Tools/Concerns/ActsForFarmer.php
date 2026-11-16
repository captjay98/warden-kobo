<?php

declare(strict_types=1);

namespace App\Mcp\Tools\Concerns;

use App\Deals\OrderDrafting;
use WardenKobo\Auth\WkUser;
use WardenKobo\Mcp\Context\ToolContext;
use WardenKobo\Models\DraftRecord;
use WardenKobo\Parties\VisibleDeals;

/**
 * In the live workspace the buying agent works for one signed-in farmer: the order carries them, and a tool sees only the orders
 * they are a party to (R22.3). In a judge's sandbox there is no farmer and the whole workspace is the judge's own.
 */
trait ActsForFarmer
{
    protected function farmer(ToolContext $context): ?WkUser
    {
        return $context->userId === null ? null : OrderDrafting::member(WkUser::query()->find($context->userId));
    }

    /** @return list<string>|null the order refs this caller may see, or null for no limit */
    protected function visibleRefs(ToolContext $context): ?array
    {
        $farmer = $this->farmer($context);
        if ($farmer === null) {
            return null;
        }
        $query = DraftRecord::withoutGlobalScopes()->where('workspace_id', $context->workspaceId);

        return VisibleDeals::constrain($query, $farmer, 'warden_drafts.id')->pluck('ref')->map(fn ($r): string => (string) $r)->all();
    }

    protected function mayOpen(ToolContext $context, string $ref): bool
    {
        $refs = $this->visibleRefs($context);

        return $refs === null || in_array($ref, $refs, true);
    }
}
