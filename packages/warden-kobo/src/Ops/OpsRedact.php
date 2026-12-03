<?php

declare(strict_types=1);

namespace WardenKobo\Ops;

use WardenKobo\Mcp\Audit\Redactor;

/** Everything the panel prints that is free text or JSON goes through here first: keys, links, bearer strings and short digit runs. */
final class OpsRedact
{
    public static function text(string $text): string
    {
        $text = Redactor::scrub($text);

        return (string) preg_replace('/(?<!\d)\d{4,8}(?!\d)/', '[hidden]', $text);
    }

    /** A jsonb column value (string or already decoded) as redacted, pretty-printed JSON. */
    public static function json(mixed $value): string
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = $decoded ?? $value;
        }
        if (! is_array($value)) {
            return $value === null ? '' : self::text((string) $value);
        }
        $clean = Redactor::redact($value);

        return self::text((string) json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }
}
