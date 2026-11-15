<?php

declare(strict_types=1);

use WardenKobo\Tests\Support\SourceScan;

// 8.5 (R12.2): sign-up, workspaces and access-code logic live once in the package. An app that defines its own fails here.

const WK_APP_AUTH_PATTERN = '/\bclass\s+(?:\w*Judge\w*|\w*Workspace\w*|\w*AccessCode\w*|\w*Signup\w*)\b|JUDGE_ACCESS_CODE|judge\.access_code|[\'"]access_code[\'"]|Route::(?:get|post)\([^)]*[\'"][^\'"]*(?:signup|sign-up|register)[^\'"]*[\'"]/i';

$appFiles = function (): array {
    $root = dirname(__DIR__, 4);
    $files = [];
    foreach (['waybill-safe', 'input-run'] as $app) {
        foreach (['app', 'routes'] as $dir) {
            $files = array_merge($files, SourceScan::files($root.'/'.$app.'/'.$dir, ['php']));
        }
    }

    return $files;
};

it('has no sign-up, workspace or access-code logic in either app', function () use ($appFiles) {
    $hits = [];
    foreach ($appFiles() as $file) {
        if (preg_match(WK_APP_AUTH_PATTERN, (string) file_get_contents($file), $m) === 1) {
            $hits[] = $file.': '.$m[0];
        }
    }

    expect($hits)->toBe([]);
});

it('catches an app that defines its own sign-up (scanner self-check)', function (string $code) {
    expect(preg_match(WK_APP_AUTH_PATTERN, $code))->toBe(1);
})->with([
    'class' => ['<?php class JudgeSignupController {}'],
    'workspace model' => ['<?php class Workspace extends Model {}'],
    'env' => ['<?php $c = env("JUDGE_ACCESS_CODE");'],
    'route' => ["<?php Route::post('/signup', fn () => 1);"],
]);

it('leaves the package routes alone: they are the only sign-up', function () {
    $routes = (string) file_get_contents(dirname(__DIR__, 2).'/routes/judge.php');

    expect($routes)->toContain('warden-kobo.judge.signup');
});
