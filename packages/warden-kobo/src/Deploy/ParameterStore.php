<?php

declare(strict_types=1);

namespace WardenKobo\Deploy;

/** Where deploy secrets live (SSM Parameter Store on AWS). Writing never overwrites. */
interface ParameterStore
{
    public function exists(string $name): bool;

    /** Stores a SecureString. Throws when the parameter already exists: a deploy never replaces a secret. */
    public function putSecure(string $name, #[\SensitiveParameter] string $value): void;
}
