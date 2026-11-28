<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Explore feed filters (MG-R3.1). */
final class ExploreListingsRequest extends FormRequest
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
        $max = ['nullable', 'integer', 'min:0'];
        if ($this->filled('min_total_year_one_minor')) {
            $max[] = 'gte:min_total_year_one_minor';
        }

        return [
            'state' => ['nullable', 'string', 'max:16'],
            'city' => ['nullable', 'string', 'max:120'],
            'bedrooms' => ['nullable', 'integer', 'between:0,20'],
            // The all-in budget range (rent plus every mandatory fee).
            'min_total_year_one_minor' => ['nullable', 'integer', 'min:0'],
            'max_total_year_one_minor' => $max,
            'verified_only' => ['nullable', 'boolean'],
        ];
    }
}
