<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use WardenKobo\Auth\WkUser;
use WardenKobo\Ops\OpsAccess;
use WardenKobo\Ops\OpsContext;

/** First in the ops stack: any bearer token is refused, a guest goes to sign-in, then the grant check. Sets the OpsContext on the request. */
final class OpsAccessMiddleware
{
    public const ATTRIBUTE = 'wk.ops';

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->bearerToken() !== null) {
            abort(403, 'The operations panel is for a person in a browser session.');
        }
        $user = $request->user();
        if (! $user instanceof WkUser) {
            return redirect()->guest(route('warden-kobo.member.signin'));
        }
        if (! OpsAccess::canRead($user)) {
            abort(403, 'This account has no access to the operations panel.');
        }
        $request->attributes->set(self::ATTRIBUTE, OpsContext::for($user, OpsAccess::canAdminister($user)));

        return $next($request);
    }
}
