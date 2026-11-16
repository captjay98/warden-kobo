<?php

declare(strict_types=1);

use WardenKobo\Mcp\Input\Field;
use WardenKobo\Mcp\Input\InvalidToolInputException;
use WardenKobo\Mcp\Input\StrictInput;
use WardenKobo\Mcp\Input\UnknownFieldException;

// 11B (design 19.4): a list of small objects with declared integer keys; unknown keys inside are refused by name too.

function wkLines(): array
{
    return ['lines' => Field::objects('Order lines.', ['catalog_item_id' => [1, 1_000_000_000], 'qty' => [1, 1000]], 5)];
}

it('accepts a list of declared integer objects', function () {
    $out = StrictInput::validate(wkLines(), ['lines' => [['catalog_item_id' => 3, 'qty' => 10], ['catalog_item_id' => 4, 'qty' => 2]]]);

    expect($out['lines'])->toBe([['catalog_item_id' => 3, 'qty' => 10], ['catalog_item_id' => 4, 'qty' => 2]]);
});

it('refuses a key the line does not declare, by name', function () {
    StrictInput::validate(wkLines(), ['lines' => [['catalog_item_id' => 3, 'qty' => 10, 'price' => 1]]]);
})->throws(UnknownFieldException::class, "Unknown field 'lines[0].price'");

it('refuses a missing key, a non-integer, an out-of-range value, an empty list and a list that is too long', function (mixed $value) {
    StrictInput::validate(wkLines(), ['lines' => $value]);
})->throws(InvalidToolInputException::class)->with([
    'missing qty' => [[['catalog_item_id' => 3]]],
    'string qty' => [[['catalog_item_id' => 3, 'qty' => '10']]],
    'float qty' => [[['catalog_item_id' => 3, 'qty' => 1.5]]],
    'qty too big' => [[['catalog_item_id' => 3, 'qty' => 1001]]],
    'empty' => [[]],
    'too long' => [array_fill(0, 6, ['catalog_item_id' => 3, 'qty' => 1])],
    'not a list' => ['x'],
    'an object, not a list' => [['catalog_item_id' => 3, 'qty' => 1]],
]);
