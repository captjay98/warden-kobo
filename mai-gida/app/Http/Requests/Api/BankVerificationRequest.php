<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The landlord's NUBAN + NIN/BVN bank identity check over /api/v1 (MG-R4.1). `bank` is a bank code from GET /banks (the six old sandbox keys still work). */
final class BankVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'bank' => ['required', 'string', 'max:10'],
            'account_number' => ['required', 'digits:10'],
            'nin' => ['required', 'digits:11'],
            'id_kind' => ['nullable', Rule::in(['nin', 'bvn'])],
            'account_name' => ['required', 'string', 'max:120'],
        ];
    }

    /** The service's argument name for the verified name on the account. */
    public function expectedName(): string
    {
        return (string) $this->validated('account_name');
    }

    public function idKind(): string
    {
        return (string) ($this->validated('id_kind') ?? 'nin');
    }
}
