<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Enter a single-use handover code over /api/v1 (MG-R7.2, MG-R7.3): `kind` picks the Release Code
 * (the agent, Row 8) or the Reject Code (the tenant or agent, Row 18). `key` is the client's
 * idempotency key — a retried submit replays instead of moving money twice.
 */
final class SubmitCodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(['release', 'reject'])],
            'code' => ['required', 'digits:4'],
            'key' => ['required', 'string', 'max:100'],
        ];
    }
}
