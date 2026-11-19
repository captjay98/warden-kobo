<?php

declare(strict_types=1);

namespace WardenKobo\Heist;

/** One attack the judge can try on the vault. A move runs the real path and reports what it read back; the Heist records the line. */
interface Move
{
    /** @return string the key stored on the board, at most 24 characters */
    public function key(): string;

    /**
     * @param  array<string, mixed>  $input  what the judge supplied (never a stored value)
     * @return array{reply: string, naive_took_minor: int, naive_minor: int, detail?: array<string, mixed>} detail is what the screen's result card shows, never stored
     */
    public function run(Rig $rig, array $input): array;
}
