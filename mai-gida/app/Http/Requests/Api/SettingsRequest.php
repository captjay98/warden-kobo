<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** The member's own settings over /api/v1 (design §8): profile fields and app toggles the member owns. */
final class SettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:60'],
            'email' => ['nullable', 'email', 'max:255'],
            'renewal_reminder' => ['sometimes', 'boolean'],
            'haptics' => ['sometimes', 'boolean'],
        ];
    }
}
