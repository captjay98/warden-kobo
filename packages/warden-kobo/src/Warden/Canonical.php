<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

use JsonException;

/**
 * Canonical payload encoding (design 5.1): keys sorted recursively, lists keep
 * their order, compact UTF-8 JSON without escaped slashes or unicode escapes.
 * Floats and non-finite numbers are refused so the bytes, and so the hash,
 * never depend on float formatting.
 */
final class Canonical
{
    /** @param array<mixed> $payload */
    public static function encode(array $payload): string
    {
        try {
            return json_encode(
                self::normalise($payload, '$'),
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $e) {
            throw new NonCanonicalPayloadException('Payload cannot be encoded: '.$e->getMessage(), 0, $e);
        }
    }

    /** @param array<mixed> $payload */
    public static function hash(array $payload): string
    {
        return hash('sha256', self::encode($payload));
    }

    private static function normalise(mixed $value, string $path): mixed
    {
        if ($value === null || is_bool($value) || is_int($value) || is_string($value)) {
            return $value;
        }

        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                $out[$key] = self::normalise($item, $path.'.'.$key);
            }
            if (! array_is_list($out)) {
                ksort($out, SORT_STRING);
            }

            return $out;
        }

        throw new NonCanonicalPayloadException(
            'Non-canonical value ('.get_debug_type($value).') at '.$path.'; amounts and counts must be integers.',
        );
    }
}
