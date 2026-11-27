<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Paste-any-listing import (MG-R3.5): Jiji, PropertyPro or WhatsApp text/URL. */
final class ImportListingRequest extends FormRequest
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
            'raw_text' => ['required', 'string', 'max:5000'],
            'state' => ['nullable', 'string', 'max:16', Rule::exists('state_rule_packs', 'state')],
            'source_url' => ['nullable', 'string', 'max:500'],
            // The listing the invite is for, so the invite names that flat's place and the landlord who verified it.
            'listing_id' => ['nullable', 'integer', Rule::exists('listings', 'id')],
        ];
    }
}
