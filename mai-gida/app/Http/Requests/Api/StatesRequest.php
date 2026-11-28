<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** GET /states: `include=counts` adds how many flats are listed in each state. */
final class StatesRequest extends FormRequest
{
    // Not strict on purpose: a shipped test (Fix5ServerTest) pins that /states ignores stray query fields such as `limit`.
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['include' => ['sometimes', 'string', Rule::in(['counts'])]];
    }
}
