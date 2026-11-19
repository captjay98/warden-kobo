<?php

declare(strict_types=1);

/**
 * One concurrent worker for the P5/P6 tests: boots the package in its own PHP process, waits at a start gate (a file that
 * appears), runs one action against the shared Postgres database and prints a single JSON line.
 *
 * usage: php worker.php '<json spec>'
 */

use Carbon\CarbonImmutable;
use Orchestra\Testbench\Foundation\Application;
use WardenKobo\Clock\FakeClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Tests\Support\ArrayPayoutAccountResolver;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\Warden;
use WardenKobo\WardenKoboServiceProvider;

require __DIR__.'/../bootstrap.php';

$spec = json_decode($argv[1] ?? '{}', true, 512, JSON_THROW_ON_ERROR);

$app = Application::create(options: ['extra' => ['providers' => [WardenKoboServiceProvider::class]]]);
(function ($app): void {
    $app['config']->set('database.default', 'pgsql');
    $app['config']->set('database.connections.pgsql', [
        'driver' => 'pgsql',
        'host' => getenv('DB_HOST') ?: '127.0.0.1',
        'port' => getenv('DB_PORT') ?: '5432',
        'database' => getenv('DB_DATABASE') ?: 'wk_package_test',
        'username' => getenv('DB_USERNAME') ?: 'postgres',
        'password' => getenv('DB_PASSWORD') ?: 'postgres',
        'charset' => 'utf8',
        'prefix' => '',
        'search_path' => 'public',
        'sslmode' => 'prefer',
    ]);
    $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    Illuminate\Support\Facades\DB::purge();
})($app);

$clock = new FakeClock(CarbonImmutable::parse($spec['now']));
$app->instance(WardenKobo\Workspace\Engine::BASE_CLOCK, $clock);
$resolver = new ArrayPayoutAccountResolver($spec['fingerprints'] ?? []);

// Connect before the gate so the race is on the work, not on process start.
Illuminate\Support\Facades\DB::select('select 1');
$deadline = microtime(true) + 15;
while (! file_exists($spec['gate'])) {
    if (microtime(true) > $deadline) {
        fwrite(STDOUT, json_encode(['error' => 'gate timeout'])."\n");
        exit(1);
    }
    usleep(200);
}

try {
    $result = match ($spec['action']) {
        'sweep' => (new DeadlineSweeper($clock, $resolver))->sweep(),
        // Sweep-on-read (R27.1, R27.7): the same call the SweepOnRead middleware makes for the deals a request shows.
        'sweep_read' => ['deals' => (new DeadlineSweeper($clock, $resolver))->sweepDeals(WardenKobo\Workspace\Workspace::findOrFail($spec['workspace']), $spec['ids'], 50)],
        // A person's event, which sweeps that deal first (R27.2).
        'person' => (new Escrow($spec['workspace'], $clock, $resolver))->applyAsPerson($spec['deal'], EscrowEvent::from($spec['event']), $spec['role'], (int) ($spec['user'] ?? 1), $spec['key']),
        'apply' => (new Escrow($spec['workspace'], $clock, $resolver))->apply($spec['deal'], EscrowEvent::from($spec['event']), $spec['role'], $spec['key'], $spec['input'] ?? []),
        'approve', 'cancel_draft' => (function () use ($spec, $clock): array {
            $row = Illuminate\Support\Facades\DB::table('warden_drafts')->where('id', $spec['draft'])->first();
            $draft = new Draft((int) $row->id, (int) $row->workspace_id, $row->token, json_decode($row->payload, true), $row->payload_hash, $row->proposer_ref, CarbonImmutable::parse($row->expires_at));
            $warden = new Warden($spec['workspace'], $clock);
            if ($spec['action'] === 'approve') {
                return ['deal' => $warden->approve($draft, $draft->payloadHash, 'a')->id];
            }
            $warden->cancelDraft($draft, 'p', $spec['key']);

            return ['cancelled' => true];
        })(),
        'totals_add' => (function () use ($spec): array {
            WardenKobo\Heist\Totals::add((int) $spec['tried'], (int) $spec['stolen_minor']);

            return ['added' => true];
        })(),
        'claim' => ['draft_ref' => app(WardenKobo\Invites\Invites::class)->claim(WardenKobo\Auth\WkUser::query()->findOrFail($spec['user']), $spec['token'])],
        default => throw new InvalidArgumentException('unknown action'),
    };
    fwrite(STDOUT, json_encode(['ok' => true, 'result' => $result])."\n");
} catch (Throwable $e) {
    fwrite(STDOUT, json_encode(['ok' => false, 'error' => $e::class, 'message' => $e->getMessage()])."\n");
}
