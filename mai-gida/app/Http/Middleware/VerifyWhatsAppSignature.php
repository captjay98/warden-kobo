<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The WhatsApp Cloud API signs every delivery with `X-Hub-Signature-256: sha256=<hmac of the raw body>` using the app
 * secret. With a secret configured an unsigned or wrongly signed call is refused. Without one, the sandbox simulator is
 * allowed outside production only, so a production deploy that forgot the secret fails closed instead of open.
 */
final class VerifyWhatsAppSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('mai-gida.whatsapp.app_secret', '');

        if ($secret === '') {
            abort_if(app()->environment('production'), 403, 'The WhatsApp webhook is not configured.');

            return $next($request);
        }

        $given = (string) $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);
        abort_unless($given !== '' && hash_equals($expected, $given), 403, 'The signature does not match.');

        return $next($request);
    }
}
