<?php

declare(strict_types=1);

/**
 * R20.22 (task 9B.12): .kiro/settings/mcp.json holds commands, flags and ${ENV} references only,
 * and nothing that looks like a credential.
 */
function mcpSettingsViolations(array $config): array
{
    $bad = [];
    $walk = function (mixed $node, string $path) use (&$walk, &$bad): void {
        if (is_array($node)) {
            foreach ($node as $k => $v) {
                $walk($v, $path . '/' . $k);
            }

            return;
        }
        if (! is_string($node)) {
            $bad[] = "$path: not a string";

            return;
        }
        $isEnv = (bool) preg_match('/^\$\{[A-Z][A-Z0-9_]*\}$/', $node);
        $isCmd = (bool) preg_match('/^(-{1,2}[A-Za-z][A-Za-z0-9-]*|@?[A-Za-z0-9][A-Za-z0-9._\/:-]*(@[0-9][0-9A-Za-z.\-]*)?)$/', $node);
        if (! $isEnv && ! $isCmd) {
            $bad[] = "$path: not a command, flag or env reference";
        }
        if (! $isEnv && (
            preg_match('#://#', $node)
            || preg_match('/(sk-|ghp_|xox[bp]-|AKIA|eyJ)[A-Za-z0-9_\-]{8,}/', $node)
            || preg_match('/(password|secret|token|apikey|api_key)=/i', $node)
            || (strlen($node) >= 32 && preg_match('/^[A-Za-z0-9+\/_=\-]+$/', $node) && preg_match('/\d/', $node))
        )) {
            $bad[] = "$path: looks like a credential";
        }
    };
    $walk($config['mcpServers'] ?? [], 'mcpServers');

    return $bad;
}

function mcpSettings(): array
{
    $file = dirname(__DIR__, 5) . '/.kiro/settings/mcp.json';

    return json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
}

it('declares exactly the four servers', function () {
    expect(array_keys(mcpSettings()['mcpServers']))
        ->toBe(['laravel-boost', 'postgres-readonly', 'playwright', 'warden']);
});

it('passes the credential scan', function () {
    expect(mcpSettingsViolations(mcpSettings()))->toBe([]);
});

it('gives postgres-readonly its URL only from WK_MCP_DATABASE_URL', function () {
    expect(mcpSettings()['mcpServers']['postgres-readonly']['args'])->toContain('${WK_MCP_DATABASE_URL}');
});

it('scanner rejects credentials and literal URLs', function (string $arg) {
    expect(mcpSettingsViolations(['mcpServers' => ['x' => ['args' => [$arg]]]]))->not->toBe([]);
})->with([
    'password url' => 'postgresql://wk_mcp:hunter2@db.example/app',
    'plain url' => 'postgresql://db.example/app',
    'token value' => '--token=abc123',
    'github token' => 'ghp_abcdefghijklmnop1234',
    'long opaque' => 'a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8',
    'partial env' => 'prefix${WK_X}',
    'lowercase env' => '${wk_x}',
]);
