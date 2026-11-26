<?php

declare(strict_types=1);

namespace App\Services\Ai;

use RuntimeException;

/** An Option B bill upload carried no readable date, so its validity window cannot be judged. */
final class BillExtractionException extends RuntimeException
{
    public function __construct(string $message = 'the uploaded bill has no readable date.')
    {
        parent::__construct($message);
    }
}
