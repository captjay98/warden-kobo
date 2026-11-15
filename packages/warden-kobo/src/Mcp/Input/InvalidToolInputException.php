<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Input;

use RuntimeException;

/** A declared argument with the wrong type, size or value. Returned to the client as a tool error. */
final class InvalidToolInputException extends RuntimeException {}
