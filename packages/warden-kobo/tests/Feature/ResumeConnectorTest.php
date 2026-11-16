<?php

declare(strict_types=1);

use Illuminate\Database\Connectors\ConnectionFactory;
use Illuminate\Support\Facades\DB;
use WardenKobo\Database\ResumeAwarePostgresConnector;
use WardenKobo\Database\ResumeError;

// 10.6d (R18.5, design 16.2): an Aurora cluster that paused wakes up on the first connection. The connector retries once on a
// resume-shaped error and surfaces every other failure, and a second failure, at once. Tests run on real PostgreSQL.

/** Fails the first `$failures` attempts with the given message, then really connects. */
final class FlakyConnector extends ResumeAwarePostgresConnector
{
    public int $calls = 0;

    /** @var list<string> */
    public array $dsns = [];

    public function __construct(private readonly int $failures, private readonly string $message = 'SQLSTATE[08006] [7] connection to server at "db.example" (10.0.0.1), port 5432 failed: timeout expired')
    {
    }

    protected function openOnce(string $dsn, ?string $username, #[\SensitiveParameter] ?string $password, array $options): PDO
    {
        $this->calls++;
        $this->dsns[] = $dsn;
        if ($this->calls <= $this->failures) {
            throw new PDOException($this->message);
        }

        return parent::openOnce($dsn, $username, $password, $options);
    }
}

function wkPgsqlConfig(array $extra = []): array
{
    return array_replace((array) config('database.connections.pgsql'), $extra);
}

it('is the connector Laravel uses for pgsql', function () {
    expect(app(ConnectionFactory::class)->createConnector(['driver' => 'pgsql']))->toBeInstanceOf(ResumeAwarePostgresConnector::class);
});

it('retries once when the first connection fails the way a resuming cluster does', function () {
    $connector = new FlakyConnector(1);

    $pdo = $connector->connect(wkPgsqlConfig());

    expect($connector->calls)->toBe(2)->and($pdo->query('select 1')->fetchColumn())->toBe(1);
});

it('surfaces the second failure as it is, after exactly one retry', function () {
    $connector = new FlakyConnector(5);

    expect(fn () => $connector->connect(wkPgsqlConfig()))->toThrow(PDOException::class, 'timeout expired');
    expect($connector->calls)->toBe(2);
});

it('does not retry a failure that is not about resuming', function (string $message) {
    $connector = new FlakyConnector(1, $message);

    expect(fn () => $connector->connect(wkPgsqlConfig()))->toThrow(PDOException::class);
    expect($connector->calls)->toBe(1);
})->with([
    'wrong password' => 'SQLSTATE[08006] [7] connection to server at "db" failed: FATAL:  password authentication failed for user "x"',
    'no such database' => 'SQLSTATE[08006] [7] connection to server at "db" failed: FATAL:  database "nope" does not exist',
    'syntax' => 'SQLSTATE[42601]: Syntax error',
]);

it('recognises the resume-shaped errors', function (string $message) {
    expect(ResumeError::matches(new PDOException($message)))->toBeTrue();
})->with([
    'timeout' => 'connection to server at "x" (1.2.3.4), port 5432 failed: timeout expired',
    'starting up' => 'SQLSTATE[57P03]: Cannot connect now: 7 FATAL:  the database system is starting up',
    'refused' => 'connection to server at "x", port 5432 failed: Connection refused',
    'closed' => 'server closed the connection unexpectedly',
    'timed out' => 'connection to server at "x", port 5432 failed: Connection timed out',
]);

it('puts the connect timeout and the SSL mode in the DSN, and shortens the retry', function () {
    $connector = new FlakyConnector(1);
    $connector->connect(wkPgsqlConfig(['connect_timeout' => 30, 'sslmode' => 'prefer', 'resume_retry_timeout' => 20]));

    expect($connector->dsns[0])->toContain('connect_timeout=30')->toContain('sslmode=prefer')
        ->and($connector->dsns[1])->toContain('connect_timeout=20')->not->toContain('connect_timeout=30');
});

it('serves a query on a connection that failed once', function () {
    app()->bind('db.connector.pgsql', fn () => new FlakyConnector(1));
    DB::purge();

    expect(DB::selectOne('select 1 as ok')->ok)->toBe(1);
});
