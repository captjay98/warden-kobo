<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** The landlord's NUBAN+NIN bank identity check over /api/v1 (MG-R4.1). */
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
            'account_name' => ['required', 'string', 'max:120'],
        ];
    }

    /** The service's argument name for the verified name on the account. */
    public function expectedName(): string
    {
        return (string) $this->validated('account_name');
    }
}
