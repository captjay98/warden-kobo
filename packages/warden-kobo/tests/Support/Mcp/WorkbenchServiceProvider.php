<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support\Mcp;

use Illuminate\Support\ServiceProvider;
use Laravel\Mcp\Facades\Mcp;
use WardenKobo\Mcp\Http\Pipeline;

/** Only for `vendor/bin/testbench serve` in the real-HTTP tests: mounts the echo server and points at the test database. */
final class WorkbenchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app['config']->set('database.default', 'pgsql');
        $this->app['config']->set('database.connections.pgsql', [
            'driver' => 'pgsql',
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: '5432',
            'database' => getenv('DB_DATABASE') ?: 'wk_package_test',
            'username' => getenv('DB_USERNAME') ?: 'postgres',
            'password' => getenv('DB_PASSWORD') ?: 'postgres',
            'charset' => 'utf8', 'prefix' => '', 'search_path' => 'public', 'sslmode' => 'prefer',
        ]);
        $this->app['config']->set('auth.providers.users.model', \WardenKobo\Auth\WkUser::class);
        $this->app['config']->set('cache.default', 'file'); // the rate limiter; the test database has no cache table
        $this->app['config']->set('warden-kobo.judge.access_until', '2099-01-01T00:00:00Z');
    }

    public function boot(): void
    {
        Mcp::web('/mcp/test', EchoServer::class)->middleware(Pipeline::for('mcp:test-agent'));
    }
}
