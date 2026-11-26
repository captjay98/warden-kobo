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
    public function parse(string $rawText): array
    {
        $text = preg_replace('/\s+/', ' ', trim($rawText)) ?? $rawText;
        $squished = strtolower(preg_replace('/\s+/', ' ', $rawText) ?? $rawText);

        return [
            'rent_naira' => $this->moneyAfter($squished, '(?:asking\s+|rent\s+)?n[^\d]{0,3}([\d][\d,\. ]*)\s*(?:per year|per annum|yearly|/year|p\.?a\.?\.?)'),
            'agency_pct' => $this->pctAfter($squished, 'agency(?:\s+fee)?\s*[:\-]?\s*(\d+(?:\.\d+)?)\s*%'),
            'agency_naira' => $this->moneyAfter($squished, 'agency(?:\s+fee)?\s*[:\-]?\s*n[^\d]{0,3}([\d][\d,\. ]*)'),
            'legal_pct' => $this->pctAfter($squished, '(?:legal(?:\s+fee)?|lawyer(?:\s+fee)?)\s*[:\-]?\s*(\d+(?:\.\d+)?)\s*%'),
            'legal_naira' => $this->moneyAfter($squished, '(?:legal(?:\s+fee)?|lawyer(?:\s+fee)?)\s*[:\-]?\s*n[^\d]{0,3}([\d][\d,\. ]*)'),
            'caution_naira' => $this->moneyAfter($squished, 'caution(?:\s+(?:fee|deposit))?\s*[:\-]?\s*n[^\d]{0,3}([\d][\d,\. ]*)'),
            'inspection_naira' => $this->moneyAfter($squished, 'inspection(?:\s+fee)?\s*[:\-]?\s*n[^\d]{0,3}([\d][\d,\. ]*)'),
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

    /** "flat for rent at Barnawa GRA, Kaduna" → [0] neighborhood, [1] city. */
    private function place(string $text, int $index): ?string
    {
        if (preg_match('/\b(?:at|in)\s+([A-Z][A-Za-z0-9 ]+?),\s*([A-Z][A-Za-z0-9 ]+)/', $text, $m) !== 1) {
            return null;
        }

        return trim($m[$index + 1]) ?: null;
    }
}
