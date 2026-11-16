<?php

declare(strict_types=1);

use WardenKobo\Deploy\ParameterStore;
use WardenKobo\Deploy\SecretGenerator;
use WardenKobo\Deploy\SecretsProvisioner;

// 10.6f (R28.2, R28.5, R28.7): the deploy creates each secret once, as an SSM SecureString, and prints it once.

final class MemoryStore implements ParameterStore
{
    /** @var array<string, string> */
    public array $params = [];

    public int $writes = 0;

    public function exists(string $name): bool
    {
        return isset($this->params[$name]);
    }

    public function putSecure(string $name, string $value): void
    {
        if (isset($this->params[$name])) {
            throw new RuntimeException('overwrite refused');
        }
        $this->params[$name] = $value;
        $this->writes++;
    }
}

it('makes a 10 character code from an alphabet without look-alike characters', function () {
    foreach (range(1, 300) as $_) {
        $code = SecretGenerator::code();
        expect($code)->toHaveLength(10)->and($code)->toMatch('/^[ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789]{10}$/');
    }
    expect(SecretGenerator::code())->not->toBe(SecretGenerator::code());
    expect(SecretGenerator::ALPHABET)->not->toMatch('/[01OIlo]/');
});

it('makes a Laravel app key and a long database password', function () {
    $key = SecretGenerator::appKey();
    expect($key)->toStartWith('base64:')->and(strlen((string) base64_decode(substr($key, 7), true)))->toBe(32);
    expect(SecretGenerator::databasePassword())->toHaveLength(40)->toMatch('/^[A-Za-z0-9]{40}$/');
});

it('picks the generator from the name of the secret', function () {
    expect(SecretGenerator::forName('APP_KEY'))->toStartWith('base64:')
        ->and(SecretGenerator::forName('DB_PASSWORD'))->toHaveLength(40)
        ->and(SecretGenerator::forName('JUDGE_ACCESS_CODE'))->toHaveLength(10)
        ->and(SecretGenerator::forName('STAFF_PASSWORD_ORIGIN'))->toHaveLength(10);
});

it('finds the secrets a serverless.yml reads from SSM and resolves the stage', function () {
    $refs = SecretsProvisioner::refsIn([
        'provider' => ['environment' => ['APP_KEY' => 'bref-ssm:/warden-kobo/x/${sls:stage}/APP_KEY', 'APP_ENV' => 'production']],
        'functions' => ['artisan' => ['environment' => ['STAFF_PASSWORD_A' => 'bref-ssm:/warden-kobo/x/${sls:stage}/STAFF_PASSWORD_A']]],
    ], 'prod');

    expect($refs)->toBe(['APP_KEY' => '/warden-kobo/x/prod/APP_KEY', 'STAFF_PASSWORD_A' => '/warden-kobo/x/prod/STAFF_PASSWORD_A']);
});

it('creates every missing secret once and hands each value back once', function () {
    $store = new MemoryStore();
    $refs = ['APP_KEY' => '/p/APP_KEY', 'JUDGE_ACCESS_CODE' => '/p/JUDGE_ACCESS_CODE', 'STAFF_PASSWORD_A' => '/p/STAFF_PASSWORD_A'];

    $created = (new SecretsProvisioner($store))->ensure($refs);

    expect(array_keys($created))->toBe(['APP_KEY', 'JUDGE_ACCESS_CODE', 'STAFF_PASSWORD_A'])
        ->and($store->writes)->toBe(3)
        ->and($store->params['/p/JUDGE_ACCESS_CODE'])->toBe($created['JUDGE_ACCESS_CODE']);
});

it('changes nothing on the second run and reveals nothing', function () {
    $store = new MemoryStore();
    $refs = ['JUDGE_ACCESS_CODE' => '/p/JUDGE_ACCESS_CODE', 'STAFF_PASSWORD_A' => '/p/STAFF_PASSWORD_A'];
    $first = (new SecretsProvisioner($store))->ensure($refs);
    $snapshot = $store->params;

    $second = (new SecretsProvisioner($store))->ensure($refs);

    expect($second)->toBe([])->and($store->params)->toBe($snapshot)->and($store->writes)->toBe(2);
    expect(json_encode($second))->not->toContain($first['JUDGE_ACCESS_CODE']);
});
