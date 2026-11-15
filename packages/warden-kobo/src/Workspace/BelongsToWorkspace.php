<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

/** Put on every Eloquent model whose table has a workspace_id. */
trait BelongsToWorkspace
{
    public static function bootBelongsToWorkspace(): void
    {
        static::addGlobalScope(new WorkspaceScope());
        static::creating(function ($model): void {
            if ($model->workspace_id === null && CurrentWorkspace::id() !== null) {
                $model->workspace_id = CurrentWorkspace::id();
            }
        });
    }
}
