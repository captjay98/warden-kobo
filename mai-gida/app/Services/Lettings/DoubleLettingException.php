<?php

declare(strict_types=1);

namespace App\Services\Lettings;

use RuntimeException;

/** A second overlapping hold on the same `property_fingerprint` was attempted (MG-R5.2, MGP3). */
final class DoubleLettingException extends RuntimeException
{
    public function __construct(string $message = 'this property already holds an active letting for an overlapping tenancy.')
    {
        parent::__construct($message);
    }
}
