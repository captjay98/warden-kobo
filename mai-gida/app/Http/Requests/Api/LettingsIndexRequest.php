<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Services\Lettings\LettingBoard;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** My lettings filters (web workspace). Every one is optional; with none the full list comes back as before. */
final class LettingsIndexRequest extends FormRequest
{
    use RefusesUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', 'string', Rule::in(LettingBoard::GROUPS)],
            'role' => ['sometimes', 'string', Rule::in(['tenant', 'landlord', 'agent', 'resolver'])],
            'estate' => ['sometimes', 'string', 'max:120'],
            'q' => ['sometimes', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:10000'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
