<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Support\NigerianPhone;
use Illuminate\Foundation\Http\FormRequest;

/** Draft a letting from a listing over /api/v1 (design §4 step 1, MG-R5.1). */
final class CreateLettingRequest extends FormRequest
{
    use NormalizesInput;

    protected function prepareForValidation(): void
    {
        $this->normalizePhones(['tenant_phone']);
    }

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'listing_id' => ['required', 'integer', 'exists:listings,id'],
            'tenant_id' => ['nullable', 'integer', 'exists:users,id'],
            'tenant_phone' => ['nullable', 'string', 'max:20', NigerianPhone::rule()],
            'agent_id' => ['nullable', 'integer', 'exists:users,id'],
            'tenancy_start_date' => ['required', 'date'],
            'tenancy_end_date' => ['required', 'date', 'after:tenancy_start_date'],
            'inspection_minor' => ['nullable', 'integer', 'min:0'],
            'advance_rent_months' => ['nullable', 'integer', 'min:0', 'max:12'],
        ];
    }
}
