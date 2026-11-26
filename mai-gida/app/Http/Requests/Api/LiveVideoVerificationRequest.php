<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Option C — the 10-second live camera walkthrough with in-bounds GPS over /api/v1 (MG-R4.2c). */
final class LiveVideoVerificationRequest extends FormRequest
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
            'capture_source' => ['required', 'string', 'max:40'],
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
            'state' => ['required', 'string', 'max:16'],
            'lga' => ['required', 'string', 'max:120'],
            'street_address' => ['required', 'string', 'max:240'],
            'unit_label' => ['nullable', 'string', 'max:60'],
        ];
    }
}
