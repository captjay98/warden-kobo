<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\RoleScreens;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\InviteRefusedException;
use WardenKobo\Invites\Invites;
use WardenKobo\Models\DraftRecord;
use WardenKobo\Workspace\Workspace;

/**
 * The buyer link `/d/{token}` (R23.1 to R23.7, design 20.5). In the live workspace it is claimed by a signed-in, verified member and
 * the claimant is sent to the buyer's screen; a signed-out visitor goes to sign in first; a link that is used, expired or revoked
 * shows a plain refusal with no deal data. In a judge's sandbox the link stays open, as before (R20.24).
 */
final class BuyerLink
{
    public function __construct(private readonly Invites $links)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = (string) $request->route('token');
        $user = $request->user();

        if ($user === null) {
            $draft = DraftRecord::withoutGlobalScopes()->where('token', $token)->first();
            $live = $draft !== null && Workspace::query()->whereKey($draft->workspace_id)->value('kind') === 'live';

            return redirect()->guest(route($live ? 'warden-kobo.member.signin' : 'warden-kobo.judge.login'));
        }
        if (! $user instanceof WkUser || $user->kind !== 'member') {
            return $next($request);
        }

        try {
            $ref = $this->links->claim($user, $token);
        } catch (InviteRefusedException $e) {
            return match ($e->reason) {
                'unverified' => redirect()->guest(route('warden-kobo.member.verify')),
                'unknown' => abort(404),
                'mismatch', 'issuer' => response()->view('links.refused', ['message' => $e->getMessage()], 403),
                default => response()->view('links.refused', ['message' => $e->getMessage()], 410),
            };
        }

        return redirect()->route(RoleScreens::route('buyer', 'drafted'), ['ref' => $ref]);
    }
}
