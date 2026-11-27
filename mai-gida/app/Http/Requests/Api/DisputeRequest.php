<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Services\Disputes\DisputeReason;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Open a dispute over /api/v1 (MG-R7.4): optional photo/video evidence, referenced by media key —
 * the upload itself belongs to the app's media storage, never to the escrow.
 */
final class DisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'reasons' => ['nullable', 'array', 'max:3'],
            'reasons.*' => ['required', 'string', Rule::enum(DisputeReason::class), 'distinct'],
            'evidence' => ['nullable', 'array', 'max:10'],
            'evidence.*.type' => ['required_with:evidence', Rule::in(['photo', 'video'])],
            'evidence.*.key' => ['required_with:evidence', 'string', 'max:500'],
        ];
    }
}
