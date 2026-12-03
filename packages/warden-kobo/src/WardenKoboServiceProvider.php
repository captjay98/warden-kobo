<?php

declare(strict_types=1);

namespace WardenKobo;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Console\McpRoleCommand;
use WardenKobo\Console\OwnerCommand;
use WardenKobo\Console\StdioMcpCommand;
use WardenKobo\Console\SweepCommand;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Mcp\Context\TokenToolContextFactory;
use WardenKobo\Mcp\Context\ToolContextFactory;
use WardenKobo\Mcp\Http\Pipeline;
use WardenKobo\Mcp\Servers\WardenStdioServer;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\JudgeSignup;

final class WardenKoboServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/warden-kobo.php', 'warden-kobo');

        // A database that can pause: connect timeout and one retry on a resume-shaped error (design 16.2).
        $this->app->bind('db.connector.pgsql', fn () => new \WardenKobo\Database\ResumeAwarePostgresConnector());

        // Break It needs the app's adapter (a funded demo deal of its own kind and a payout-account swap).
        $this->app->bind(\WardenKobo\Demo\BreakIt::class, fn ($app) => new \WardenKobo\Demo\BreakIt($app->make(\WardenKobo\Workspace\Engine::class), $app->make(\WardenKobo\Demo\BreakItAdapter::class), new \WardenKobo\Demo\NaiveWalletService()));

        // The read-only connection (design 14): the default connection's settings under the wk_mcp role.
        $this->app->booted(function (): void {
            $config = $this->app['config'];
            $name = (string) $config->get('warden-kobo.mcp.readonly_connection', 'wk_mcp');
            if ($config->get("database.connections.{$name}") === null) {
                $base = (array) $config->get('database.connections.'.$config->get('database.default'), []);
                $config->set("database.connections.{$name}", array_replace($base, [
                    'username' => $config->get('warden-kobo.mcp.readonly_username'),
                    'password' => $config->get('warden-kobo.mcp.readonly_password'),
                ]));
            }
        });

        // Tokens only: no cookie or session ever authenticates an MCP call (R20.13).
        $this->app['config']->set('sanctum.stateful', []);

        $this->app->singleton(\WardenKobo\Ops\OpsRegistry::class);

        $this->app->bindIf(ToolContextFactory::class, TokenToolContextFactory::class);

        $this->app->bind(JudgeSignup::class, fn ($app) => new JudgeSignup(
            $app->bound(JudgeSignup::REAL_CLOCK) ? $app->make(JudgeSignup::REAL_CLOCK) : new SystemClock(),
        ));

        $this->app->bind(DeadlineSweeper::class, fn ($app) => new DeadlineSweeper(
            new SystemClock(),
            $app->bound(PayoutAccountResolver::class) ? $app->make(PayoutAccountResolver::class) : null,
        ));
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(dirname(__DIR__).'/database/migrations');
        $this->loadViewsFrom(dirname(__DIR__).'/resources/views', 'wk');
        $this->loadTranslationsFrom(dirname(__DIR__).'/resources/lang', 'wk');
        $this->loadRoutesFrom(dirname(__DIR__).'/routes/webhooks.php');
        $this->loadRoutesFrom(dirname(__DIR__).'/routes/judge.php');
        $this->loadRoutesFrom(dirname(__DIR__).'/routes/demo.php');
        $this->loadRoutesFrom(dirname(__DIR__).'/routes/accounts.php');
        if ((bool) config('warden-kobo.ops.enabled', true)) {
            $this->loadRoutesFrom(dirname(__DIR__).'/routes/ops.php');
        }

        // Behind CloudFront an https APP_URL is the public address (design 16.1).
        \WardenKobo\Http\ForceAppUrl::apply($this->app['url'], (string) config('app.url'));

        // On Lambda the views compiled at build time live in a read-only directory; copy them into the writable compiled path.
        \WardenKobo\View\WarmViewCache::apply($this->app['files'], (string) config('warden-kobo.views.warm_from', ''), (string) config('view.compiled'));

        $this->app['router']->aliasMiddleware('wk-ops', \WardenKobo\Ops\Http\OpsAccessMiddleware::class);
        $this->app['router']->aliasMiddleware('judge-mode', \WardenKobo\Http\Middleware\JudgeMode::class);

        // R21.7: creating, claiming, accepting and being a party need a member whose phone is verified.
        Gate::define('verified-member', fn (object $user): bool => ($user->kind ?? null) === 'member' && ($user->phone_verified_at ?? null) !== null);

        // The reviewed list (design 19.10c). Each app registers its own server beside this one.
        WardenStdioServer::registerAs('warden', WardenStdioServer::REVIEWED_TOOLS);

        // Break It's naive MCP server (design 19.12), mounted after every provider has booted so the app's flag is read.
        $this->app->booted(function (): void {
            if ((bool) config('warden-kobo.demo.naive_mcp') && $this->app->bound(\WardenKobo\Demo\Hostile\HostileScript::class)) {
                \Laravel\Mcp\Facades\Mcp::web(\WardenKobo\Demo\Hostile\NaiveMcpServer::PATH, \WardenKobo\Demo\Hostile\NaiveMcpServer::class)
                    ->middleware(Pipeline::for(\WardenKobo\Demo\Hostile\NaiveMcpServer::ABILITY));
            }
        });

        // Stage 5 of the MCP pipeline (design 19.6): per token, per minute.
        RateLimiter::for(Pipeline::RATE_LIMITER, function (Request $request): Limit {
            $token = $request->user()?->currentAccessToken();
            $user = $request->user();
            // A member has one connection at a time, so the limit follows the member and regenerating a token resets nothing (R29.4).
            $key = $user !== null && ($user->kind ?? null) === 'member' ? 'mcp:member:'.$user->getAuthIdentifier()
                : (is_object($token) && method_exists($token, 'getKey') ? 'token:'.$token->getKey() : 'ip:'.$request->ip());

            return Limit::perMinute((int) config('warden-kobo.mcp.rate_per_minute', 60))->by($key);
        });

        // The package's Livewire components, for the apps' pages (design 18.6).
        if (class_exists(\Livewire\Livewire::class)) {
            \Livewire\Livewire::component('wk-code-reveal', \WardenKobo\Livewire\CodeReveal::class);
            \Livewire\Livewire::component('wk-console', \WardenKobo\Livewire\Console::class);
            \Livewire\Livewire::component('wk-connect-ai', \WardenKobo\Livewire\ConnectAi::class);
            \Livewire\Livewire::component('wk-ai-activity', \WardenKobo\Livewire\AiActivity::class);
            \Livewire\Livewire::component('wk-break-it', \WardenKobo\Livewire\BreakItDrawer::class);
            \Livewire\Livewire::component('wk-console-state', \WardenKobo\Livewire\ConsoleState::class);
            \Livewire\Livewire::component('wk-sign-up', \WardenKobo\Livewire\SignUp::class);
            \Livewire\Livewire::component('wk-sign-in', \WardenKobo\Livewire\SignIn::class);
            \Livewire\Livewire::component('wk-verify-phone', \WardenKobo\Livewire\VerifyPhone::class);
            \Livewire\Livewire::component('wk-profile', \WardenKobo\Livewire\Profile::class);
            // Livewire's update requests re-run this, so every component action stays inside the judge's workspace.
            \Livewire\Livewire::addPersistentMiddleware([\WardenKobo\Http\Middleware\RefuseBearerOnApproval::class, \WardenKobo\Http\Middleware\WorkspaceFromSession::class, \WardenKobo\Http\Middleware\SweepOnRead::class]);
        }

        if ($this->app->runningInConsole()) {
            $this->commands([SweepCommand::class, OwnerCommand::class, McpRoleCommand::class, StdioMcpCommand::class, \WardenKobo\Console\TestingTokenCommand::class, \WardenKobo\Console\LiveCommand::class, \WardenKobo\Console\MemberCommand::class, \WardenKobo\Console\GrantCommand::class, \WardenKobo\Console\GrantsCommand::class, \WardenKobo\Console\StaffCommand::class]);
        }
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('warden:sweep')->hourly());
    }
}
