<?php

declare(strict_types=1);

namespace App\Catalog;

use RuntimeException;

/** An order that cannot be priced or drafted. The message is written for the farmer and is safe to show or return over MCP. */
final class OrderRefusedException extends RuntimeException
{
}
