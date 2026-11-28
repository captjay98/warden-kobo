<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The live rule check for values not saved yet: whole-naira kobo amounts, as the listing form sends them. */
final class ListingCheckRequest extends FormRequest
{
    use NormalizesInput;
    use RefusesUnknownFields;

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
        $naira = fn (string $attribute, mixed $value, \Closure $fail) => is_int($value) && $value % 100 !== 0 ? $fail('Send whole naira, as kobo (a multiple of 100).') : null;

        return [
            'state' => ['required', 'string', 'max:16', Rule::exists('state_rule_packs', 'state')],
            'rent_minor' => ['required', 'integer', 'min:1', $naira],
            // The agency fee is an amount, or a percent of the rent in basis points (1000 = 10%).
            'agency_fee_minor' => ['required_without:agency_fee_bps', 'prohibits:agency_fee_bps', 'nullable', 'integer', 'min:0', $naira],
            'agency_fee_bps' => ['nullable', 'integer', 'between:0,10000'],
            'legal_fee_minor' => ['nullable', 'integer', 'min:0', $naira],
            'caution_minor' => ['nullable', 'integer', 'min:0', $naira],
        ];
    }
}
