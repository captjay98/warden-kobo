<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Input;

/** One declared tool argument. The advertised JSON schema and the validator both come from these. */
final class Field
{
    public const TEXT = 'text';

    public const NAIRA = 'naira';

    public const INTEGER = 'integer';

    public const REF = 'ref';

    public const ENUM = 'enum';

    public const REF_PATTERN = '/\A[0-9A-HJKMNP-TV-Z]{12}\z/';

    /** @param list<string> $options */
    private function __construct(
        public readonly string $type,
        public readonly string $description,
        public readonly bool $required,
        public readonly int $min = 0,
        public readonly int $max = 0,
        public readonly array $options = [],
    ) {}

    public static function text(string $description, int $max = 120, bool $required = true): self
    {
        return new self(self::TEXT, $description, $required, 1, $max);
    }

    public static function naira(string $description, bool $required = true): self
    {
        return new self(self::NAIRA, $description.' Send as text, for example "147750.50".', $required);
    }

    public static function integer(string $description, int $min, int $max, bool $required = true): self
    {
        return new self(self::INTEGER, $description, $required, $min, $max);
    }

    public static function ref(string $description, bool $required = true): self
    {
        return new self(self::REF, $description, $required);
    }

    /** @param list<string> $options */
    public static function enum(string $description, array $options, bool $required = true): self
    {
        return new self(self::ENUM, $description, $required, options: $options);
    }
}
