<?php

declare(strict_types=1);

namespace WardenKobo\Workspace;

use Illuminate\Support\Facades\DB;

/**
 * "Connect your own AI" and the AI activity feed (R29, design 20.12): open to a signed-in member in the live workspace (their
 * own data only) and to a judge or owner in a sandbox, as before. A judge inside the live workspace, or a member anywhere
 * else, gets "not found". The rest of Judge mode (console, Time Machine, Break It) keeps RequiresJudgeMode.
 */
trait RequiresOwnAiAccess
{
    public function boot(): void
    {
        $user = auth()->user();
        abort_if($user === null, 404);
        // The user's own workspace decides, so the answer does not depend on which middleware has set the current one.
        $kind = DB::table('workspaces')->where('id', $user->workspace_id)->value('kind');
        $current = CurrentWorkspace::id();
        $member = ($user->kind ?? null) === 'member';
        abort_unless(($kind === 'live') === $member && ($current === null || (int) $current === (int) $user->workspace_id), 404);
    }
}
