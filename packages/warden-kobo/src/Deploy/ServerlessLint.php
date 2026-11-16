<?php

declare(strict_types=1);

namespace WardenKobo\Deploy;

/**
 * Reads a parsed serverless.yml and reports what breaks the deploy rules (R18.1, R20.15, R28.1, R28.2, R28.6). It returns
 * plain sentences; an empty list means the file is fine. It never calls AWS.
 */
final class ServerlessLint
{
    private const SECRET_KEY = '/(KEY|SECRET|PASSWORD|TOKEN|ACCESS_CODE)/i';

    private const SECRET_VALUE = '/^base64:|AKIA[0-9A-Z]{16}|-----BEGIN/';

    /** These two must always come from SSM, whatever else the file sets. */
    private const MUST_BE_SSM = ['APP_KEY', 'JUDGE_ACCESS_CODE'];

    /** @param  array<string, mixed>  $config @return list<string> */
    public static function check(array $config): array
    {
        $out = [];
        $provider = (array) ($config['provider'] ?? []);
        $functions = array_filter((array) ($config['functions'] ?? []), 'is_array');
        $resources = (array) ($config['resources']['Resources'] ?? []);

        // Secrets: never literal, and the app key and the access code always from SSM.
        $envs = ['provider' => (array) ($provider['environment'] ?? [])];
        foreach ($functions as $name => $function) {
            $envs["function {$name}"] = (array) ($function['environment'] ?? []);
        }
        foreach ($envs as $where => $env) {
            foreach ($env as $key => $value) {
                if (! is_string($value) || $value === '' || str_starts_with($value, 'bref-ssm:') || str_contains($value, '${')) {
                    continue;
                }
                if (preg_match(self::SECRET_KEY, (string) $key) === 1 || preg_match(self::SECRET_VALUE, $value) === 1) {
                    $out[] = "{$where}: {$key} holds a literal secret; read it with bref-ssm: instead.";
                }
            }
        }
        foreach (self::MUST_BE_SSM as $key) {
            $value = $envs['provider'][$key] ?? null;
            if (! is_string($value) || ! str_starts_with($value, 'bref-ssm:')) {
                $out[] = "provider.environment.{$key} must be read from SSM with bref-ssm:.";
            }
        }

        // CloudFront: HTTPS only on every behaviour (R20.15).
        $distributions = 0;
        foreach ($resources as $name => $resource) {
            if (($resource['Type'] ?? null) !== 'AWS::CloudFront::Distribution') {
                continue;
            }
            $distributions++;
            $cfg = (array) ($resource['Properties']['DistributionConfig'] ?? []);
            $behaviours = array_merge(['DefaultCacheBehavior' => (array) ($cfg['DefaultCacheBehavior'] ?? [])], array_map(fn ($b) => (array) $b, (array) ($cfg['CacheBehaviors'] ?? [])));
            foreach ($behaviours as $label => $behaviour) {
                if (($behaviour['ViewerProtocolPolicy'] ?? null) !== 'https-only') {
                    $out[] = "{$name}: behaviour {$label} must have ViewerProtocolPolicy https-only (plain HTTP gets a 403, never a redirect).";
                }
            }
        }
        if ($distributions === 0) {
            $out[] = 'No CloudFront distribution: the apps are served only through one, HTTPS only.';
        }

        // The private files bucket expires livewire-tmp/ after one day (R28.3).
        $storages = array_filter((array) ($config['constructs'] ?? []), fn ($c) => is_array($c) && ($c['type'] ?? null) === 'storage');
        if ($storages === []) {
            $out[] = 'No storage construct: proof photos need the private files bucket with its lifecycle rule.';
        }
        foreach ($storages as $name => $storage) {
            $ok = false;
            foreach ((array) ($storage['lifecycleRules'] ?? []) as $rule) {
                if (($rule['prefix'] ?? null) === 'livewire-tmp/' && (int) ($rule['expirationInDays'] ?? 0) === 1) {
                    $ok = true;
                }
            }
            if (! $ok) {
                $out[] = "storage {$name} has no lifecycle rule expiring livewire-tmp/ after 1 day.";
            }
        }

        // Concurrency (design 16.3, R28.1): reserved caps web 20, worker 2, console (artisan) 2; never provisioned. With two apps
        // that is 2 x 24 = 48 connections at most, far under Aurora's max_connections at minimum capacity (411).
        foreach (self::allFunctions($config) as $name => $function) {
            if (array_key_exists('provisionedConcurrency', $function)) {
                $out[] = "function {$name}: provisionedConcurrency is set; no provisioned concurrency (cost).";
            }
            $want = self::expectedCap($name);
            $has = $function['reservedConcurrency'] ?? null;
            if ($want === null) {
                if ($has !== null) {
                    $out[] = "function {$name}: reservedConcurrency is set but only web, artisan and the queue worker are capped.";
                }
            } elseif ($has !== $want) {
                $out[] = "function {$name}: reservedConcurrency must be exactly {$want} (design 16.3), found ".json_encode($has).'.';
            }
        }

        // No RDS Proxy, no VPC, no NAT: direct connections from Lambda outside a VPC (R28.1, minimum cost).
        foreach ($resources as $name => $resource) {
            $type = (string) ($resource['Type'] ?? '');
            if (str_starts_with($type, 'AWS::RDS::DBProxy')) {
                $out[] = "{$name}: RDS Proxy is not used (R28.1).";
            }
            if ($type === 'AWS::EC2::NatGateway') {
                $out[] = "{$name}: a NAT gateway is not used (Lambda stays outside a VPC).";
            }
            if ($type === 'AWS::Events::Rule' && isset($resource['Properties']['ScheduleExpression'])) {
                $out = array_merge($out, self::scheduleProblems((string) $resource['Properties']['ScheduleExpression'], $name));
            }
        }
        if (isset($provider['vpc'])) {
            $out[] = 'provider.vpc is set; Lambda runs outside a VPC (no NAT, no extra cost).';
        }
        foreach ($functions as $name => $function) {
            if (isset($function['vpc'])) {
                $out[] = "function {$name}: a VPC is set; Lambda runs outside a VPC.";
            }
        }

        // Schedules: at most hourly (R28.6).
        foreach ($functions as $name => $function) {
            foreach ((array) ($function['events'] ?? []) as $event) {
                if (! is_array($event) || ! array_key_exists('schedule', $event)) {
                    continue;
                }
                $schedule = $event['schedule'];
                $expression = is_array($schedule) ? (string) ($schedule['rate'] ?? '') : (string) $schedule;
                $out = array_merge($out, self::scheduleProblems($expression, "function {$name}"));
            }
        }

        // Logs expire (cost): 14 days at most.
        $days = $provider['logRetentionInDays'] ?? null;
        if (! is_int($days) || $days < 1 || $days > 14) {
            $out[] = 'provider.logRetentionInDays must be set to 14 or less (log retention costs money).';
        }

        // A function behind a Function URL answers within CloudFront's 60 s.
        foreach ($functions as $name => $function) {
            if (! empty($function['url']) && (int) ($function['timeout'] ?? 0) !== 60) {
                $out[] = "function {$name}: a function with a URL has timeout 60 (CloudFront's origin response timeout is 60 s).";
            }
        }

        // IAM: least privilege.
        foreach ((array) ($provider['iam']['role']['statements'] ?? []) as $i => $statement) {
            $actions = array_map('strval', (array) ($statement['Action'] ?? []));
            $resource = $statement['Resource'] ?? null;
            $list = is_array($resource) && array_is_list($resource) ? $resource : [$resource];
            if (in_array('*', $list, true)) {
                $out[] = "IAM statement {$i}: Resource must not be '*'.";
            }
            if (array_filter($actions, fn ($a) => str_starts_with($a, 'ssm:')) !== []) {
                $text = (string) json_encode($resource, JSON_UNESCAPED_SLASHES);
                if (preg_match('#parameter/warden-kobo/[^/*"]+/#', $text) !== 1) {
                    $out[] = "IAM statement {$i}: an SSM statement must name the app's own path (parameter/warden-kobo/<app>/...), not every parameter.";
                }
            }
        }

        return $out;
    }


    /**
     * Checks the CloudFormation a `serverless package` rendered (the real thing, not the source file): the reserved concurrency caps (web 20, worker 2, artisan 2) and no
     * provisioned concurrency, no VPC, NAT or RDS Proxy, HTTPS-only PriceClass_100 distribution, private buckets, expiring logs
     * and nothing scheduled more often than hourly.
     *
     * @param  array<string, mixed>  $template
     * @return list<string>
     */
    public static function checkTemplate(array $template): array
    {
        $out = [];
        foreach ((array) ($template['Resources'] ?? []) as $name => $resource) {
            $type = (string) ($resource['Type'] ?? '');
            $props = (array) ($resource['Properties'] ?? []);
            switch (true) {
                case $type === 'AWS::Lambda::Function':
                    $want = self::expectedTemplateCap($name);
                    $has = $props['ReservedConcurrentExecutions'] ?? null;
                    if ($want === null && $has !== null) {
                        $out[] = "{$name}: reserved concurrency is set but only web, artisan and the queue worker are capped.";
                    } elseif ($want !== null && $has !== $want) {
                        $out[] = "{$name}: reserved concurrency must be exactly {$want} (design 16.3), found ".json_encode($has).'.';
                    }
                    if (isset($props['VpcConfig'])) {
                        $out[] = "{$name}: the function is in a VPC.";
                    }
                    break;
                case $type === 'AWS::Lambda::Version' && isset($props['ProvisionedConcurrencyConfig']):
                    $out[] = "{$name}: provisioned concurrency is set.";
                    break;
                case str_starts_with($type, 'AWS::RDS::DBProxy'):
                    $out[] = "{$name}: RDS Proxy is not used.";
                    break;
                case $type === 'AWS::EC2::NatGateway':
                    $out[] = "{$name}: a NAT gateway is not used.";
                    break;
                case $type === 'AWS::Logs::LogGroup':
                    $days = $props['RetentionInDays'] ?? null;
                    if (! is_int($days) || $days > 14) {
                        $out[] = "{$name}: log retention must be 14 days or less.";
                    }
                    break;
                case $type === 'AWS::Events::Rule' && isset($props['ScheduleExpression']):
                    $out = array_merge($out, self::scheduleProblems((string) $props['ScheduleExpression'], $name));
                    break;
                case $type === 'AWS::CloudFront::Distribution':
                    $cfg = (array) ($props['DistributionConfig'] ?? []);
                    if (($cfg['PriceClass'] ?? null) !== 'PriceClass_100') {
                        $out[] = "{$name}: PriceClass must be PriceClass_100.";
                    }
                    $behaviours = array_merge([(array) ($cfg['DefaultCacheBehavior'] ?? [])], array_map(fn ($b) => (array) $b, (array) ($cfg['CacheBehaviors'] ?? [])));
                    foreach ($behaviours as $i => $behaviour) {
                        if (($behaviour['ViewerProtocolPolicy'] ?? null) !== 'https-only') {
                            $out[] = "{$name}: behaviour {$i} must be https-only.";
                        }
                    }
                    break;
                case $type === 'AWS::S3::Bucket' && $name !== 'ServerlessDeploymentBucket':
                    $block = (array) ($props['PublicAccessBlockConfiguration'] ?? []);
                    foreach (['BlockPublicAcls', 'BlockPublicPolicy', 'IgnorePublicAcls', 'RestrictPublicBuckets'] as $flag) {
                        if (($block[$flag] ?? false) !== true) {
                            $out[] = "{$name}: {$flag} must be true (the bucket is private).";
                        }
                    }
                    break;
            }
        }

        return $out;
    }

    private static function expectedCap(string $name): ?int
    {
        return match (true) {
            $name === 'web' => 20,
            $name === 'artisan', str_ends_with($name, ' worker') => 2,
            default => null,
        };
    }

    /** Logical ids of the rendered functions: WebLambdaFunction, ArtisanLambdaFunction, JobsWorkerLambdaFunction. */
    private static function expectedTemplateCap(string $name): ?int
    {
        return match (true) {
            str_starts_with($name, 'Web') => 20,
            str_starts_with($name, 'Artisan'), str_contains($name, 'Worker') => 2,
            default => null,
        };
    }

    /** @return array<string, array<string, mixed>> */
    private static function allFunctions(array $config): array
    {
        $all = array_filter((array) ($config['functions'] ?? []), 'is_array');
        foreach ((array) ($config['constructs'] ?? []) as $name => $construct) {
            if (is_array($construct) && isset($construct['worker']) && is_array($construct['worker'])) {
                $all["{$name} worker"] = $construct['worker'];
            }
        }

        return $all;
    }

    /** @return list<string> */
    private static function scheduleProblems(string $expression, string $where): array
    {
        $expression = trim($expression);
        if (preg_match('/^rate\(\s*(\d+)\s+(minute|minutes|hour|hours|day|days)\s*\)$/', $expression, $m) === 1) {
            $minutes = (int) $m[1] * match ($m[2]) {
                'minute', 'minutes' => 1,
                'hour', 'hours' => 60,
                default => 1440,
            };

            return $minutes >= 60 ? [] : ["{$where}: schedule {$expression} runs more often than hourly (R28.6)."];
        }
        if (preg_match('/^cron\(\s*(\S+)\s+/', $expression, $m) === 1) {
            return preg_match('/^\d+$/', $m[1]) === 1 ? [] : ["{$where}: schedule {$expression} runs more often than hourly (R28.6)."];
        }

        return ["{$where}: schedule '{$expression}' is not a rate() or cron() the lint can prove is hourly or slower (R28.6)."];
    }
}
