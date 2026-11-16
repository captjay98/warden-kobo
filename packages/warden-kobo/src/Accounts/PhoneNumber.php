<?php

declare(strict_types=1);

namespace WardenKobo\Accounts;

use Stringable;

/**
 * A phone number in E.164 form (design 20.3). Spaces, dashes, dots and brackets are dropped; a leading `0` becomes the
 * default country's dialling prefix (Nigeria, `warden-kobo.accounts.country`); `+` or a country prefix passes through.
 */
final class PhoneNumber implements Stringable
{
    /** Dialling prefixes of the countries the sandbox knows; the default country is configuration. */
    private const DIALLING = ['NG' => '234', 'GH' => '233', 'KE' => '254', 'ZA' => '27'];

    private function __construct(private readonly string $e164)
    {
    }

    /** @throws InvalidPhoneException */
    public static function parse(string $typed): self
    {
        $clean = (string) preg_replace('/[\s\-().]/', '', $typed);
        if (preg_match('/^\+?\d+$/', $clean) !== 1) {
            throw new InvalidPhoneException('A phone number has digits only, with an optional + at the start.');
        }
        $plus = $clean[0] === '+';
        $digits = $plus ? substr($clean, 1) : $clean;
        if (strlen($digits) < 8 || strlen($digits) > 15) {
            throw new InvalidPhoneException('A phone number has 8 to 15 digits.');
        }
        if (! $plus && $digits[0] === '0') {
            $country = (string) config('warden-kobo.accounts.country', 'NG');
            $digits = (self::DIALLING[$country] ?? self::DIALLING['NG']).substr($digits, 1);
        }
        if ($digits[0] === '0' || strlen($digits) > 15) {
            throw new InvalidPhoneException('That is not a phone number we can use.');
        }

        return new self('+'.$digits);
    }

    public function format(): string
    {
        return $this->e164;
    }

    public function equals(self $other): bool
    {
        return $this->e164 === $other->e164;
    }

    public function __toString(): string
    {
        return $this->e164;
    }
}
