<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Support\NigerianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The 20-sec direct listing publish (MG-R3.2). Money arrives as integer kobo — never float (R4.1). */
final class CreateListingRequest extends FormRequest
{
    use NormalizesInput;

    protected function prepareForValidation(): void
    {
        $this->normalizePhones(['landlord_phone']);
        $this->normalizeState();
    }

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return self::listingRules();
    }

    /**
     * The listing fields, also read inside POST /lettings (`listing`, one transaction with the draft; prefix it there).
     *
     * @return array<string, mixed>
     */
    public static function listingRules(string $prefix = ''): array
    {
        $rules = [
            'title' => ['nullable', 'string', 'max:200'],
            'state' => ['required', 'string', 'max:16', Rule::exists('state_rule_packs', 'state')],
            'city' => ['required', 'string', 'max:120'],
            'neighborhood' => ['nullable', 'string', 'max:120'],
            'street_address' => ['required', 'string', 'max:240'],
            'unit_label' => ['nullable', 'string', 'max:60'],
            'bedrooms' => ['nullable', 'integer', 'between:0,20'],
            'rent_minor' => ['required', 'integer', 'min:1'],
            // The fee is sent as an amount, or as a percent of the rent in basis points (1000 = 10%) and worked out here.
            'agency_fee_minor' => ['required_without:agency_fee_bps', 'nullable', 'integer', 'min:0'],
            'agency_fee_bps' => ['nullable', 'integer', 'between:0,10000'],
            'legal_fee_minor' => ['nullable', 'integer', 'min:0'],
            'caution_minor' => ['nullable', 'integer', 'min:0'],
            // An agent listing for a landlord who has linked them: the landlord owns the listing and signs the deed (R23.9).
            'landlord_phone' => ['nullable', 'string', 'max:20', NigerianPhone::rule()],
            'photos_json' => ['nullable', 'array', 'max:10'],
            'photos_json.*' => ['string', 'max:500'],
            'property_verification_id' => ['nullable', 'integer', 'exists:property_verifications,id'],
            'property_fingerprint' => ['nullable', 'string', 'max:128'],
            'agent_user_id' => ['nullable', 'integer', 'exists:users,id'],
            // `status`, `total_year_one_minor`, `verification_status` are server-owned and ignored.
        ];

        $prefixed = [];
        foreach ($rules as $key => $rule) {
            $prefixed[$prefix.$key] = is_array($rule) ? array_map(fn ($r) => is_string($r) ? preg_replace('/^(required_without|prohibits):/', '$1:'.$prefix, $r) : $r, $rule) : $rule;
        }

        return $prefixed;
    }
}
