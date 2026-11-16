<?php

declare(strict_types=1);

namespace WardenKobo\Deploy;

use InvalidArgumentException;
use LogicException;

/**
 * The two ways to deploy the same serverless.yml: Bref Cloud (`bref`) or the open-source Serverless CLI (`osls`, pinned in the
 * app's package.json). Builds argument lists only; bin/deploy runs them. Parameters and names go on the line, secrets never do.
 */
final class DeployTool
{
    private function __construct(private readonly string $name)
    {
    }

    public static function for(string $name): self
    {
        if (! in_array($name, ['bref', 'osls'], true)) {
            throw new InvalidArgumentException("Deploy with 'bref' or 'osls', not '{$name}'.");
        }

        return new self($name);
    }

    /** @param array<string, string> $params @return list<string> */
    public function deploy(string $stage, array $params): array
    {
        $this->assertStage($stage);
        $flags = [];
        foreach ($params as $key => $value) {
            if (preg_match('/^\w+$/', (string) $key) !== 1) {
                throw new InvalidArgumentException('A parameter name is a plain word.');
            }
            $flags[] = "--param={$key}={$value}";
        }

        return $this->name === 'bref'
            ? array_merge(['bref', 'deploy', "--env={$stage}"], $flags)
            : array_merge(['npx', 'osls', 'deploy', '--stage', $stage], $flags);
    }

    /** Runs an artisan command on the console function. @return list<string> */
    public function command(string $stage, string $artisan): array
    {
        $this->assertStage($stage);

        return $this->name === 'bref'
            ? ['bref', 'command', $artisan, "--env={$stage}"]
            : ['npx', 'osls', 'bref:cli', '--stage', $stage, "--args={$artisan}"];
    }

    /** Renders CloudFormation locally, no AWS call. @return list<string> */
    public function package(string $stage, string $directory): array
    {
        $this->assertStage($stage);
        if ($this->name === 'bref') {
            throw new LogicException('Rendering uses the open-source CLI: run `bin/deploy --render` (it does not need Bref Cloud).');
        }

        return ['npx', 'osls', 'package', '--stage', $stage, '--package', $directory];
    }

    private function assertStage(string $stage): void
    {
        if (preg_match('/^[a-z][a-z0-9-]{0,20}$/', $stage) !== 1) {
            throw new InvalidArgumentException('A stage is a short lowercase word, for example prod.');
        }
    }
}
