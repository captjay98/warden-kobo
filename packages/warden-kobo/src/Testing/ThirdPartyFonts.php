<?php

declare(strict_types=1);

namespace WardenKobo\Testing;

/**
 * R19.9: no third-party font host in rendered HTML or built CSS. Fonts are self-hosted, so any absolute URL in a font-bearing
 * context (a stylesheet link, @import, @font-face src, or a known font CDN anywhere) is a violation unless its host is allowed.
 */
final class ThirdPartyFonts
{
    private const KNOWN = ['fonts.googleapis.com', 'fonts.gstatic.com', 'use.typekit.net', 'fonts.bunny.net', 'fast.fonts.net', 'cloud.typography.com', 'use.fontawesome.com'];

    /**
     * @param  list<string>  $allowedHosts  hosts that are the app's own (e.g. its asset host)
     * @return list<string>
     */
    public static function violations(string $text, array $allowedHosts = []): array
    {
        $found = [];
        foreach (self::KNOWN as $host) {
            if (stripos($text, $host) !== false) {
                $found[] = $host;
            }
        }
        $contexts = [
            '/@import\s+(?:url\()?["\']?(https?:)?\/\/([^\/"\')\s]+)/i',
            '/@font-face[^}]*?url\(["\']?(https?:)?\/\/([^\/"\')\s]+)/is',
            '/<link[^>]*rel=["\']stylesheet["\'][^>]*href=["\'](https?:)?\/\/([^\/"\']+)/i',
            '/<link[^>]*href=["\'](https?:)?\/\/([^\/"\']+)[^>]*rel=["\']stylesheet["\']/i',
            '/<script[^>]*src=["\'](https?:)?\/\/(use\.typekit\.net|[^\/"\']*font[^\/"\']*)/i',
        ];
        foreach ($contexts as $pattern) {
            if (preg_match_all($pattern, $text, $m, PREG_SET_ORDER)) {
                foreach ($m as $hit) {
                    if (! in_array($hit[2], $allowedHosts, true)) {
                        $found[] = $hit[2];
                    }
                }
            }
        }

        return array_values(array_unique($found));
    }
}
