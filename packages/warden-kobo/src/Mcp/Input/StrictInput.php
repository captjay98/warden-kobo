<?php

declare(strict_types=1);

namespace WardenKobo\Mcp\Input;

use WardenKobo\Money\InvalidNairaInputException;

/**
 * The only place a tool's arguments are read (design 19.4). Unknown keys are refused first, by name,
 * before anything else happens. Naira fields come back as integer kobo.
 */
final class StrictInput
{
    /**
     * @param  array<string, Field>  $fields
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    public static function validate(array $fields, array $arguments): array
    {
        $allowed = array_keys($fields);

        foreach (array_keys($arguments) as $key) {
            if (! in_array((string) $key, $allowed, true)) {
                throw UnknownFieldException::for((string) $key, $allowed);
            }
        }

        $clean = [];

        foreach ($fields as $name => $field) {
            if (! array_key_exists($name, $arguments) || $arguments[$name] === null) {
                if ($field->required) {
                    throw new InvalidToolInputException("Missing field '{$name}'.");
                }

                continue;
            }

            $clean[$name] = self::value($name, $field, $arguments[$name]);
        }

        return $clean;
    }

    private static function value(string $name, Field $field, mixed $value): mixed
    {
        return match ($field->type) {
            Field::NAIRA => self::naira($name, $value),
            Field::INTEGER => self::integer($name, $field, $value),
            Field::REF => self::ref($name, $value),
            Field::ENUM => self::enum($name, $field, $value),
            Field::OBJECTS => self::objects($name, $field, $value),
            default => self::text($name, $field, $value),
        };
    }

    private static function naira(string $name, mixed $value): int
    {
        try {
            return JsonNaira::parse($value);
        } catch (InvalidNairaInputException $e) {
            throw new InvalidToolInputException("Field '{$name}': ".$e->getMessage(), 0, $e);
        }
    }

    private static function integer(string $name, Field $field, mixed $value): int
    {
        if (! is_int($value) || $value < $field->min || $value > $field->max) {
            throw new InvalidToolInputException("Field '{$name}' must be a whole number from {$field->min} to {$field->max}.");
        }

        return $value;
    }

    private static function ref(string $name, mixed $value): string
    {
        if (! is_string($value) || preg_match(Field::REF_PATTERN, $value) !== 1) {
            throw new InvalidToolInputException("Field '{$name}' must be a 12-character reference.");
        }

        return $value;
    }

    /** @return list<array<string, int>> */
    private static function objects(string $name, Field $field, mixed $value): array
    {
        if (! is_array($value) || ! array_is_list($value) || $value === [] || count($value) > $field->max) {
            throw new InvalidToolInputException("Field '{$name}' must be a list of 1 to {$field->max} items.");
        }
        $keys = array_keys($field->shape);
        $out = [];
        foreach ($value as $i => $item) {
            if (! is_array($item) || array_is_list($item) && $item !== []) {
                throw new InvalidToolInputException("Field '{$name}[{$i}]' must be an object with: ".implode(', ', $keys).'.');
            }
            foreach (array_keys($item) as $key) {
                if (! in_array((string) $key, $keys, true)) {
                    throw UnknownFieldException::for("{$name}[{$i}].{$key}", $keys);
                }
            }
            $row = [];
            foreach ($field->shape as $key => [$min, $max]) {
                $v = $item[$key] ?? null;
                if (! is_int($v) || $v < $min || $v > $max) {
                    throw new InvalidToolInputException("Field '{$name}[{$i}].{$key}' must be a whole number from {$min} to {$max}.");
                }
                $row[$key] = $v;
            }
            $out[] = $row;
        }

        return $out;
    }

    private static function enum(string $name, Field $field, mixed $value): string
    {
        if (! is_string($value) || ! in_array($value, $field->options, true)) {
            throw new InvalidToolInputException("Field '{$name}' must be one of: ".implode(', ', $field->options).'.');
        }

        return $value;
    }

    private static function text(string $name, Field $field, mixed $value): string
    {
        if (! is_string($value)) {
            throw new InvalidToolInputException("Field '{$name}' must be text.");
        }

        $text = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '');

        if ($text === '' || mb_strlen($text) > $field->max) {
            throw new InvalidToolInputException("Field '{$name}' must be 1 to {$field->max} characters.");
        }

        return $text;
    }
}
