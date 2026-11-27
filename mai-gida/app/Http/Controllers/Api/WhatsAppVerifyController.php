<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

/** The one-time GET Meta makes when the webhook URL is saved: echo `hub.challenge` only when the verify token matches. */
final class WhatsAppVerifyController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $token = (string) config('mai-gida.whatsapp.verify_token');
        $given = (string) $request->query('hub_verify_token', $request->query('hub.verify_token', ''));
        $mode = $request->query('hub_mode', $request->query('hub.mode'));
        abort_unless($token !== '' && $mode === 'subscribe' && hash_equals($token, $given), 403);

        return response((string) $request->query('hub_challenge', $request->query('hub.challenge', '')), 200, ['Content-Type' => 'text/plain']);
    }
}
