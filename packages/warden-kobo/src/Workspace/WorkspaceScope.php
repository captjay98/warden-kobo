<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** Restricts every workspace-owned model to the current workspace; with none set it matches no rows (R16.1). */
final class WorkspaceScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $id = CurrentWorkspace::id();
        if ($id === null) {
            $builder->whereRaw('1 = 0');

            return;
        }
        $builder->where($model->getTable().'.workspace_id', $id);
    }
}
