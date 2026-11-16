<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use Illuminate\Support\Facades\DB;

/**
 * Judge-mode drawers and the console answer "not found" to a member and inside the live workspace (R26.9). Livewire runs
 * boot() on every request, so an action posted straight to the update endpoint is refused too.
 */
trait RequiresJudgeMode
{
    public function boot(): void
    {
        $user = auth()->user();
        $id = CurrentWorkspace::id();
        $live = $id !== null && DB::table('workspaces')->where('id', $id)->value('kind') === 'live';
        if ($live || ($user !== null && ($user->kind ?? null) === 'member')) {
            abort(404);
        }
    }
}
