<?php

declare(strict_types=1);

namespace WardenKobo\Deploy;

/** Generates the deploy secrets with random_int / random_bytes only. */
final class SecretGenerator
{
    /** No 0, O, 1, I, l or o: a person reads these off a screen and types them (R28.5). */
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';

    public const CODE_LENGTH = 10;

    public static function code(): string
    {
        return self::pick(self::ALPHABET, self::CODE_LENGTH);
    }

    public static function appKey(): string
    {
        return 'base64:'.base64_encode(random_bytes(32));
    }

    /** Letters and digits only, so it is safe in a connection string and in a SQL statement. */
    public static function databasePassword(): string
    {
        return self::pick('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789', 40);
    }

    public static function forName(string $name): string
    {
        return match (true) {
            $name === 'APP_KEY' => self::appKey(),
            $name === 'DB_PASSWORD' => self::databasePassword(),
            default => self::code(),
        };
    }

    private static function pick(string $alphabet, int $length): string
    {
        $out = '';
        $max = strlen($alphabet) - 1;
        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, $max)];
        }

        return $out;
    }
}
