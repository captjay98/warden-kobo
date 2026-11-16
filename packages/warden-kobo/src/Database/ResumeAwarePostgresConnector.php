<?php

declare(strict_types=1);

namespace WardenKobo\Database;

use Illuminate\Database\Connectors\PostgresConnector;
use PDO;
use Throwable;

/**
 * Laravel's pgsql connector plus two things for a database that can pause (design 16.2, R18.5):
 * a `connect_timeout` in the DSN, and one retry when the first attempt fails the way a resuming cluster does.
 * The retry waits at most `resume_retry_timeout` seconds so both attempts fit inside the function's timeout.
 */
class ResumeAwarePostgresConnector extends PostgresConnector
{
    public function createConnection($dsn, array $config, array $options)
    {
        [$username, $password] = [$config['username'] ?? null, $config['password'] ?? null];
        try {
            return $this->openOnce((string) $dsn, $username, $password, $options);
        } catch (Throwable $e) {
            if (! ResumeError::matches($e)) {
                throw $e;
            }
            $retry = (int) ($config['resume_retry_timeout'] ?? 0);
            if ($retry > 0) {
                $dsn = (string) preg_replace('/connect_timeout=\d+/', 'connect_timeout='.$retry, (string) $dsn);
            }

            return $this->openOnce((string) $dsn, $username, $password, $options);
        }
    }

    protected function openOnce(string $dsn, ?string $username, #[\SensitiveParameter] ?string $password, array $options): PDO
    {
        return $this->createPdoConnection($dsn, $username, $password, $options);
    }

    protected function getDsn(array $config)
    {
        $dsn = parent::getDsn($config);
        if (isset($config['connect_timeout']) && (int) $config['connect_timeout'] > 0) {
            $dsn .= ';connect_timeout='.(int) $config['connect_timeout'];
        }

        return $dsn;
    }
}
