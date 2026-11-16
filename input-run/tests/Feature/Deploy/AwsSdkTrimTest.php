<?php

declare(strict_types=1);

// 10.6g (R28.2): aws/aws-sdk-php is trimmed to the services the app uses (composer.json "extra", run before every autoload
// dump), so the package fits Lambda's size limit.

it('lists S3, SQS and BedrockRuntime and nothing else', function () {
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true);

    expect($composer['extra']['aws/aws-sdk-php'])->toBe(['S3', 'Sqs', 'BedrockRuntime'])
        ->and($composer['scripts']['pre-autoload-dump'])->toBe('Aws\Script\Composer\Composer::removeUnusedServices');
});

it('has only those services in the installed SDK', function () {
    $services = collect(glob(base_path('vendor/aws/aws-sdk-php/src/*'), GLOB_ONLYDIR))
        ->filter(fn ($d) => is_file($d.'/'.basename($d).'Client.php'))
        ->map(fn ($d) => basename($d))->values()->all();
    sort($services);

    // Sts, Sso and SsoOidc stay: the SDK's credential providers load them.
    expect(array_diff($services, ['S3', 'Sqs', 'BedrockRuntime', 'Sts', 'SSO', 'SSOOIDC', 'Signin', 'Kms']))->toBe([]);
    expect($services)->toContain('S3')->toContain('Sqs')->toContain('BedrockRuntime')->not->toContain('Ec2')->not->toContain('DynamoDb');
});

it('installs the Bref pieces at the pinned versions', function () {
    $composer = json_decode((string) file_get_contents(base_path('composer.json')), true)['require'];

    expect($composer['bref/bref'])->toBe('3.0.16')->and($composer['bref/laravel-bridge'])->toBe('3.1.8')
        ->and($composer['bref/secrets-loader'])->toBe('1.3.0')->and($composer['league/flysystem-aws-s3-v3'])->toBe('3.35.3')
        ->and($composer['aws/aws-sdk-php'])->toBe('3.403.6');
});

it('does not open the bridge\'s own presigned-upload route: Livewire uploads straight to S3 already', function () {
    expect(app('router')->has('bref.uploads.signed-url'))->toBeFalse()->and(config('bref.uploads.route'))->toBeNull();
});
