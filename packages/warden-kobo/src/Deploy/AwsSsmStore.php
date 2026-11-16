<?php

declare(strict_types=1);

namespace WardenKobo\Deploy;

use RuntimeException;

/**
 * The real store: the `aws` CLI. A value never goes on the command line, where `ps` could show it: it is written to a
 * private temporary file for the one call and removed straight after. Used by bin/deploy only; tests use a memory store.
 */
final class AwsSsmStore implements ParameterStore
{
    public function __construct(private readonly string $region, private readonly ?string $profile = null)
    {
    }

    public function exists(string $name): bool
    {
        [$code, , $err] = $this->run(['ssm', 'get-parameter', '--name', $name, '--query', 'Parameter.Name', '--output', 'text']);
        if ($code === 0) {
            return true;
        }
        if (str_contains($err, 'ParameterNotFound')) {
            return false;
        }

        throw new RuntimeException('Could not check '.$name.': '.trim($err));
    }

    public function putSecure(string $name, #[\SensitiveParameter] string $value): void
    {
        $file = tempnam(sys_get_temp_dir(), 'wk-ssm-');
        if ($file === false) {
            throw new RuntimeException('No temporary file.');
        }
        chmod($file, 0600);
        try {
            file_put_contents($file, json_encode(['Name' => $name, 'Value' => $value, 'Type' => 'SecureString'], JSON_THROW_ON_ERROR));
            // No --overwrite: AWS itself refuses to replace an existing parameter.
            [$code, , $err] = $this->run(['ssm', 'put-parameter', '--cli-input-json', 'file://'.$file]);
        } finally {
            @unlink($file);
        }
        if ($code !== 0) {
            throw new RuntimeException('Could not store '.$name.': '.trim($err));
        }
    }

    /** @param list<string> $args @return array{0: int, 1: string, 2: string} */
    private function run(array $args): array
    {
        $cmd = array_merge(['aws'], $args, ['--region', $this->region], $this->profile !== null ? ['--profile', $this->profile] : []);
        $proc = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($proc)) {
            throw new RuntimeException('Could not run the aws CLI.');
        }
        $out = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);

        return [proc_close($proc), $out, $err];
    }
}
