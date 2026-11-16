<?php

declare(strict_types=1);

namespace WardenKobo\Console;

use Illuminate\Console\Command;
use WardenKobo\Auth\ConnectionTokens;
use WardenKobo\Auth\WkUser;

/** Testing only: prints a connection token for a judge so end-to-end runs can use the real MCP endpoint. */
final class TestingTokenCommand extends Command
{
    protected $signature = 'warden:testing-token {judge : The judge name} {ability : For example mcp:app-name} {--name=E2E client}';

    protected $description = 'Testing only: issue a connection token for a judge and print it';

    public function handle(): int
    {
        if (! app()->environment('testing')) {
            $this->error('This command only runs when APP_ENV=testing.');

            return self::FAILURE;
        }
        $user = WkUser::query()->where('kind', 'judge')->whereRaw('lower(name) = ?', [mb_strtolower((string) $this->argument('judge'))])->first();
        if ($user === null) {
            $this->error('No such judge.');

            return self::FAILURE;
        }
        $this->line(ConnectionTokens::issue($user, (string) $this->option('name'), (string) $this->argument('ability'))['plain']);

        return self::SUCCESS;
    }
}
