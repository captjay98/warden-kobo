<?php

declare(strict_types=1);

namespace WardenKobo\Warden;

/** The 12-character Crockford base32 handle tools use for a draft. Not a capability (design 19.5). */
final class DraftRef
{
    public static function generate(): string
    {
        $alphabet = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';
        $ref = '';
        for ($i = 0; $i < 12; $i++) {
            $ref .= $alphabet[random_int(0, 31)];
        }

        return $ref;
    }
}
