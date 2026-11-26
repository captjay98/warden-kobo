<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The 20-sec direct listing publish (MG-R3.2). Money arrives as integer kobo — never float (R4.1). */
final class CreateListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'state' => ['required', 'string', 'max:16', Rule::exists('state_rule_packs', 'state')],
            'city' => ['required', 'string', 'max:120'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'street_address' => ['required', 'string', 'max:240'],
            'unit_label' => ['nullable', 'string', 'max:60'],
            'bedrooms' => ['nullable', 'integer', 'between:0,20'],
            'rent_minor' => ['required', 'integer', 'min:0'],
            'agency_fee_minor' => ['required', 'integer', 'min:0'],
            'legal_fee_minor' => ['required', 'integer', 'min:0'],
            'caution_minor' => ['required', 'integer', 'min:0'],
            'photos_json' => ['nullable', 'array', 'max:10'],
            'photos_json.*' => ['string', 'max:500'],
            'property_verification_id' => ['nullable', 'integer', 'exists:property_verifications,id'],
            'property_fingerprint' => ['nullable', 'string', 'max:128'],
            'agent_user_id' => ['nullable', 'integer', 'exists:users,id'],
            // `status`, `total_year_one_minor`, `verification_status` are server-owned and ignored.
        ];
    }
}
