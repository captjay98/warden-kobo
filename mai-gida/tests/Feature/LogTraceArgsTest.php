<?php

use Illuminate\Support\Facades\Log;

function traceLeakCheck(string $password): never
{
    throw new RuntimeException('boom');
}

test('a thrown exception carries no argument values in its trace', function (): void {
    expect(ini_get('zend.exception_ignore_args'))->toBe('1');

    try {
        traceLeakCheck('hunter2-secret-password');
    } catch (RuntimeException $e) {
        expect($e->getTrace()[0])->not->toHaveKey('args')
            ->and($e->getTraceAsString())->not->toContain('hunter2');
    }
});

test('a reported exception writes no argument values to the log', function (): void {
    $path = storage_path('logs/laravel-trace-test.log');
    @unlink($path);
    config(['logging.channels.tracetest' => ['driver' => 'single', 'path' => $path]]);

    try {
        traceLeakCheck('hunter2-secret-password');
    } catch (RuntimeException $e) {
        Log::channel('tracetest')->error($e->getMessage(), ['exception' => $e]);
    }

    $log = (string) file_get_contents($path);
    @unlink($path);

    expect($log)->toContain('traceLeakCheck')->and($log)->not->toContain('hunter2');
});
