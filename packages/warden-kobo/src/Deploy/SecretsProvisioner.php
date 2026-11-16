<?php

declare(strict_types=1);

namespace WardenKobo\Deploy;

/**
 * Makes sure every secret a serverless.yml reads with `bref-ssm:` exists, creating each missing one once (R28.5, R28.7).
 * `ensure` returns only what it just created, so the caller can print each value once; a second run returns nothing.
 */
final class SecretsProvisioner
{
    public function __construct(private readonly ParameterStore $store)
    {
    }

    /**
     * @param  array<string, mixed>  $config  a parsed serverless.yml
     * @return array<string, string> variable name => SSM parameter name
     */
    public static function refsIn(array $config, string $stage): array
    {
        $refs = [];
        $collect = function (mixed $environment) use (&$refs, $stage): void {
            foreach (is_array($environment) ? $environment : [] as $name => $value) {
                if (is_string($value) && str_starts_with($value, 'bref-ssm:')) {
                    $refs[(string) $name] ??= str_replace('${sls:stage}', $stage, substr($value, strlen('bref-ssm:')));
                }
            }
        };
        $collect($config['provider']['environment'] ?? []);
        foreach ((array) ($config['functions'] ?? []) as $function) {
            $collect(is_array($function) ? ($function['environment'] ?? []) : []);
        }

        return $refs;
    }

    /**
     * @param  array<string, string>  $refs  variable name => parameter name
     * @return array<string, string> variable name => the value that was just created
     */
    public function ensure(array $refs): array
    {
        $created = [];
        foreach ($refs as $variable => $parameter) {
            if ($this->store->exists($parameter)) {
                continue;
            }
            $value = SecretGenerator::forName($variable);
            $this->store->putSecure($parameter, $value);
            $created[$variable] = $value;
        }

        return $created;
    }
}
