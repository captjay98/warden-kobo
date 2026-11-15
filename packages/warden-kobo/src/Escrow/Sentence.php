<?php

declare(strict_types=1);

namespace WardenKobo\Escrow;

/** One plain-words line for a viewer: the language key, the leg's amount in kobo, and the finished text. */
final readonly class Sentence
{
    public function __construct(public string $key, public int $amountMinor, public string $text)
    {
    }
}
