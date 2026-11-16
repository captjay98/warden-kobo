<?php

declare(strict_types=1);

namespace WardenKobo\Parties;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Workspace\CurrentWorkspace;

/**
 * Narrows DraftRecord and DealRecord to what the signed-in member may see (design 20.4), so a forgotten check returns
 * "not found" and not someone else's deal. A member sees only own deals. In the live workspace with nobody signed in the scope
 * fails closed. Judge and owner users, and the judge sandboxes with no user, keep only the workspace scope.
 */
final class PartyScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = auth()->user();
        $expr = $model->getTable() === 'escrow_deals' ? 'escrow_deals.draft_id' : $model->getTable().'.id';

        if ($user instanceof WkUser && $user->kind === 'member') {
            VisibleDeals::constrain($builder, $user, $expr);

            return;
        }
        if ($user === null && $this->currentWorkspaceIsLive()) {
            $builder->whereRaw('1 = 0');
        }
    }

    private function currentWorkspaceIsLive(): bool
    {
        $id = CurrentWorkspace::id();

        return $id !== null && DB::table('workspaces')->where('id', $id)->value('kind') === 'live';
    }
}
