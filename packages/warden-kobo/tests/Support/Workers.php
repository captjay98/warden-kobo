<?php

declare(strict_types=1);

namespace WardenKobo\Tests\Support;

/** Spawns separate PHP processes that start together on a gate file (P5, P6). */
final class Workers
{
    /**
     * @param  list<array<string, mixed>>  $specs  one per worker
     * @return list<array<string, mixed>> the decoded JSON line each worker printed
     */
    public static function race(array $specs): array
    {
        $gate = tempnam(sys_get_temp_dir(), 'wkgate');
        unlink($gate);
        $procs = [];
        foreach ($specs as $i => $spec) {
            $spec['gate'] = $gate;
            $cmd = [PHP_BINARY, __DIR__.'/../Concurrency/worker.php', json_encode($spec, JSON_THROW_ON_ERROR)];
            $p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, dirname(__DIR__, 2));
            $procs[$i] = [$p, $pipes];
        }
        usleep(1_500_000); // let every worker boot and reach the gate
        touch($gate);

        $out = [];
        foreach ($procs as $i => [$p, $pipes]) {
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            proc_close($p);
            $line = trim((string) strrchr("\n".trim($stdout), "\n"));
            $decoded = json_decode($line, true);
            $out[$i] = is_array($decoded) ? $decoded : ['ok' => false, 'error' => 'no output', 'message' => $stdout.$stderr];
        }
        @unlink($gate);

        return $out;
    }
}
