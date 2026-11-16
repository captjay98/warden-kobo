<?php

declare(strict_types=1);

use WardenKobo\Deploy\DeployTool;

// bin/deploy deploys with Bref Cloud or the open-source CLI (`--with bref|osls`) from the same serverless.yml. These are the
// command lines it builds; they carry parameters and names, never a secret.

it('builds the Bref Cloud commands', function () {
    $tool = DeployTool::for('bref');

    expect($tool->deploy('prod', ['appUrl' => 'https://d1.cloudfront.net', 'dbHost' => 'db.example']))
        ->toBe(['bref', 'deploy', '--env=prod', '--param=appUrl=https://d1.cloudfront.net', '--param=dbHost=db.example'])
        ->and($tool->command('prod', 'migrate --force'))->toBe(['bref', 'command', 'migrate --force', '--env=prod']);
});

it('builds the open-source Serverless CLI commands', function () {
    $tool = DeployTool::for('osls');

    expect($tool->deploy('prod', ['appUrl' => 'https://d1.cloudfront.net']))
        ->toBe(['npx', 'osls', 'deploy', '--stage', 'prod', '--param=appUrl=https://d1.cloudfront.net'])
        ->and($tool->command('prod', 'warden:staff'))->toBe(['npx', 'osls', 'bref:cli', '--stage', 'prod', '--args=warden:staff'])
        ->and($tool->package('prod', '/tmp/out'))->toBe(['npx', 'osls', 'package', '--stage', 'prod', '--package', '/tmp/out']);
});

it('refuses another tool and a stage that is not a plain word', function () {
    expect(fn () => DeployTool::for('terraform'))->toThrow(InvalidArgumentException::class)
        ->and(fn () => DeployTool::for('osls')->deploy('prod; rm -x', []))->toThrow(InvalidArgumentException::class)
        ->and(fn () => DeployTool::for('osls')->deploy('prod', ['bad key' => 'x']))->toThrow(InvalidArgumentException::class);
});

it('has no packaging step for Bref Cloud, which builds in its own service', function () {
    expect(fn () => DeployTool::for('bref')->package('prod', '/tmp/x'))->toThrow(LogicException::class);
});
