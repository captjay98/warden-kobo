<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;
use WardenKobo\Deploy\ServerlessLint;

// 10.6g (R28.2): the real build. It installs production dependencies (network), builds .build/waybill-safe, packages it with the
// open-source CLI against fake credentials (nothing is deployed, no AWS call is made) and checks the zip and the rendered
// CloudFormation. Slow, so it runs only when asked: WK_DEPLOY_BUILD=1 composer test -- --filter=BuildTest

beforeEach(fn () => getenv('WK_DEPLOY_BUILD') === '1' || $this->markTestSkipped('set WK_DEPLOY_BUILD=1 to run the Lambda build'));

it('builds a package under Lambda\'s limits and renders a CloudFormation template that follows the rules', function () {
    $root = dirname(base_path());
    $out = sys_get_temp_dir().'/wk-pkg-'.bin2hex(random_bytes(4));
    $build = new Process(['bin/build-lambda', 'waybill-safe'], $root, null, null, 600);
    $build->mustRun();
    $env = ['AWS_ACCESS_KEY_ID' => 'fake', 'AWS_SECRET_ACCESS_KEY' => 'fake', 'AWS_SHARED_CREDENTIALS_FILE' => '/dev/null', 'AWS_CONFIG_FILE' => '/dev/null', 'SLS_TELEMETRY_DISABLED' => '1'];
    (new Process(['npx', 'osls', 'package', '--stage', 'prod', '--package', $out], $root.'/.build/waybill-safe', $env, null, 600))->mustRun();

    $zip = glob($out.'/*.zip')[0];
    expect(filesize($zip))->toBeLessThan(50 * 1024 * 1024);
    $za = new ZipArchive();
    $za->open($zip);
    $unzipped = 0;
    for ($i = 0; $i < $za->numFiles; $i++) {
        $unzipped += $za->statIndex($i)['size'];
    }
    expect($unzipped)->toBeLessThan(250 * 1024 * 1024);
    $names = [];
    for ($i = 0; $i < $za->numFiles; $i++) {
        $names[] = $za->getNameIndex($i);
    }
    expect($names)->toContain('bootstrap/cache/routes-v7.php')->toContain('vendor/bref/bref/index.js')
        ->and(array_filter($names, fn ($n) => str_starts_with($n, 'tests/') || str_starts_with($n, '.env') || str_starts_with($n, 'node_modules/')))->toBe([])
        ->and(array_filter($names, fn ($n) => str_starts_with($n, 'vendor/fakerphp/') || str_starts_with($n, 'vendor/phpunit/') || str_starts_with($n, 'vendor/pestphp/')))->toBe([]);

    $template = json_decode((string) file_get_contents($out.'/cloudformation-template-update-stack.json'), true);
    expect(ServerlessLint::checkTemplate($template))->toBe([]);
});
