<?php

declare(strict_types=1);

namespace WardenKobo\Ops\Http\Controllers;

use Illuminate\Http\Response;

/** The panel's stylesheet, served by the package so an app needs no publish step. A controller, so route:cache is safe. */
final class AssetsController
{
    public function css(): Response
    {
        return response((string) file_get_contents(dirname(__DIR__, 4).'/resources/css/wk-ops.css'), 200, ['Content-Type' => 'text/css', 'Cache-Control' => 'public, max-age=300']);
    }
}
