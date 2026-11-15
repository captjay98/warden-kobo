<?php

declare(strict_types=1);

// R19.6a: NairaInput.php alone must contain no float handling or rounding word.
it('keeps float, floatval and round out of NairaInput.php', function (string $word) {
    $source = (string) file_get_contents(dirname(__DIR__, 2) . '/src/Money/NairaInput.php');

    expect($source)->not->toBe('')
        ->and(stripos($source, $word))->toBeFalse();
})->with(['float', 'floatval', 'round']);
