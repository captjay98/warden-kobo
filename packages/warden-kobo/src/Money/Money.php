<?php

declare(strict_types=1);

namespace WardenKobo\Money;

/**
 * Integer count of kobo (N1 = 100 kobo). No float or decimal input exists.
 * Arithmetic is checked: overflow throws instead of promoting to float.
 */
final readonly class Money
{
    private function __construct(private int $minor)
    {
    }

    public static function kobo(int $minor): self
    {
        return new self($minor);
    }

    public static function naira(int $naira): self
    {
        if ($naira > intdiv(PHP_INT_MAX, 100) || $naira < intdiv(PHP_INT_MIN, 100)) {
            throw new MoneyOverflowException('naira amount overflows integer kobo');
        }

        return new self($naira * 100);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function minor(): int
    {
        return $this->minor;
    }

    public function add(self $other): self
    {
        $sum = $this->minor + $other->minor;

        if (is_float($sum)) {
            throw new MoneyOverflowException('addition overflows integer kobo');
        }

        return new self($sum);
    }

    public function sub(self $other): self
    {
        $diff = $this->minor - $other->minor;

        if (is_float($diff)) {
            throw new MoneyOverflowException('subtraction overflows integer kobo');
        }

        return new self($diff);
    }

    public function mul(int $factor): self
    {
        $product = $this->minor * $factor;

        if (is_float($product)) {
            throw new MoneyOverflowException('multiplication overflows integer kobo');
        }

        return new self($product);
    }

    public function equals(self $other): bool
    {
        return $this->minor === $other->minor;
    }

    public function greaterThan(self $other): bool
    {
        return $this->minor > $other->minor;
    }

    public function lessThan(self $other): bool
    {
        return $this->minor < $other->minor;
    }

    public function isZero(): bool
    {
        return $this->minor === 0;
    }

    public function isNegative(): bool
    {
        return $this->minor < 0;
    }
}
