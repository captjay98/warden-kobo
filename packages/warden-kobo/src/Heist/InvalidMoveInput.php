<?php

declare(strict_types=1);

namespace WardenKobo\Heist;

use InvalidArgumentException;

/** The judge's input is not a valid attempt (no line is recorded); the message is one plain sentence for the screen. */
final class InvalidMoveInput extends InvalidArgumentException {}
