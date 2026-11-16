<?php

declare(strict_types=1);

namespace WardenKobo\Http\Controllers;

use Illuminate\Http\Response;

/** The package's two small browser scripts. A controller, not a route closure: `route:cache` would freeze a closure's paths to the build machine. */
final class ScriptController
{
    public function codes(): Response
    {
        return $this->script('wk-codes.js');
    }

    public function token(): Response
    {
        return $this->script('wk-token.js');
    }

    private function script(string $file): Response
    {
        return response((string) file_get_contents(dirname(__DIR__, 3).'/resources/js/'.$file), 200, ['Content-Type' => 'application/javascript', 'Cache-Control' => 'public, max-age=300']);
    }
}
