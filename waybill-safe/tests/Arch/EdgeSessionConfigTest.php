<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;
use WardenKobo\Testing\DeployEnvironment;

// EDGE-R4.1, design 4: cookie sessions in the production template, the example env and the e2e config; the cache stays on the database.

$root = dirname(__DIR__, 2);

it('production template sets cookie and encrypt', function () use ($root) {
    $env = Yaml::parseFile($root.'/serverless.yml')['provider']['environment'];
    $example = (string) file_get_contents($root.'/.env.example');
    $e2e = (string) file_get_contents(dirname($root).'/e2e/playwright.config.ts');

    expect($env['SESSION_DRIVER'])->toBe('cookie')->and($env['SESSION_ENCRYPT'])->toBe('true')->and($env['SESSION_SECURE_COOKIE'])->toBe('true')
        ->and($example)->toContain("\nSESSION_DRIVER=cookie\n")->toContain("\nSESSION_ENCRYPT=true\n")
        ->and($e2e)->toContain("SESSION_DRIVER: 'cookie'")->toContain("SESSION_ENCRYPT: 'true'");
});

it('cache store stays database', function () use ($root) {
    $env = Yaml::parseFile($root.'/serverless.yml')['provider']['environment'];

    expect($env['CACHE_STORE'])->toBe('database')->and((string) file_get_contents($root.'/.env.example'))->toContain("\nCACHE_STORE=database\n");
});

it('session cookie is encrypted', function () use ($root) {
    $c = (new DeployEnvironment($root, $root.'/serverless.yml'))->resolvedConfig(['session.driver', 'session.encrypt', 'cache.default']);

    expect($c['session.driver'])->toBe('cookie')->and($c['session.encrypt'])->toBeTrue()
        ->and($c['cache.default'])->toBe('database');
});
