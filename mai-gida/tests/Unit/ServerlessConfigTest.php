<?php

declare(strict_types=1);

use Symfony\Component\Yaml\Yaml;

// Deploy blockers (a), (b), (c): what serverless.yml must say for the Lambda deploy to behave.

function scConfig(): array
{
    return Yaml::parseFile(dirname(__DIR__, 2).'/serverless.yml');
}

// M4.3 live finding (3 Dec): the landing page's own CSS, JS and images live under /landing/; without a behaviour they hit Lambda and 404.
test('/landing/* is served from the S3 assets origin like /css/* and /js/*', function (): void {
    $behaviours = scConfig()['resources']['Resources']['Cdn']['Properties']['DistributionConfig']['CacheBehaviors'];
    $by = fn (string $p): array => array_values(array_filter($behaviours, fn (array $b): bool => $b['PathPattern'] === $p))[0] ?? [];
    $landing = $by('/landing/*');
    $css = $by('/css/*');

    expect($landing)->not->toBe([])
        ->and($landing['TargetOriginId'])->toBe('assets')
        ->and($landing['CachePolicyId'])->toBe($css['CachePolicyId'])
        ->and($landing['ViewerProtocolPolicy'])->toBe('https-only')
        ->and($landing['AllowedMethods'])->toBe(['GET', 'HEAD']);
});

test('Lambda keeps every upload, receipt and dispute file on s3', function (): void {
    $env = scConfig()['provider']['environment'];

    expect($env['MAIGIDA_MEDIA_DISK'])->toBe('s3')
        ->and($env['MAIGIDA_RECEIPTS_DISK'])->toBe('s3')
        ->and($env['MAIGIDA_DISPUTES_DISK'])->toBe('s3')
        ->and($env['PROOFS_DISK'])->toBe('s3');
});

// M4.3 live finding: a listing photo and the receipt PDF are binary bodies; without this Bref answers 502.
test('Lambda may return binary responses (listing photos, receipt PDFs)', function (): void {
    expect(scConfig()['provider']['environment']['BREF_BINARY_RESPONSES'] ?? null)->toBe('1');
});

test('/app/* is served through a viewer-request function that rewrites to index.html', function (): void {
    $cfg = scConfig();
    $resources = $cfg['resources']['Resources'];
    $behaviours = $resources['Cdn']['Properties']['DistributionConfig']['CacheBehaviors'];
    $app = array_values(array_filter($behaviours, fn (array $b): bool => $b['PathPattern'] === '/app/*'))[0];

    expect($app['TargetOriginId'])->toBe('assets');
    $assoc = $app['FunctionAssociations'];
    expect($assoc)->toHaveCount(1)
        ->and($assoc[0]['EventType'])->toBe('viewer-request')
        ->and($assoc[0]['FunctionARN'])->toBe(['Fn::GetAtt' => ['AppIndexRewriteFunction', 'FunctionMetadata.FunctionARN']])
        ->and($resources['AppIndexRewriteFunction']['Type'])->toBe('AWS::CloudFront::Function')
        ->and($resources['AppIndexRewriteFunction']['Properties']['AutoPublish'])->toBeTrue()
        ->and($resources['AppIndexRewriteFunction']['Properties']['FunctionConfig']['Runtime'])->toBe('cloudfront-js-2.0');
});

test('the index rewrite maps the app root to index.html and leaves files alone', function (string $uri, string $expected): void {
    $code = scConfig()['resources']['Resources']['AppIndexRewriteFunction']['Properties']['FunctionCode'];
    $script = $code."\nconsole.log(handler({request: {uri: process.argv[1]}}).uri);";
    $node = trim((string) shell_exec('command -v node'));
    expect($node)->not->toBe('', 'node is required to run the CloudFront function');

    $proc = proc_open([$node, '-e', $script, $uri], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    $out = trim((string) stream_get_contents($pipes[1]));
    stream_get_contents($pipes[2]);
    proc_close($proc);

    expect($out)->toBe($expected);
})->with([
    ['/app', '/app/index.html'],
    ['/app/', '/app/index.html'],
    ['/app/main.dart.js', '/app/main.dart.js'],
    ['/app/assets/AssetManifest.bin.json', '/app/assets/AssetManifest.bin.json'],
    ['/app/index.html', '/app/index.html'],
]);
