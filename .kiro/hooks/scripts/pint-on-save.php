<?php

declare(strict_types=1);

/**
 * Hook script: pint-on-save (PostFileSave). Formats a saved PHP file with the app's own Pint.
 * Only waybill-safe/ and input-run/ have Pint; the package is skipped. Blade views are skipped.
 * Never blocks: PostFileSave cannot block, and a missing Pint or an unfamiliar payload is a quiet no-op.
 */

$raw = stream_get_contents(STDIN);
$data = is_string($raw) ? json_decode($raw, true) : null;
$path = '';
if (is_array($data)) {
    foreach ([$data, $data['tool_input'] ?? [], $data['event'] ?? []] as $scope) {
        foreach (['file_path', 'filePath', 'path', 'file'] as $key) {
            if (is_array($scope) && isset($scope[$key]) && is_string($scope[$key]) && $scope[$key] !== '') {
                $path = $scope[$key];
                break 2;
            }
        }
    }
}
$root = dirname(__DIR__, 3);
$path = str_replace('\\', '/', $path);
if (str_starts_with($path, $root . '/')) {
    $path = substr($path, strlen($root) + 1);
}
if (preg_match('#^(waybill-safe|input-run)/(.+\.php)$#', $path, $m) !== 1 || str_ends_with($path, '.blade.php')) {
    exit(0);
}
$pint = $root . '/' . $m[1] . '/vendor/bin/pint';
$file = $root . '/' . $path;
if (is_file($pint) && is_file($file)) {
    exec(escapeshellarg($pint) . ' ' . escapeshellarg($file) . ' 2>&1');
}
exit(0);
