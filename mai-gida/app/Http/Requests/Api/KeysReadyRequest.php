<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * `POST /lettings/{ref}/keys-ready`: the carrier confirms the keys on site, with an optional photo or live video as
 * evidence (Fix 10). No location is asked for or kept here.
 */
final class KeysReadyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'media_key' => ['nullable', 'string', 'max:500'],
            'media_purpose' => ['required_with:media_key', 'nullable', 'string', Rule::in(['arrival_photo', 'arrival_video', 'live_video'])],
            'lat' => ['prohibited'],
            'lng' => ['prohibited'],
        ];
    }
}
