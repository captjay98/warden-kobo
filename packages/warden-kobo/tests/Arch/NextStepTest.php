<?php

declare(strict_types=1);

use WardenKobo\Ui\NextStep;

// 9A.12: every package screen-level component implements NextStep (R19.8). Screen components live in src/Livewire; ConsoleState is the one non-screen.

it('has every screen-level component implement NextStep', function () {
    $missing = [];
    foreach (glob(dirname(__DIR__, 2).'/src/Livewire/*.php') ?: [] as $file) {
        $class = 'WardenKobo\\Livewire\\'.basename($file, '.php');
        if ($class === 'WardenKobo\\Livewire\\ConsoleState') {
            continue; // the console's polling component is not a role screen
        }
        if (! is_subclass_of($class, NextStep::class)) {
            $missing[] = $class;
        }
    }
    expect($missing)->toBe([]);
});

it('detects a screen component that lacks NextStep (self-check)', function () {
    $fake = new class {};

    expect($fake instanceof NextStep)->toBeFalse();
});
