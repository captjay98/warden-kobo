<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Mcp\Http\Refusal;
use WardenKobo\Workspace\CurrentWorkspace;

/**
 * Stage 6 (design 19.6): the workspace comes from the token's user and nothing else, so the global WorkspaceScope applies
 * to every query a tool makes and a ref in another workspace is simply not found (R16.1).
 */
final class WorkspaceFromToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspaceId = $request->user()?->workspace_id;
        if ($workspaceId === null) {
            return Refusal::respond($request, 'workspace', 403, 'This token belongs to no workspace.');
        }
        // A token works only in the kind of workspace its owner belongs to: members in `live`, judges in their sandbox, the owner in
        // the owner workspace (R29.2). A row that breaks this is refused rather than served.
        $kind = DB::table('workspaces')->where('id', $workspaceId)->value('kind');
        $userKind = (string) ($request->user()->kind ?? '');
        if (($userKind === 'member') !== ($kind === 'live') || ($userKind === 'judge' && $kind !== 'judge')) {
            return Refusal::respond($request, 'workspace', 403, 'This token cannot be used in this workspace.');
        }
        CurrentWorkspace::set((int) $workspaceId);

        try {
            return $next($request);
        } finally {
            CurrentWorkspace::clear();
        }
    }
}
