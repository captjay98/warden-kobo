<?php

declare(strict_types=1);

use WardenKobo\Tests\TestCase;

pest()->extend(TestCase::class)->in('Feature', 'Concurrency', 'Property');
