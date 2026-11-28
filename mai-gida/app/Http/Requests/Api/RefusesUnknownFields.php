<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Validation\Validator;

/**
 * Strict input: a field the request's rules do not name is refused by name (422, `error.fields.<name>`), never ignored.
 * A rule key such as `photos.*` allows its first segment.
 */
trait RefusesUnknownFields
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $known = array_map(fn (string $rule): string => explode('.', $rule)[0], array_keys($this->rules()));
            foreach (array_diff(array_keys($this->all()), $known) as $unknown) {
                $v->errors()->add((string) $unknown, "Unknown field '{$unknown}'.");
            }
        });
    }
}
