<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Contracts\QuoteParserInterface;
use App\Services\Quotes\RegexQuoteParser;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * MG-R9.3a: the optional invisible-AI driver for quote parsing — configured only when a
 * deployment sets an LLM endpoint. It may ONLY normalise/extract the same structured fields the
 * deterministic fallback extracts; it is never trusted with caps, blocked fees or any money
 * arithmetic (R9.1), and every failure falls back to the deterministic `RegexQuoteParser`.
 * The allowed field allowlist is exactly `QuoteParserInterface`'s contract.
 */
final class LlmQuoteParser implements QuoteParserInterface
{
    /** The only keys an AI answer may contribute, and the only shapes accepted for each. */
    private const FIELD_SHAPES = [
        'rent_naira' => 'int', 'agency_naira' => 'int', 'legal_naira' => 'int',
        'caution_naira' => 'int', 'inspection_naira' => 'int', 'advance_months' => 'int',
        'bedrooms' => 'int', 'agency_pct' => 'float', 'legal_pct' => 'float',
        'neighborhood' => 'string', 'city' => 'string',
    ];

    public function __construct(
        private readonly RegexQuoteParser $fallback,
        private readonly ?string $endpoint = null,
        private readonly ?string $apiKey = null,
    ) {}

    public function parse(string $rawText): array
    {
        $endpoint = $this->endpoint ?? (string) config('mai-gida.ai.quote_endpoint');

        if ($endpoint === '') {
            return $this->fallback->parse($rawText);
        }

        try {
            $response = Http::withToken($this->apiKey ?? (string) config('mai-gida.ai.quote_api_key'))
                ->timeout(3)
                ->acceptJson()
                ->post($endpoint, [
                    'task' => 'extract_rent_quote_fields',
                    'text' => mb_substr($rawText, 0, 4096),
                ]);

            if (! $response->successful()) {
                return $this->fallback->parse($rawText);
            }

            return $this->merge($this->fallback->parse($rawText), (array) $response->json('fields'));
        } catch (Throwable) {
            return $this->fallback->parse($rawText);
        }
    }

    /** Keep only allowlisted extraction fields with scalar shapes; everything else is dropped. */
    private function merge(array $base, array $aiFields): array
    {
        foreach (self::FIELD_SHAPES as $field => $shape) {
            $value = $aiFields[$field] ?? null;

            $valid = match ($shape) {
                'int' => is_int($value) || (is_string($value) && preg_match('/^\d+$/', $value) === 1),
                'float' => is_int($value) || is_float($value),
                'string' => is_string($value) && $value !== '',
            };

            $base[$field] = $valid ? $value : $base[$field];
        }

        return $base;
    }
}
