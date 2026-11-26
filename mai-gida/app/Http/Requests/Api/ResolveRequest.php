<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The human resolver's exact-sum split over /api/v1 (MG-R7.4, MGP9): integer kobo only — a JSON
 * float is a VALIDATION_ERROR before it can ever reach the ledger (R4.1, M2.3's float test).
 */
final class ResolveRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'buyer' => ['required', 'integer', 'min:0'],
            'seller' => ['required', 'integer', 'min:0'],
            'carrier' => ['required', 'integer', 'min:0'],
            'platform' => ['required', 'integer', 'min:0'],
            'confirm_new_account' => ['nullable', 'array', 'max:4'],
            'confirm_new_account.*' => ['string', 'max:16'],
        ];
    }

    /** @return array{buyer: int, seller: int, carrier: int, platform: int, confirm_new_account?: list<string>} */
    public function allocation(): array
    {
        $allocation = [
            'buyer' => (int) $this->validated('buyer'),
            'seller' => (int) $this->validated('seller'),
            'carrier' => (int) $this->validated('carrier'),
            'platform' => (int) $this->validated('platform'),
        ];

        $confirmed = $this->validated('confirm_new_account');
        if (is_array($confirmed) && $confirmed !== []) {
            $allocation['confirm_new_account'] = array_values(array_map(strval(...), $confirmed));
        }

        return $allocation;
    }
}
