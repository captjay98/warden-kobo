<?php

declare(strict_types=1);

// Review finding (Nov 2026): `php artisan serve` ignores PHP_CLI_SERVER_WORKERS unless --no-reload is passed, so bin/dev ran one
// worker and Break It's hostile agent (which calls the app's own /mcp) timed out on itself. The comment about 8 workers must stay true.

it('bin/dev starts the server with eight workers and --no-reload so the workers are honoured', function () {
    $script = (string) file_get_contents(dirname(__DIR__, 5).'/bin/dev');

    expect($script)->toContain('export PHP_CLI_SERVER_WORKERS=8');
    $serve = collect(explode("\n", $script))->first(fn (string $l) => str_contains($l, 'php artisan serve'));
    expect($serve)->not->toBeNull()->and($serve)->toContain('--no-reload');
});
