<?php

declare(strict_types=1);

namespace WardenKobo\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use WardenKobo\WardenKoboServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [\Livewire\LivewireServiceProvider::class, \Laravel\Sanctum\SanctumServiceProvider::class, \Laravel\Mcp\Server\McpServiceProvider::class, WardenKoboServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'pgsql');
        $app['config']->set('auth.providers.users.model', \WardenKobo\Auth\WkUser::class);
        $app['config']->set('cache.default', 'array'); // rate limiters in tests; there is no cache table
        $app['config']->set('database.connections.pgsql', [
            'driver' => 'pgsql',
            'host' => getenv('DB_HOST') ?: '127.0.0.1',
            'port' => getenv('DB_PORT') ?: '5432',
            'database' => getenv('DB_DATABASE') ?: 'wk_package_test',
            'username' => getenv('DB_USERNAME') ?: 'postgres',
            'password' => getenv('DB_PASSWORD') ?: 'postgres',
            'charset' => 'utf8',
            'prefix' => '',
            'search_path' => 'public',
            'sslmode' => 'prefer',
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $dir = dirname(__DIR__).'/database/migrations';

        if (is_dir($dir)) {
            $this->loadMigrationsFrom($dir);
        }
    }
}
