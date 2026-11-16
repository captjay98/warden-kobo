<?php

declare(strict_types=1);

use WardenKobo\Accounts\InvalidPhoneException;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Tests\Support\Gen;

// 16.2 (R21.2, R21.3, design 20.3): one E.164 value however the number is typed. P12: the round trip.

it('turns every usual way of writing a Nigerian number into +2348031234567', function (string $typed) {
    expect(PhoneNumber::parse($typed)->format())->toBe('+2348031234567');
})->with(['0803 123 4567', '+234 803 123 4567', '2348031234567', '(0803) 123-4567', '+2348031234567', ' 08031234567 ']);

it('refuses what is not a phone number', function (string $typed) {
    expect(fn () => PhoneNumber::parse($typed))->toThrow(InvalidPhoneException::class);
})->with([
    'letters' => '0803abc4567',
    'empty' => '',
    'under 8 digits' => '1234567',
    'short local' => '0803123',
    'over 15 digits' => '+2348031234567890',
    'other characters' => '0803/123*4567',
    'plus in the middle' => '0803+1234567',
    'leading zero after plus' => '+0803123456',
]);

it('exposes the value and compares by it', function () {
    expect((string) PhoneNumber::parse('08031234567'))->toBe('+2348031234567')
        ->and(PhoneNumber::parse('08031234567')->equals(PhoneNumber::parse('+234 803 123 4567')))->toBeTrue()
        ->and(PhoneNumber::parse('08031234567')->equals(PhoneNumber::parse('08031234568')))->toBeFalse();
});

it('P12: parse(format(parse(x))) equals parse(x) over generated numbers', function () {
    $gen = Gen::fromEnv();
    $accepted = 0;
    for ($i = 0; $i < 300; $i++) {
        $x = match ($gen->int(0, 3)) {
            0 => '0'.$gen->digits(10),
            1 => '+'.$gen->digits($gen->int(7, 16), true),
            2 => '234'.$gen->digits(10),
            default => $gen->digits($gen->int(1, 17)),
        };
        $x = $gen->bool() ? chunk_split($x, 3, ' ') : $x;
        try {
            $first = PhoneNumber::parse($x);
        } catch (InvalidPhoneException) {
            continue;
        }
        $accepted++;
        expect(PhoneNumber::parse($first->format())->format())->toBe($first->format(), "seed {$gen->seed}, input '{$x}'")
            ->and(preg_match('/^\+[1-9]\d{7,14}$/', $first->format()))->toBe(1, "seed {$gen->seed}, input '{$x}'");
    }
    expect($accepted)->toBeGreaterThan(50, "seed {$gen->seed}");
});
