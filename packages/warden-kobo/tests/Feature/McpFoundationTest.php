<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;

// 9B.1 (R2.4, R20.3, R20.13): MCP dependencies are exact, tokens have a table, cookie auth is off, both apps have routes/ai.php.

uses(DatabaseMigrations::class);

it('pins laravel/mcp, laravel/sanctum and nikic/php-parser exactly', function () {
    $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);

    foreach (['laravel/mcp' => $composer['require'], 'laravel/sanctum' => $composer['require'], 'nikic/php-parser' => $composer['require-dev']] as $name => $set) {
        expect($set[$name] ?? null)->toMatch('/^\d+\.\d+\.\d+$/', "{$name} must be an exact version");
    }
});

it('creates the personal_access_tokens table', function () {
    expect(Schema::hasTable('personal_access_tokens'))->toBeTrue()
        ->and(Schema::hasColumns('personal_access_tokens', ['tokenable_id', 'token', 'abilities', 'expires_at']))->toBeTrue();
});

it('leaves sanctum.stateful empty so a cookie alone never authenticates an MCP call', function () {
    expect(config('sanctum.stateful'))->toBe([]);
});

it('gives both apps a routes/ai.php that the MCP servers are registered in', function (string $app) {
    expect(is_file(dirname(__DIR__, 4).'/'.$app.'/routes/ai.php'))->toBeTrue();
})->with(['waybill-safe', 'input-run']);
