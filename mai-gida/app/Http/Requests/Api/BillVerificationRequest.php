<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Option B — the utility/estate-bill property proof over /api/v1 (MG-R4.2b). */
final class BillVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'media_key' => ['required', 'string', 'max:500'],
            'state' => ['required', 'string', 'max:16'],
            'lga' => ['required', 'string', 'max:120'],
            'street_address' => ['required', 'string', 'max:240'],
            'unit_label' => ['nullable', 'string', 'max:60'],
            'meta' => ['nullable', 'array'],
        ];
    }
}
