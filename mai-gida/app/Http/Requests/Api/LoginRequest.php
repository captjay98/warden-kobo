<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Sign-in over /api/v1 (MG-R10.1): phone + password, one message for either failure. */
final class LoginRequest extends FormRequest
{
    use NormalizesInput;

    // Normalised but not validated: a number that cannot sign up simply finds no account, with the same one message.
    protected function prepareForValidation(): void
    {
        $this->normalizePhones(['phone']);
    }

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'max:16'],
            'password' => ['required', 'string'],
        ];
    }
}
