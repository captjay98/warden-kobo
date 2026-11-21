<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;
use WardenKobo\Deploy\ServerlessLint;

// 10.6b (R18.1, R20.15, R28.1, R28.2, R28.6): the serverless.yml follows the deploy rules and nothing secret is in it.
// Never calls AWS. The CloudFormation it renders is checked by `bin/deploy --render` and the gated test in BuildTest.php.

function wsServerless(): array
{
    return Yaml::parseFile(base_path('serverless.yml'));
}

it('passes the deploy lint', function () {
    expect(ServerlessLint::check(wsServerless()))->toBe([]);
});

it('deploys with Bref Cloud and with the open-source CLI: the bref block, the Bref plugin and Lift', function () {
    $c = wsServerless();

    expect($c['bref']['team'])->toBeString()
        ->and($c['plugins'])->toBe(['./vendor/bref/bref', 'serverless-lift'])
        ->and($c['service'])->toBe('warden-kobo-waybill-safe');
    // Everything outside `bref:` is plain Serverless Framework 3 configuration; the open-source CLI and Lift are pinned.
    $pkg = json_decode((string) file_get_contents(base_path('package.json')), true);
    expect($pkg['devDependencies'])->toBe(['osls' => '3.81.0', 'serverless-lift' => '1.38.0']);
});

it('caps concurrency at web 20, worker 2, artisan 2 and fires the sweep at minute 0 of every hour', function () {
    $c = wsServerless();

    expect($c['functions']['web']['reservedConcurrency'])->toBe(20)
        ->and($c['functions']['artisan']['reservedConcurrency'])->toBe(2)
        ->and($c['constructs']['jobs']['worker']['reservedConcurrency'])->toBe(2)
        ->and($c['functions']['artisan']['events'][0]['schedule']['rate'])->toBe('cron(0 * * * ? *)');
});

it('has the three functions with the Bref runtimes, a Function URL on web, and the hourly sweep', function () {
    $f = wsServerless()['functions'];

    expect(array_keys($f))->toBe(['web', 'artisan'])
        ->and($f['web']['runtime'])->toBe('php-84-fpm')->and($f['web']['url'])->toBeTrue()->and($f['web']['timeout'])->toBe(60)
        ->and($f['artisan']['runtime'])->toBe('php-84-console')
        ->and($f['artisan']['events'])->toHaveCount(1)
        ->and($f['artisan']['events'][0]['schedule'])->toBe(['rate' => 'cron(0 * * * ? *)', 'input' => '"warden:sweep"']);
    expect(wsServerless()['constructs']['jobs']['worker']['handler'])->toBe('Bref\LaravelBridge\Queue\QueueHandler');
});

it('provisions no concurrency and has no VPC, NAT or RDS Proxy', function () {
    $text = (string) file_get_contents(base_path('serverless.yml'));

    expect($text)->not->toMatch('/provisionedConcurrency|AWS::RDS::DBProxy|NatGateway|^\s*vpc:/mi');
});

it('reads every secret from SSM under its own path and gives the staff passwords to the artisan function only', function () {
    $c = wsServerless();
    $env = $c['provider']['environment'];

    foreach (['APP_KEY', 'JUDGE_ACCESS_CODE', 'DB_PASSWORD'] as $name) {
        expect($env[$name])->toBe("bref-ssm:/warden-kobo/waybill-safe/\${sls:stage}/{$name}");
    }
    expect(array_filter(array_keys($env), fn ($k) => str_starts_with($k, 'STAFF_PASSWORD')))->toBe([]);
    $staff = $c['functions']['artisan']['environment'];
    expect(array_keys($staff))->toBe(['STAFF_PASSWORD_ORIGIN', 'STAFF_PASSWORD_DESTINATION', 'STAFF_PASSWORD_RESOLVER']);
    // The staff variables the function reads are exactly the ones config/warden-kobo.php names.
    expect(collect(config('warden-kobo.staff'))->pluck('password_env')->all())->toBe(array_keys($staff));
});

it('puts the CloudFront distribution in front: HTTPS only, PriceClass_100, 60 s origin timeout, PHP never cached', function () {
    $cdn = wsServerless()['resources']['Resources']['Cdn']['Properties']['DistributionConfig'];

    expect($cdn['PriceClass'])->toBe('PriceClass_100')
        ->and($cdn['DefaultCacheBehavior']['ViewerProtocolPolicy'])->toBe('https-only')
        ->and($cdn['DefaultCacheBehavior']['CachePolicyId'])->toBe('4135ea2d-6df8-44a3-9df3-4b5a84be39ad')            // CachingDisabled
        ->and($cdn['DefaultCacheBehavior']['OriginRequestPolicyId'])->toBe('b689b0a8-53d0-40ab-baf2-68738e2966ac')    // AllViewerExceptHostHeader
        ->and($cdn['Origins'][0]['CustomOriginConfig']['OriginReadTimeout'])->toBe(60)
        ->and($cdn['Origins'][0]['CustomOriginConfig']['OriginProtocolPolicy'])->toBe('https-only');
    $paths = array_column($cdn['CacheBehaviors'], 'PathPattern');
    // The landing and the warm-up call come from the edge (EDGE-R1, R2); the rest are static files from the assets bucket.
    expect($paths)->toBe(['/', '/health/warm', '/build/*', '/fonts/*', '/css/*', '/js/*', '/images/*', '/favicon.ico', '/robots.txt']); // /images/* since fa9a7b5 (landing screenshots)
    foreach (array_slice($cdn['CacheBehaviors'], 2) as $b) {
        expect($b['TargetOriginId'])->toBe('assets')->and($b['CachePolicyId'])->toBe('658327ea-f89d-4fab-a63d-7e88639e58f6');
    }
});

it('sets X-Forwarded-Host from the viewer Host with a CloudFront Function, since a Function URL refuses a foreign Host', function () {
    $fn = wsServerless()['resources']['Resources']['ForwardHostFunction']['Properties'];

    expect($fn['FunctionConfig']['Runtime'])->toBe('cloudfront-js-2.0')
        ->and($fn['FunctionCode'])->toContain("r.headers['x-forwarded-host'] = { value: r.headers.host.value }")
        ->and(wsServerless()['resources']['Resources']['Cdn']['Properties']['DistributionConfig']['DefaultCacheBehavior']['FunctionAssociations'][0]['EventType'])->toBe('viewer-request');
});

it('keeps the files bucket private with CORS from the app address only, and expires livewire-tmp/ after a day', function () {
    $s = wsServerless()['constructs']['storage'];

    expect($s['lifecycleRules'])->toBe([['prefix' => 'livewire-tmp/', 'expirationInDays' => 1]])
        ->and($s['cors'][0]['allowedOrigins'])->toBe(['${param:appUrl}'])
        ->and($s['cors'][0]['allowedMethods'])->not->toContain('DELETE')
        ->and($s)->not->toHaveKey('publicPath');
});

it('holds the first-deploy passes together: APP_URL and MCP_SELF_URL are the same parameter', function () {
    $env = wsServerless()['provider']['environment'];

    expect($env['APP_URL'])->toBe('${param:appUrl}')->and($env['MCP_SELF_URL'])->toBe('${param:appUrl}')
        ->and(wsServerless()['params']['default']['appUrl'])->toStartWith('https://');
});

it('does not set the Bedrock permission (WaybillSafe has no agent)', function () {
    expect((string) file_get_contents(base_path('serverless.yml')))->not->toContain('bedrock');
});
