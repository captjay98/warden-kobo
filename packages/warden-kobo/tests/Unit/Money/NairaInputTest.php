<?php

declare(strict_types=1);

use WardenKobo\Money\InvalidNairaInputException;
use WardenKobo\Money\NairaInput;

it('parses accepted input to integer kobo', function (string $input, int $kobo) {
    expect(NairaInput::parse($input))->toBe($kobo);
})->with([
    'plain naira' => ['147750', 14_775_000],
    'sign, commas, decimals' => ['₦147,750.00', 14_775_000],
    'padded, one decimal' => [' 147750.5 ', 14_775_050],
    'two decimals' => ['0.01', 1],
    'zero' => ['0', 0],
    'commas without sign' => ['1,000', 100_000],
    'millions' => ['₦1,234,567.89', 123_456_789],
    'largest amount' => ['92233720368547758.07', PHP_INT_MAX],
]);

it('refuses malformed input', function (string $input) {
    expect(fn () => NairaInput::parse($input))->toThrow(InvalidNairaInputException::class);
})->with([
    'wrong comma groups' => ['1,47,750'],
    'three decimals' => ['147750.505'],
    'exponent' => ['1e5'],
    'negative' => ['-5'],
    'no leading digit' => ['.5'],
    'no trailing digits' => ['5.'],
    'empty' => [''],
    'blank' => ['   '],
    'sign only' => ['₦'],
    'double sign' => ['₦₦5'],
    'space inside' => ['12 345'],
    'trailing comma' => ['1,000,'],
    'comma after decimals' => ['1.000,5'],
    'letters' => ['abc'],
    'newline inside' => ["5\n5"],
]);

it('refuses an oversized amount as too large, never capped', function (string $input) {
    expect(fn () => NairaInput::parse($input))
        ->toThrow(InvalidNairaInputException::class, 'amount too large');
})->with([
    'twenty nines' => ['99999999999999999999'],
    'one over the limit' => ['92233720368547759'],
    'one kobo over the limit' => ['92233720368547758.08'],
    'with commas' => ['₦99,999,999,999,999,999,999.99'],
]);
