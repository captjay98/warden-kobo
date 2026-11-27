<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Option A — the prepaid-meter property proof over /api/v1 (MG-R4.2a). */
final class MeterVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'disco' => ['required', 'string', 'max:40'],
            'meter_number' => ['required', 'string', 'max:40'],
            // R-08: one meter can feed several flats; the unit label tells them apart ("Flat B", "Room 3").
            'unit_label' => ['nullable', 'string', 'max:60'],
        ];
    }
}
