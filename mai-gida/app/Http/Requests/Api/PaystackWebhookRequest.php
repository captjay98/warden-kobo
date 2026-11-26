<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Services\Payments\PaystackVirtualAccount;
use Illuminate\Foundation\Http\FormRequest;

/**
 * The Paystack `charge.success` webhook envelope (MG-R6.1). Authorization is the HMAC-SHA512
 * signature over the raw body — an unsigned or forged webhook never reaches the service.
 */
final class PaystackWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return PaystackVirtualAccount::verifySignature(
            (string) $this->getContent(),
            $this->header('x-paystack-signature'),
        );
    }

    /** @return array<string, list<string>|string> */
    public function rules(): array
    {
        return [
            'event' => ['required', 'string'],
            'data' => ['required', 'array'],
            'data.id' => ['required'],
            'data.reference' => ['required', 'string'],
            'data.amount' => ['required', 'integer'],
        ];
    }
}
