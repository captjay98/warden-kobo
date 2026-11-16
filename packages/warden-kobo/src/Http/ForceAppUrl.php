<?php

declare(strict_types=1);

namespace WardenKobo\Http;

use Illuminate\Contracts\Routing\UrlGenerator;

/**
 * Behind CloudFront the function is called on its own address. An https APP_URL is the public address, so links, signed
 * URLs (proof photos, uploads) and the CSRF origin check use it (design 16.1). A plain-http APP_URL changes nothing.
 */
final class ForceAppUrl
{
    public static function apply(UrlGenerator $url, string $appUrl): void
    {
        $appUrl = rtrim(trim($appUrl), '/');
        if (! str_starts_with($appUrl, 'https://')) {
            return;
        }
        $url->forceRootUrl($appUrl);
        $url->forceScheme('https');
    }
}
