<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Support\NigerianPhone;
use Illuminate\Foundation\Http\FormRequest;

final class InviteAgentRequest extends FormRequest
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
            'phone' => ['required', 'string', 'max:20', NigerianPhone::rule()],
        ];
    }
}
