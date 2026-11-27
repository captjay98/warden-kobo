<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Support\NigerianPhone;
use Illuminate\Foundation\Http\FormRequest;

/** Sign-up over /api/v1 (MG-R10.1): the package Accounts owns every rule; this only shapes input. */
final class RegisterRequest extends FormRequest
{
    use NormalizesInput;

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
            'name' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', 'max:16', NigerianPhone::rule()],
            'password' => ['required', 'string', 'min:8'],
        ];
    }
}
