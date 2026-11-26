<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/**
 * MG-R8.3: accepts either the WhatsApp Cloud API payload shape
 * (`entry[].changes[].value.messages[].text.body`) or the flat sandbox simulator shape
 * (`{text, from?, state?}`). The optional `state` selects the State Rule Pack to audit against.
 */
final class WhatsAppWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'state' => ['sometimes', 'string', 'max:16'],
            'text' => ['required_without:entry', 'string', 'max:4096'],
            'from' => ['sometimes', 'string', 'max:32'],
            'entry' => ['required_without:text', 'array', 'max:10'],
            'entry.*.changes' => ['sometimes', 'array', 'max:10'],
            'entry.*.changes.*.value.messages' => ['sometimes', 'array', 'max:10'],
            'entry.*.changes.*.value.messages.*.text.body' => ['sometimes', 'string', 'max:4096'],
            'entry.*.changes.*.value.messages.*.from' => ['sometimes', 'string', 'max:32'],
        ];
    }

    /** The inbound quote text: first Cloud API message body, or the flat simulator text. */
    public function quoteText(): ?string
    {
        if (is_string($this->input('text')) && $this->input('text') !== '') {
            return (string) $this->input('text');
        }

        foreach (data_get($this->input('entry', []), '*.changes.*.value.messages.*.text.body') ?? [] as $body) {
            if (is_string($body) && $body !== '') {
                return $body;
            }
        }

        return null;
    }
}
