<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Resolve a NUBAN to the name on the account, before the payout bank is saved (screen 04). */
final class BankResolveRequest extends FormRequest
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
        ];
    }
}
