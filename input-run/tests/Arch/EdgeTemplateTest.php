<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;
use WardenKobo\Deploy\ServerlessLint;

// EDGE-R1.4, R2.2, R5.1, R5.2, design 2, 5, EP7: two cache behaviours on the existing distribution, managed policies only, nothing else new.

const EDGE_CACHING_OPTIMIZED = '658327ea-f89d-4fab-a63d-7e88639e58f6';
const EDGE_CACHING_DISABLED = '4135ea2d-6df8-44a3-9df3-4b5a84be39ad';
const EDGE_ALL_VIEWER_EXCEPT_HOST = 'b689b0a8-53d0-40ab-baf2-68738e2966ac';

function edgeTemplate(): array
{
    return Yaml::parseFile(dirname(__DIR__, 2).'/serverless.yml');
}

function edgeBehaviours(): array
{
    return edgeTemplate()['resources']['Resources']['Cdn']['Properties']['DistributionConfig']['CacheBehaviors'];
}

it('both paths use CachingOptimized and no cookies', function () {
    $by = [];
    foreach (edgeBehaviours() as $b) {
        $by[$b['PathPattern']] = $b;
    }

    foreach (['/', '/health/warm'] as $path) {
        $b = $by[$path] ?? null;
        expect($b)->not->toBeNull()
            ->and($b['TargetOriginId'])->toBe('web')
            ->and($b['CachePolicyId'])->toBe(EDGE_CACHING_OPTIMIZED)
            ->and($b['OriginRequestPolicyId'])->toBe(EDGE_ALL_VIEWER_EXCEPT_HOST)
            ->and($b['AllowedMethods'])->toBe(['GET', 'HEAD'])
            ->and($b['ViewerProtocolPolicy'])->toBe('https-only')
            ->and($b['FunctionAssociations'][0]['EventType'])->toBe('viewer-request')
            ->and($b)->not->toHaveKey('ForwardedValues')->and($b)->not->toHaveKey('CachePolicy');
    }
});

it('no new resource type, no new schedule, no provisioned concurrency', function () {
    $c = edgeTemplate();
    $types = array_values(array_unique(array_map(fn (array $r): string => $r['Type'], $c['resources']['Resources'])));
    sort($types);

    expect($types)->toBe([
        'AWS::CloudFront::Distribution', 'AWS::CloudFront::Function', 'AWS::CloudFront::OriginAccessControl', 'AWS::S3::Bucket', 'AWS::S3::BucketPolicy',
    ])->and(array_keys($c['functions']))->toBe(['web', 'artisan'])
        ->and($c['functions']['artisan']['events'])->toHaveCount(1)
        ->and(strtolower((string) file_get_contents(dirname(__DIR__, 2).'/serverless.yml')))->not->toContain('provisionedconcurrency')->not->toContain('eventbridge');
});

it('R28.6 lint still passes', function () {
    expect(ServerlessLint::check(edgeTemplate()))->toBe([]);
});

it('every other path keeps CachingDisabled', function () {
    $dist = edgeTemplate()['resources']['Resources']['Cdn']['Properties']['DistributionConfig'];

    expect($dist['DefaultCacheBehavior']['CachePolicyId'])->toBe(EDGE_CACHING_DISABLED);
    foreach ($dist['CacheBehaviors'] as $b) {
        if (in_array($b['PathPattern'], ['/', '/health/warm'], true)) {
            continue;
        }
        // The rest are the static asset paths on the assets origin, never PHP.
        expect($b['TargetOriginId'])->toBe('assets');
    }
    expect(array_column($dist['CacheBehaviors'], 'PathPattern'))->not->toContain('/judge/login')->not->toContain('/*');
});
