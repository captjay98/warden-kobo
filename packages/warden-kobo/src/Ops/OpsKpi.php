<?php

declare(strict_types=1);

namespace WardenKobo\Ops;

/** One card of the Overview strip: a label, a ready-to-show value and an optional hint. */
final readonly class OpsKpi
{
    public function __construct(public string $label, public string $value, public ?string $hint = null)
    {
    }
}
