<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Services\States\StateGazetteer;
use App\Support\NigerianPhone;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use WardenKobo\Clock\Clocks;

/** Draft a letting from a listing over /api/v1 (design §4 step 1, MG-R5.1). */
final class CreateLettingRequest extends FormRequest
{
    use NormalizesInput;

    protected function prepareForValidation(): void
    {
        $this->normalizePhones(['tenant_phone']);
        $listing = $this->input('listing');
        if (is_array($listing)) {
            if (is_string($listing['landlord_phone'] ?? null) && $listing['landlord_phone'] !== '') {
                $listing['landlord_phone'] = NigerianPhone::normalize($listing['landlord_phone']);
            }
            if (is_string($listing['state'] ?? null) && ($code = StateGazetteer::codeFor($listing['state'])) !== null) {
                $listing['state'] = $code;
            }
            $this->merge(['listing' => $listing]);
        }
    }

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Fix 10: no start before today (Lagos) and none beyond `mai-gida.lettings.max_start_days` (about five years). The
     * refusal names the last allowed date.
     */
    private function checkStartWindow(string $value, \Closure $fail): void
    {
        $tz = (string) config('escrow.rent_windows.timezone', 'Africa/Lagos');
        $today = Clocks::forWorkspace((int) $this->user()?->workspace_id)->now()->setTimezone($tz)->startOfDay();
        $start = CarbonImmutable::parse($value, $tz)->startOfDay();
        $last = $today->addDays((int) config('mai-gida.lettings.max_start_days', 1825));
        if ($start->lessThan($today)) {
            $fail('The start date cannot be before today.');
        } elseif ($start->greaterThan($last)) {
            $fail('The tenancy cannot start after '.$last->format('j F Y').'. Choose a start date on or before then.');
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // An existing listing, or a new one posted in the same request: a refused draft then leaves no listing behind (fix 8).
            'listing_id' => ['required_without:listing', 'nullable', 'integer', 'exists:listings,id'],
            'listing' => ['nullable', 'array', 'prohibits:listing_id'],
            'tenant_id' => ['nullable', 'integer', 'exists:users,id'],
            'tenant_phone' => ['nullable', 'string', 'max:20', NigerianPhone::rule()],
            'agent_id' => ['nullable', 'integer', 'exists:users,id'],
            'tenancy_start_date' => ['bail', 'required', 'date', fn (string $attribute, mixed $value, \Closure $fail) => $this->checkStartWindow((string) $value, $fail)],
            'tenancy_end_date' => ['required', 'date', 'after:tenancy_start_date'],
            'inspection_minor' => ['nullable', 'integer', 'min:0'],
            'advance_rent_months' => ['nullable', 'integer', 'min:0', 'max:12'],
        ] + ($this->has('listing') ? CreateListingRequest::listingRules('listing.') : []);
    }
}
