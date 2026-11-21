<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/** A deal window the package refuses: unknown step, not a whole number, outside its bounds, or a fixed step changed (DL-R3.4). */
final class InvalidWindowException extends \InvalidArgumentException
{
    public function __construct(string $message, public readonly string $step = '', public readonly ?int $min = null, public readonly ?int $max = null)
    {
        parent::__construct($message);
    }
}
