<?php

declare(strict_types=1);

namespace WardenKobo\Testing;

use Symfony\Component\Process\Process;
use Symfony\Component\Yaml\Yaml;

/**
 * Boots an app the way the Lambda does: the `provider.environment` of its serverless.yml, secrets replaced by placeholders,
 * and cache files written to a temporary directory. Never calls AWS. Test helper (needs symfony/yaml, a dev dependency).
 */
final class DeployEnvironment
{
    /** @var array<string, mixed> */
    private array $config;

    private string $tmp;

    public function __construct(private readonly string $appPath, string $serverlessPath, private readonly string $stage = 'prod')
    {
        $this->config = Yaml::parseFile($serverlessPath);
        $this->tmp = sys_get_temp_dir().'/wk-deploy-'.bin2hex(random_bytes(6));
        mkdir($this->tmp.'/views', 0777, true);
        mkdir($this->tmp.'/env', 0777, true);
        // The app's own .env (local development) is never read: the deploy has none, only the environment of serverless.yml.
        file_put_contents($this->tmp.'/artisan.php', '<?php
define("LARAVEL_START", microtime(true));
require getcwd()."/vendor/autoload.php";
$app = require getcwd()."/bootstrap/app.php";
$app->useEnvironmentPath(__DIR__."/env");
exit($app->handleCommand(new Symfony\\Component\\Console\\Input\\ArgvInput()));
');
    }

    public function __destruct()
    {
        $this->clean($this->tmp);
    }

    public function viewsPath(): string
    {
        return $this->tmp.'/views';
    }

    /** @return array<string, string> */
    public function environment(): array
    {
        $env = [];
        foreach ((array) ($this->config['provider']['environment'] ?? []) as $name => $value) {
            $env[(string) $name] = $this->resolve((string) $name, (string) $value);
        }

        return $env;
    }

    /**
     * @param  list<string>|null  $keys
     * @return array<string, mixed> config values by dotted key, read in a fresh process
     */
    public function resolvedConfig(?array $keys = null): array
    {
        $keys ??= [
            'session.driver', 'cache.default', 'logging.default', 'queue.default', 'warden-kobo.files.proofs_disk',
            'livewire.temporary_file_upload.disk', 'database.connections.pgsql.sslmode', 'database.connections.pgsql.connect_timeout',
            'database.connections.pgsql.resume_retry_timeout', 'app.debug', 'app.url', 'view.relative_hash', 'view.check_cache_timestamps',
            'warden-kobo.judge.max_accounts', 'warden-kobo.judge.access_until',
        ];
        $script = '$app = require "bootstrap/app.php"; $app->useEnvironmentPath('.var_export($this->tmp.'/env', true).'); $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo json_encode(array_combine('
            .var_export($keys, true).', array_map(fn ($k) => config($k), '.var_export($keys, true).')));';
        $p = $this->process(['php', '-d', 'display_errors=stderr', '-r', 'require "vendor/autoload.php"; '.$script]);
        $p->run();
        if (! $p->isSuccessful()) {
            throw new \RuntimeException('The app did not boot with the deploy environment: '.$p->getErrorOutput().$p->getOutput());
        }

        return (array) json_decode($p->getOutput(), true, 512, JSON_THROW_ON_ERROR);
    }

    /** @return array{exit: int, out: string, cached: array<string, mixed>} */
    public function cacheConfig(): array
    {
        $r = $this->artisan('config:cache');
        $file = $this->tmp.'/config.php';

        return ['exit' => $r['exit'], 'out' => $r['out'], 'cached' => is_file($file) ? (array) require $file : []];
    }

    /** @return array{exit: int, out: string} */
    public function artisan(string $command): array
    {
        $p = $this->process(array_merge(['php', $this->tmp.'/artisan.php'], explode(' ', $command), ['--no-ansi']));
        $p->run();

        return ['exit' => (int) $p->getExitCode(), 'out' => $p->getOutput().$p->getErrorOutput()];
    }

    /** @param list<string> $command */
    private function process(array $command): Process
    {
        $env = $this->environment() + [];
        $env['APP_KEY'] = 'base64:'.base64_encode(str_repeat('k', 32));
        $env['APP_CONFIG_CACHE'] = $this->tmp.'/config.php';
        $env['APP_ROUTES_CACHE'] = $this->tmp.'/routes.php';
        $env['APP_EVENTS_CACHE'] = $this->tmp.'/events.php';
        $env['VIEW_COMPILED_PATH'] = $this->viewsPath();
        $env['PATH'] = (string) getenv('PATH');
        $env['HOME'] = (string) getenv('HOME');

        // `false` replaces the parent's variables (DB_DATABASE of the test run and the rest), so only the deploy environment applies.
        return new Process($command, $this->appPath, $env + ['PHP_INI_SCAN_DIR' => (string) getenv('PHP_INI_SCAN_DIR')], null, 300);
    }

    private function resolve(string $name, string $value): string
    {
        if (str_starts_with($value, 'bref-ssm:')) {
            return $name === 'APP_KEY' ? 'base64:'.base64_encode(str_repeat('k', 32)) : 'placeholder-secret-'.strtolower($name);
        }
        $value = str_replace('${sls:stage}', $this->stage, $value);
        $value = (string) preg_replace_callback('/\$\{param:(\w+)\}/', fn ($m) => (string) ($this->config['params']['default'][$m[1]] ?? ''), $value);
        if (str_contains($value, '${construct:')) {
            return 'resolved-by-aws-'.strtolower($name);
        }

        return $value;
    }

    private function clean(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir.'/'.$entry;
            is_dir($path) ? $this->clean($path) : unlink($path);
        }
        rmdir($dir);
    }
}
