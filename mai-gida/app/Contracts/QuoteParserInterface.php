<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * MG-R9.3a: normalizes messy Nigerian English/Pidgin/Hausa quotes and pasted listings into
 * structured fields. Every driver is deterministic; no driver may compute money caps (R9.1) —
 * the parser only extracts what the text says.
 */
interface QuoteParserInterface
{
    /** @return array<string, mixed> structured fields (rent_naira, agency_pct, agency_naira, legal_pct, legal_naira, caution_naira, inspection_naira, advance_months, bedrooms, neighborhood, city) */
    public function parse(string $rawText): array;
}
