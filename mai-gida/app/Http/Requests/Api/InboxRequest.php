<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** GET /inbox: the page the apps already send, plus a kind filter. */
final class InboxRequest extends FormRequest
{
    use RefusesUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            // The package writes the kind (`transfer`, `locked`, `window`, ...); only its shape is checked here.
            'kind' => ['sometimes', 'string', 'regex:/^[a-z_]{1,32}$/'],
        ];
    }
}
