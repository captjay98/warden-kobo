<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\Contracts\QuoteParserInterface;

/**
 * MG-R9.3a deterministic fallback: zero-cost regex normalization of messy Nigerian
 * English/Pidgin quotes and pasted Jiji/PropertyPro/WhatsApp listings. It only extracts what
 * the text literally says — no money cap enforcement happens here (R9.1).
 */
final class RegexQuoteParser implements QuoteParserInterface
{
    /** The Pidgin copula "na" ("agency fee na 15%") — optional and harmless in English quotes. */
    private const NA = '(?:\s+na)?';

    /**
     * A currency token that must be genuinely one: the ₦/N sign, "ngn" or "naira", immediately
     * (or one space) before the digits. Prevents the "n" of the Pidgin copula "na" from being
     * read as a naira sign in "agency fee na 15%".
     */
    private const NAIRA = '(?:₦|ngn|naira|n)\s*(?=\d)';

    public function parse(string $rawText): array
    {
        $text = preg_replace('/\s+/', ' ', trim($rawText)) ?? $rawText;
        $squished = strtolower(preg_replace('/\s+/', ' ', $rawText) ?? $rawText);

        return [
            'rent_naira' => $this->moneyAfter($squished, '(?:asking\s+|rent\s+)?'.self::NAIRA.'([\d][\d,\. ]*)\s*(?:per year|per annum|yearly|/year|p\.?a\.?\.?)'),
            'agency_pct' => $this->pctAfter($squished, 'agency(?:\s+fee)?'.self::NA.'\s*[:\-]?\s*(\d+(?:\.\d+)?)\s*%'),
            'agency_naira' => $this->moneyAfter($squished, 'agency(?:\s+fee)?'.self::NA.'\s*[:\-]?'.self::NAIRA.'([\d][\d,\. ]*)'),
            'legal_pct' => $this->pctAfter($squished, '(?:legal(?:\s+fee)?|lawyer(?:\s+fee)?)'.self::NA.'\s*[:\-]?\s*(\d+(?:\.\d+)?)\s*%'),
            'legal_naira' => $this->moneyAfter($squished, '(?:legal(?:\s+fee)?|lawyer(?:\s+fee)?)'.self::NA.'\s*[:\-]?'.self::NAIRA.'([\d][\d,\. ]*)'),
            'caution_naira' => $this->moneyAfter($squished, 'caution(?:\s+(?:fee|deposit))?'.self::NA.'\s*[:\-]?'.self::NAIRA.'([\d][\d,\. ]*)'),
            'inspection_naira' => $this->moneyAfter($squished, 'inspection(?:\s+fee)?'.self::NA.'\s*[:\-]?'.self::NAIRA.'([\d][\d,\. ]*)'),
            'advance_months' => $this->advanceMonths($squished),
            'bedrooms' => $this->bedrooms($squished),
            'neighborhood' => $this->place($text, 0),
            'city' => $this->place($text, 1),
        ];
    }

    private function match(string $squished, string $pattern, array &$out): bool
    {
        return preg_match('#'.$pattern.'#i', $squished, $out) === 1;
    }

    /** "N1,200,000" / "₦1.2M" / "1,200,000 naira" — returns whole naira, or null when absent. */
    private function moneyAfter(string $squished, string $pattern): ?int
    {
        $m = [];
        if (! $this->match($squished, $pattern, $m)) {
            return null;
        }

        $raw = trim($m[1]);
        if ($raw === '' || ! preg_match('/\d/', $raw)) {
            return null;
        }

        $clean = preg_replace('/[^\d]/', '', $raw) ?? '';
        if ($clean === '') {
            return null;
        }

        return (int) $clean;
    }

    private function pctAfter(string $squished, string $pattern): ?float
    {
        if (preg_match('/'.$pattern.'/i', $squished, $m) !== 1) {
            return null;
        }

        return (float) $m[1];
    }

    private function bedrooms(string $squished): ?int
    {
        if (preg_match('/(\d+)\s*(?:\+\s*)?(?:bed|bdr|bedroom|bedrooms|roomself|self\s*con)/i', $squished, $m) === 1) {
            return (int) $m[1];
        }
        if (str_contains($squished, 'mini flat')) {
            return 1;
        }

        return null;
    }

    private function advanceMonths(string $squished): ?int
    {
        if (preg_match('/(\d+)\s*(?:year|yr)s?\s*(?:rent\s*)?(?:upfront|advance)/i', $squished, $m) === 1) {
            return ((int) $m[1]) * 12;
        }
        if (preg_match('/(\d+)\s*months?\s*(?:upfront|advance)/i', $squished, $m) === 1) {
            return (int) $m[1];
        }

        return null;
    }

    /** "flat for rent at Barnawa GRA, Kaduna" / Pidgin "for Yaba, Lagos" → [0] neighborhood, [1] city. */
    private function place(string $text, int $index): ?string
    {
        if (preg_match('/\b(?:at|in|for)\s+([A-Z][A-Za-z0-9 ]+?),\s*([A-Z][A-Za-z0-9 ]+)/', $text, $m) !== 1) {
            return null;
        }

        return trim($m[$index + 1]) ?: null;
    }
}
