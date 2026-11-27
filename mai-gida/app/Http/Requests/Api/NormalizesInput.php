<?php

declare(strict_types=1);

namespace App\Http\Requests\Api;

use App\Services\States\StateGazetteer;
use App\Support\NigerianPhone;

/** Input clean-up the realism audit asks for, run before validation: phone numbers become +234..., state names become codes. */
trait NormalizesInput
{
    /** @param list<string> $keys */
    protected function normalizePhones(array $keys): void
    {
        foreach ($keys as $key) {
            if (is_string($this->input($key)) && $this->input($key) !== '') {
                $this->merge([$key => NigerianPhone::normalize((string) $this->input($key))]);
            }
        }
    }

    protected function normalizeState(string $key = 'state'): void
    {
        $typed = $this->input($key);
        if (is_string($typed) && ($code = StateGazetteer::codeFor($typed)) !== null) {
            $this->merge([$key => $code]);
        }
    }
}
