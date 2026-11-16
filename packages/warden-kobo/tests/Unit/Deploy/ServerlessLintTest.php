<?php

declare(strict_types=1);

use WardenKobo\Deploy\ServerlessLint;

// 10.6b (R18.1, R20.15, R28.1, R28.6): a script reads a serverless.yml and says what breaks the deploy rules.

function wkGoodConfig(): array
{
    return [
        'provider' => [
            'name' => 'aws',
            'logRetentionInDays' => 14,
            'environment' => ['APP_KEY' => 'bref-ssm:/warden-kobo/x/${sls:stage}/APP_KEY', 'JUDGE_ACCESS_CODE' => 'bref-ssm:/warden-kobo/x/${sls:stage}/JUDGE_ACCESS_CODE', 'LOG_CHANNEL' => 'stderr'],
            'iam' => ['role' => ['statements' => [['Effect' => 'Allow', 'Action' => ['ssm:GetParameters'], 'Resource' => 'arn:aws:ssm:us-east-1:*:parameter/warden-kobo/x/*']]]],
        ],
        'functions' => [
            'web' => ['handler' => 'public/index.php', 'runtime' => 'php-84-fpm', 'timeout' => 60, 'url' => true, 'reservedConcurrency' => 20],
            'artisan' => ['handler' => 'artisan', 'runtime' => 'php-84-console', 'reservedConcurrency' => 2, 'events' => [['schedule' => ['rate' => 'cron(0 * * * ? *)', 'input' => '"warden:sweep"']]]],
        ],
        'constructs' => ['jobs' => ['type' => 'queue', 'worker' => ['handler' => 'h', 'reservedConcurrency' => 2]], 'storage' => ['type' => 'storage', 'lifecycleRules' => [['prefix' => 'livewire-tmp/', 'expirationInDays' => 1]]]],
        'resources' => ['Resources' => ['Cdn' => ['Type' => 'AWS::CloudFront::Distribution', 'Properties' => ['DistributionConfig' => [
            'DefaultCacheBehavior' => ['ViewerProtocolPolicy' => 'https-only'],
            'CacheBehaviors' => [['PathPattern' => '/build/*', 'ViewerProtocolPolicy' => 'https-only']],
        ]]]]],
    ];
}

it('accepts a config that follows the rules', function () {
    expect(ServerlessLint::check(wkGoodConfig()))->toBe([]);
});

it('reports a literal secret', function (array $env) {
    $c = wkGoodConfig();
    $c['provider']['environment'] = array_replace($c['provider']['environment'], $env);

    $problems = ServerlessLint::check($c);

    expect(implode("\n", $problems))->toContain('literal secret');
})->with([
    'app key' => [['APP_KEY' => 'base64:aqIOr0nFlPj0RtsUR4MTtIu4EBWohrOr9qcw0xVZE6c=']],
    'password' => [['DB_PASSWORD' => 'hunter2hunter2']],
    'access code' => [['JUDGE_ACCESS_CODE' => 'K7M2QX9PA4']],
    'aws key' => [['SOME_VALUE' => 'AKIAIOSFODNN7EXAMPLE']],
    'staff password' => [['STAFF_PASSWORD_ORIGIN' => 'plain-text-pass']],
]);

it('allows secrets that come from SSM or from a parameter', function () {
    $c = wkGoodConfig();
    $c['provider']['environment']['DB_PASSWORD'] = 'bref-ssm:/warden-kobo/x/${sls:stage}/DB_PASSWORD';
    $c['provider']['environment']['SESSION_SECURE'] = '${param:secure}';

    expect(ServerlessLint::check($c))->toBe([]);
});

it('requires the app key and the access code to be read from SSM', function () {
    $c = wkGoodConfig();
    unset($c['provider']['environment']['JUDGE_ACCESS_CODE']);

    expect(implode("\n", ServerlessLint::check($c)))->toContain('JUDGE_ACCESS_CODE')->toContain('bref-ssm');
});

it('reports a viewer protocol policy that is not https-only', function (string $policy) {
    $c = wkGoodConfig();
    $c['resources']['Resources']['Cdn']['Properties']['DistributionConfig']['CacheBehaviors'][0]['ViewerProtocolPolicy'] = $policy;

    expect(implode("\n", ServerlessLint::check($c)))->toContain('https-only');
})->with(['allow-all', 'redirect-to-https']);

it('reports a distribution with no viewer protocol policy at all', function () {
    $c = wkGoodConfig();
    unset($c['resources']['Resources']['Cdn']['Properties']['DistributionConfig']['DefaultCacheBehavior']['ViewerProtocolPolicy']);

    expect(implode("\n", ServerlessLint::check($c)))->toContain('https-only');
});

it('reports a storage construct without the livewire-tmp lifecycle rule', function (array $rules) {
    $c = wkGoodConfig();
    $c['constructs']['storage']['lifecycleRules'] = $rules;

    expect(implode("\n", ServerlessLint::check($c)))->toContain('lifecycle');
})->with([
    'none' => [[]],
    'wrong prefix' => [[['prefix' => 'tmp/', 'expirationInDays' => 1]]],
    'too slow' => [[['prefix' => 'livewire-tmp/', 'expirationInDays' => 7]]],
]);

it('reports provisioned concurrency anywhere', function () {
    $c = wkGoodConfig();
    $c['functions']['web']['provisionedConcurrency'] = 1;

    expect(implode("\n", ServerlessLint::check($c)))->toContain('provisionedConcurrency');
});

it('requires exactly web 20, artisan 2 and worker 2 as reserved concurrency (design 16.3)', function (callable $break, string $expected) {
    $c = wkGoodConfig();
    $break($c);

    expect(implode("\n", ServerlessLint::check($c)))->toContain($expected);
})->with([
    'web missing' => [function (&$c) { unset($c['functions']['web']['reservedConcurrency']); }, 'function web: reservedConcurrency must be exactly 20'],
    'web too high' => [function (&$c) { $c['functions']['web']['reservedConcurrency'] = 21; }, 'function web: reservedConcurrency must be exactly 20'],
    'artisan missing' => [function (&$c) { unset($c['functions']['artisan']['reservedConcurrency']); }, 'function artisan: reservedConcurrency must be exactly 2'],
    'artisan as string' => [function (&$c) { $c['functions']['artisan']['reservedConcurrency'] = '2'; }, 'function artisan: reservedConcurrency must be exactly 2'],
    'worker 3' => [function (&$c) { $c['constructs']['jobs']['worker']['reservedConcurrency'] = 3; }, 'function jobs worker: reservedConcurrency must be exactly 2'],
    'worker missing' => [function (&$c) { unset($c['constructs']['jobs']['worker']['reservedConcurrency']); }, 'function jobs worker: reservedConcurrency must be exactly 2'],
    'other function capped' => [function (&$c) { $c['functions']['extra'] = ['handler' => 'x', 'reservedConcurrency' => 1]; }, 'only web, artisan and the queue worker'],
]);

it('reports any RDS Proxy resource', function () {
    $c = wkGoodConfig();
    $c['resources']['Resources']['Proxy'] = ['Type' => 'AWS::RDS::DBProxy', 'Properties' => []];

    expect(implode("\n", ServerlessLint::check($c)))->toContain('RDS Proxy');
});

it('reports a VPC or a NAT gateway', function () {
    $c = wkGoodConfig();
    $c['provider']['vpc'] = ['securityGroupIds' => ['sg-1'], 'subnetIds' => ['subnet-1']];
    $c['resources']['Resources']['Nat'] = ['Type' => 'AWS::EC2::NatGateway', 'Properties' => []];

    $out = implode("\n", ServerlessLint::check($c));

    expect($out)->toContain('VPC')->toContain('NAT');
});

it('reports a schedule more often than hourly', function (string $rate) {
    $c = wkGoodConfig();
    $c['functions']['artisan']['events'][0]['schedule']['rate'] = $rate;

    expect(implode("\n", ServerlessLint::check($c)))->toContain('hourly');
})->with(['rate(1 minute)', 'rate(30 minutes)', 'rate(59 minutes)', 'cron(*/5 * * * ? *)', 'cron(* * * * ? *)', 'cron(0/15 * * * ? *)']);

it('accepts hourly or slower schedules', function (string $rate) {
    $c = wkGoodConfig();
    $c['functions']['artisan']['events'][0]['schedule']['rate'] = $rate;

    expect(ServerlessLint::check($c))->toBe([]);
})->with(['rate(1 hour)', 'rate(60 minutes)', 'rate(1 day)', 'cron(0 * * * ? *)', 'cron(15 3 * * ? *)']);

it('reports a schedule written without a rate or cron', function () {
    $c = wkGoodConfig();
    $c['functions']['artisan']['events'][] = ['schedule' => 'rate(1 minute)'];

    expect(implode("\n", ServerlessLint::check($c)))->toContain('hourly');
});

it('reports log retention that is missing or over 14 days', function (?int $days) {
    $c = wkGoodConfig();
    $days === null ? $c['provider']['logRetentionInDays'] = null : $c['provider']['logRetentionInDays'] = $days;
    if ($days === null) {
        unset($c['provider']['logRetentionInDays']);
    }

    expect(implode("\n", ServerlessLint::check($c)))->toContain('log retention');
})->with([null, 30, 365]);

it('reports an IAM statement on every resource, and a function URL timeout over 60 seconds', function () {
    $c = wkGoodConfig();
    $c['provider']['iam']['role']['statements'][] = ['Effect' => 'Allow', 'Action' => ['s3:*'], 'Resource' => '*'];
    $c['functions']['web']['timeout'] = 120;

    $out = implode("\n", ServerlessLint::check($c));

    expect($out)->toContain('Resource')->toContain('60');
});

it('reports a function URL that is not reached through CloudFront timeout rules, an SSM statement on every parameter', function () {
    $c = wkGoodConfig();
    $c['provider']['iam']['role']['statements'][0]['Resource'] = 'arn:aws:ssm:us-east-1:*:parameter/*';

    expect(implode("\n", ServerlessLint::check($c)))->toContain('SSM');
});

// The rendered CloudFormation (what `serverless package` writes), not the source file.
function wkGoodTemplate(): array
{
    return ['Resources' => [
        'ServerlessDeploymentBucket' => ['Type' => 'AWS::S3::Bucket', 'Properties' => []],
        'WebLogGroup' => ['Type' => 'AWS::Logs::LogGroup', 'Properties' => ['RetentionInDays' => 14]],
        'Web' => ['Type' => 'AWS::Lambda::Function', 'Properties' => ['Timeout' => 60, 'ReservedConcurrentExecutions' => 20]],
        'ArtisanLambdaFunction' => ['Type' => 'AWS::Lambda::Function', 'Properties' => ['ReservedConcurrentExecutions' => 2]],
        'JobsWorkerLambdaFunction' => ['Type' => 'AWS::Lambda::Function', 'Properties' => ['ReservedConcurrentExecutions' => 2]],
        'Rule' => ['Type' => 'AWS::Events::Rule', 'Properties' => ['ScheduleExpression' => 'cron(0 * * * ? *)']],
        'Files' => ['Type' => 'AWS::S3::Bucket', 'Properties' => ['PublicAccessBlockConfiguration' => ['BlockPublicAcls' => true, 'BlockPublicPolicy' => true, 'IgnorePublicAcls' => true, 'RestrictPublicBuckets' => true]]],
        'Cdn' => ['Type' => 'AWS::CloudFront::Distribution', 'Properties' => ['DistributionConfig' => [
            'PriceClass' => 'PriceClass_100',
            'DefaultCacheBehavior' => ['ViewerProtocolPolicy' => 'https-only'],
            'CacheBehaviors' => [['ViewerProtocolPolicy' => 'https-only']],
        ]]],
    ]];
}

it('accepts a rendered template that follows the rules', function () {
    expect(ServerlessLint::checkTemplate(wkGoodTemplate()))->toBe([]);
});

it('reports what a rendered template must not contain', function (callable $break, string $expected) {
    $t = wkGoodTemplate();
    $break($t);

    expect(implode("\n", ServerlessLint::checkTemplate($t)))->toContain($expected);
})->with([
    'web cap changed' => [function (&$t) { $t['Resources']['Web']['Properties']['ReservedConcurrentExecutions'] = 50; }, 'must be exactly 20'],
    'web cap missing' => [function (&$t) { unset($t['Resources']['Web']['Properties']['ReservedConcurrentExecutions']); }, 'must be exactly 20'],
    'artisan cap missing' => [function (&$t) { unset($t['Resources']['ArtisanLambdaFunction']['Properties']['ReservedConcurrentExecutions']); }, 'must be exactly 2'],
    'worker cap 5' => [function (&$t) { $t['Resources']['JobsWorkerLambdaFunction']['Properties']['ReservedConcurrentExecutions'] = 5; }, 'must be exactly 2'],
    'other function capped' => [function (&$t) { $t['Resources']['Other'] = ['Type' => 'AWS::Lambda::Function', 'Properties' => ['ReservedConcurrentExecutions' => 1]]; }, 'only web, artisan and the queue worker'],
    'vpc' => [function (&$t) { $t['Resources']['Web']['Properties']['VpcConfig'] = ['SubnetIds' => ['s']]; }, 'VPC'],
    'rds proxy' => [function (&$t) { $t['Resources']['P'] = ['Type' => 'AWS::RDS::DBProxy']; }, 'RDS Proxy'],
    'nat' => [function (&$t) { $t['Resources']['N'] = ['Type' => 'AWS::EC2::NatGateway']; }, 'NAT'],
    'log retention missing' => [function (&$t) { unset($t['Resources']['WebLogGroup']['Properties']['RetentionInDays']); }, 'log retention'],
    'log retention long' => [function (&$t) { $t['Resources']['WebLogGroup']['Properties']['RetentionInDays'] = 90; }, 'log retention'],
    'minute schedule' => [function (&$t) { $t['Resources']['Rule']['Properties']['ScheduleExpression'] = 'rate(1 minute)'; }, 'hourly'],
    'allow-all' => [function (&$t) { $t['Resources']['Cdn']['Properties']['DistributionConfig']['CacheBehaviors'][0]['ViewerProtocolPolicy'] = 'allow-all'; }, 'https-only'],
    'price class' => [function (&$t) { $t['Resources']['Cdn']['Properties']['DistributionConfig']['PriceClass'] = 'PriceClass_All'; }, 'PriceClass_100'],
    'public bucket' => [function (&$t) { $t['Resources']['Files']['Properties']['PublicAccessBlockConfiguration']['BlockPublicPolicy'] = false; }, 'BlockPublicPolicy'],
]);
