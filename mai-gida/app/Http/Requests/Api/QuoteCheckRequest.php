<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The interactive fee check over /api/v1 (MG-R2, MG-R9.1) — the same audit the WhatsApp bot runs. */
final class QuoteCheckRequest extends FormRequest
{
    use NormalizesInput;

    protected function prepareForValidation(): void
    {
        $this->normalizeState();
    }

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'max:4000'],
            'state' => ['nullable', 'string', 'max:16', Rule::exists('state_rule_packs', 'state')],
        ];
    }
}
