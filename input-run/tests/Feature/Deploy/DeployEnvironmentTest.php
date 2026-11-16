<?php

declare(strict_types=1);

use WardenKobo\Testing\DeployEnvironment;

// 10.6d, 10.6e, 10.6g (R18.5, R28.2): boot the app the way the Lambda does, with the environment of serverless.yml, and read
// what it resolves to. Routes, events and views cache at build time; config does not (its values exist only at runtime).

beforeEach(function () {
    $this->deploy = new DeployEnvironment(base_path(), base_path('serverless.yml'));
});

it('resolves the deploy configuration from the serverless.yml environment', function () {
    $c = $this->deploy->resolvedConfig();

    expect($c['session.driver'])->toBe('database')
        ->and($c['cache.default'])->toBe('database')
        ->and($c['logging.default'])->toBe('stderr')
        ->and($c['queue.default'])->toBe('sqs')
        ->and($c['warden-kobo.files.proofs_disk'])->toBe('s3')
        ->and($c['livewire.temporary_file_upload.disk'])->toBe('s3')
        ->and($c['database.connections.pgsql.sslmode'])->toBe('require')
        ->and($c['database.connections.pgsql.connect_timeout'])->toBe(30)
        ->and($c['database.connections.pgsql.resume_retry_timeout'])->toBe(20)
        ->and($c['app.debug'])->toBeFalse()
        ->and($c['app.url'])->toStartWith('https://')
        ->and($c['view.relative_hash'])->toBeTrue()
        ->and($c['view.check_cache_timestamps'])->toBeFalse()
        ->and($c['warden-kobo.judge.max_accounts'])->toBe(40)
        ->and($c['warden-kobo.judge.access_until'])->toBe('2027-01-30T00:00:00Z');
});

it('resolves the agent to Bedrock without a key', function () {
    $c = $this->deploy->resolvedConfig(['inputrun.agent.driver', 'inputrun.agent.model', 'inputrun.agent.region', 'inputrun.agent.api_key']);

    expect($c)->toBe(['inputrun.agent.driver' => 'bedrock', 'inputrun.agent.model' => 'us.amazon.nova-2-lite-v1:0', 'inputrun.agent.region' => 'us-east-1', 'inputrun.agent.api_key' => '']);
});

it('caches config without error and the cached file says session driver database', function () {
    $result = $this->deploy->cacheConfig();

    expect($result['exit'])->toBe(0, $result['out'])->and($result['cached']['session']['driver'])->toBe('database')
        ->and($result['cached']['cache']['default'])->toBe('database');
});

it('caches routes, events and views without error', function () {
    foreach (['route:cache', 'event:cache', 'view:cache'] as $command) {
        $r = $this->deploy->artisan($command);
        expect($r['exit'])->toBe(0, "{$command}: {$r['out']}");
    }
    expect(glob($this->deploy->viewsPath().'/*.php'))->not->toBeEmpty();
});

it('boots with the deploy environment', function () {
    $r = $this->deploy->artisan('about --only=environment');

    expect($r['exit'])->toBe(0, $r['out']);
});
