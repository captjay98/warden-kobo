<?php

declare(strict_types=1);

namespace WardenKobo\Ui;

use InvalidArgumentException;

/** The kinds of `<x-wk::status-chip>`: each is an icon and a text label together, never colour alone (R19.11). */
final class StatusChip
{
    /** @var array<string, array{icon: string, label: string}> */
    public const KINDS = [
        'paid' => ['icon' => 'circle-check', 'label' => 'Paid'],
        'blocked' => ['icon' => 'shield-alert', 'label' => 'Blocked'],
        'release' => ['icon' => 'check', 'label' => 'Release'],
        'reject' => ['icon' => 'x', 'label' => 'Reject'],
        'waiting' => ['icon' => 'clock', 'label' => 'Waiting'],
        'done' => ['icon' => 'circle-check', 'label' => 'Done'],
    ];

    /** @return array{icon: string, label: string} */
    public static function for(string $kind): array
    {
        return self::KINDS[$kind] ?? throw new InvalidArgumentException("Unknown status chip kind '{$kind}'.");
    }
}
