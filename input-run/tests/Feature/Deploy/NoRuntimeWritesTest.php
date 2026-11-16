<?php

declare(strict_types=1);

use WardenKobo\Testing\WriteScan;

// 10.6e (R18.1): the Lambda file system is read-only except /tmp. No code of this app, or of the shared package, writes a file
// itself; sessions, cache, queue, files and logs are on the database, SQS, S3 and stderr.

it('has no direct file write in the app', function () {
    expect(WriteScan::offenders(app_path()))->toBe([]);
    expect(WriteScan::offenders(base_path('routes')))->toBe([])->and(WriteScan::offenders(base_path('bootstrap/app.php')))->toBe([]);
});

it('has no direct file write in the shared package', function () {
    expect(WriteScan::offenders(base_path('vendor/warden-kobo/warden-kobo/src'), allow: ['Deploy/AwsSsmStore.php', 'Testing/WriteScan.php', 'Testing/DeployEnvironment.php']))->toBe([]);
});

it('finds a write when there is one', function () {
    $dir = sys_get_temp_dir().'/wk-scan-'.bin2hex(random_bytes(4));
    mkdir($dir);
    file_put_contents($dir.'/Bad.php', "<?php\nfile_put_contents(storage_path('x'), 'y');\n\$f = fopen('/var/task/z', 'w');\n");
    file_put_contents($dir.'/Good.php', "<?php\n\$a = fopen('php://stderr', 'w');\n\$b = file_get_contents(__FILE__);\n");

    $found = WriteScan::offenders($dir);
    array_map('unlink', glob($dir.'/*.php'));
    rmdir($dir);

    expect($found)->toHaveCount(2)->and(implode("\n", $found))->toContain('Bad.php')->not->toContain('Good.php');
});
