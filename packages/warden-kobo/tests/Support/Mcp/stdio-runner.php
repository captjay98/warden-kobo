<?php

declare(strict_types=1);

// Boots the package like an app would and runs `warden:mcp --workspace=<id>` on this process's stdin and stdout.

use Orchestra\Testbench\Foundation\Application;
use WardenKobo\WardenKoboServiceProvider;

require __DIR__.'/../../bootstrap.php';

$app = Application::create(options: ['extra' => ['providers' => [\Laravel\Mcp\Server\McpServiceProvider::class, WardenKoboServiceProvider::class]]]);
(new WardenKobo\Tests\Support\Mcp\WorkbenchServiceProvider($app))->register();
Illuminate\Support\Facades\DB::purge();

exit($app->make(Illuminate\Contracts\Console\Kernel::class)->call('warden:mcp', ['--workspace' => (int) ($argv[1] ?? 0)]));
