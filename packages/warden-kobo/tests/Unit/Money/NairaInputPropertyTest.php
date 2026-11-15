<?php

declare(strict_types=1);

use WardenKobo\Money\InvalidNairaInputException;
use WardenKobo\Money\NairaInput;
use WardenKobo\Tests\Support\Gen;

/** A valid input string plus the kobo derived from its digits alone (concatenation, no arithmetic). */
function wkValidNairaInput(Gen $g): array
{
    $whole = $g->bool() ? '0' : $g->digits($g->int(1, 15), true);
    $frac = $g->digits($g->int(0, 2));
    $shown = $whole;

    if (strlen($whole) > 3 && $g->bool()) {
        $shown = strrev(implode(',', str_split(strrev($whole), 3)));
    }

    if ($frac !== '') {
        $shown .= '.' . $frac;
    }

    if ($g->bool()) {
        $shown = '₦' . $shown;
    }

    $shown = $g->pick(['', ' ', "\t"]) . $shown . $g->pick(['', ' ', "\n"]);
    $expected = (int) ltrim($whole . str_pad($frac, 2, '0', STR_PAD_RIGHT), '0');

    return [$shown, $expected];
}

/** Every shape here is invalid by construction. */
function wkInvalidNairaInput(Gen $g): string
{
    $whole = $g->digits($g->int(1, 12), true);

    return match ($g->int(0, 8)) {
        0 => '-' . $whole,
        1 => $whole . '.',
        2 => '.' . $g->digits($g->int(1, 2)),
        3 => $whole . '.' . $g->digits($g->int(3, 6)),
        4 => $g->digits($g->int(1, 3), true) . ',' . $g->digits($g->int(4, 5)),
        5 => $g->digits($g->int(1, 3), true) . ',' . $g->digits(2),
        6 => substr($whole, 0, 1) . $g->pick(['e', 'x', '+', ';', '_', ' ']) . $whole,
        7 => '₦₦' . $whole,
        default => $g->digits($g->int(18, 30), true),
    };
}

it('accepts random valid strings with the kobo derived from their digits', function () {
    $g = Gen::fromEnv();

    for ($i = 0; $i < 500; $i++) {
        [$input, $expected] = wkValidNairaInput($g);
        $this->assertSame($expected, NairaInput::parse($input), "seed={$g->seed} iteration=$i input=" . json_encode($input, JSON_UNESCAPED_UNICODE));
    }
});

it('refuses random invalid strings', function () {
    $g = Gen::fromEnv();

    for ($i = 0; $i < 500; $i++) {
        $input = wkInvalidNairaInput($g);

        try {
            $result = NairaInput::parse($input);
        } catch (InvalidNairaInputException) {
            continue;
        }

        $this->fail("seed={$g->seed} iteration=$i accepted invalid input " . json_encode($input, JSON_UNESCAPED_UNICODE) . " as $result");
    }

    expect(true)->toBeTrue();
});
