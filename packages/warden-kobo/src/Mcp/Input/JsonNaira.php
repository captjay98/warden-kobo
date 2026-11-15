<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Input;

use WardenKobo\Money\InvalidNairaInputException;
use WardenKobo\Money\NairaInput;

/**
 * Naira in a JSON argument -> integer kobo (design 19.4).
 * A string goes to NairaInput. A JSON integer is whole naira. A float, bool, array or null is refused
 * before it is read as money. More than 15 digits of kobo is refused.
 */
final class JsonNaira
{
    public const FLOAT_MESSAGE = 'Send naira amounts as text, for example "147750.50".';

    private const MAX_KOBO = 999_999_999_999_999;

    public static function parse(mixed $value): int
    {
        if (is_int($value)) {
            $value = (string) $value;
        }

        if (! is_string($value)) {
            throw new InvalidNairaInputException(self::FLOAT_MESSAGE);
        }

        $kobo = NairaInput::parse($value);

        if ($kobo > self::MAX_KOBO) {
            throw new InvalidNairaInputException('Refused: amount too large; the most this tool accepts is ₦9,999,999,999,999.99.');
        }

        return $kobo;
    }
}
