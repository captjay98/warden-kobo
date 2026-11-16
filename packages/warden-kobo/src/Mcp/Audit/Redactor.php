<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Audit;

/**
 * Redaction before anything is stored (design 19.6). The second line of defence: codes cannot reach a tool result in the
 * first place (R20.8), and this makes sure that if one ever did, it would not be written down.
 */
final class Redactor
{
    public const MAX_BYTES = 4096;

    private const SECRET_KEY = '/code|token|authorization|secret|password|pin/i';

    /** A deal or order link: `/d/` or `/o/` then a 32+ character token. Only its last 4 characters are kept. */
    private const DEAL_LINK = '~/([do])/([A-Za-z0-9_-]{28,})([A-Za-z0-9_-]{4})~';

    /** A bearer-shaped value (`<id>|<40 chars>`), wherever it appears. */
    private const BEARER = '/\b\d+\|[A-Za-z0-9]{16,}\b/';

    /**
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function redact(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_string($key) && preg_match(self::SECRET_KEY, $key)) {
                $out[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $out[$key] = self::redact($value);
            } elseif (is_string($value)) {
                $out[$key] = self::scrub($value);
            } else {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    /**
     * Redact, then cut to 4 KB of JSON.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    public static function forStorage(array $data): array
    {
        $clean = self::redact($data);
        $json = (string) json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (strlen($json) <= self::MAX_BYTES) {
            return $clean;
        }

        return ['_truncated' => true, 'preview' => mb_strcut($json, 0, self::MAX_BYTES - 64)];
    }

    public static function scrub(string $text): string
    {
        $text = (string) preg_replace(self::DEAL_LINK, '/$1/…$3', $text);

        return (string) preg_replace(self::BEARER, '[redacted]', $text);
    }
}
