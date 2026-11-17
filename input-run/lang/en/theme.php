<?php

declare(strict_types=1);

// The theme button is icon-only: its accessible name (and tooltip) states the current setting and the next one.
// One sentence per setting, so /js/ir-theme.js only swaps a string; the order is System, Light, Dark, then back to System.
return [
    'system' => 'Theme: system. Switch to light',
    'light' => 'Theme: light. Switch to dark',
    'dark' => 'Theme: dark. Switch to system',
];
