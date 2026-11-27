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
    private const NAIRA = '\(?\s*(?:₦|ngn|naira|n)\s*(?=\d)';

    /** An amount: digits with , . or space-grouped thousands, then an optional k (thousand) or m (million) — "₦2.5M", "375k". */
    private const AMOUNT = '(\d[\d,\.]*(?: \d{3})*)(?:\s?(k|m)\b)?';

    /** An optional "15%" before the naira amount: "agency 15% (₦375k)". */
    private const PCT_BEFORE = '(?:\d+(?:\.\d+)?\s*%\s*)?';

    public function parse(string $rawText): array
    {
        $text = preg_replace('/\s+/', ' ', trim($rawText)) ?? $rawText;
        $squished = strtolower(preg_replace('/\s+/', ' ', $rawText) ?? $rawText);
        $rent = $this->rent($squished);
        $legal = '(?:legal(?:\s+fee)?|lawyer(?:\s+fee)?|agreement(?:\s+fee)?)';
        $agency = '(?:agency(?:\s+fee)?|commission)';

        return [
            'rent_naira' => $rent['annual'],
            'rent_period' => $rent['period'],
            'rent_stated_naira' => $rent['stated'],
            'rent_period_months' => $rent['months'],
            'agency_pct' => $this->pctAfter($squished, $agency.self::NA.'\s*[:\-]?\s*(\d+(?:\.\d+)?)\s*%'),
            'agency_naira' => $this->moneyAfter($squished, $agency.self::NA.'\s*[:\-]?\s*'.self::PCT_BEFORE.self::NAIRA.self::AMOUNT),
            'legal_pct' => $this->pctAfter($squished, $legal.self::NA.'\s*[:\-]?\s*(\d+(?:\.\d+)?)\s*%'),
            'legal_naira' => $this->moneyAfter($squished, $legal.self::NA.'\s*[:\-]?\s*'.self::PCT_BEFORE.self::NAIRA.self::AMOUNT),
            'caution_naira' => $this->moneyAfter($squished, 'caution(?:\s+(?:fee|deposit))?'.self::NA.'\s*[:\-]?\s*'.self::PCT_BEFORE.self::NAIRA.self::AMOUNT),
            'inspection_naira' => $this->moneyAfter($squished, 'inspection(?:\s+fee)?'.self::NA.'\s*[:\-]?\s*'.self::PCT_BEFORE.self::NAIRA.self::AMOUNT),
            'service_naira' => $this->moneyAfter($squished, 'service\s+charge'.self::NA.'\s*[:\-]?\s*'.self::NAIRA.self::AMOUNT),
            'survey_naira' => $this->moneyAfter($squished, 'survey(?:\s+fee)?'.self::NA.'\s*[:\-]?\s*'.self::NAIRA.self::AMOUNT),
            'documentation_naira' => $this->moneyAfter($squished, 'documentation(?:\s+fee)?'.self::NA.'\s*[:\-]?\s*'.self::NAIRA.self::AMOUNT),
            'advance_months' => $this->advanceMonths($squished),
            'bedrooms' => $this->bedrooms($squished),
            'neighborhood' => $this->place($text, 0),
            'city' => $this->place($text, 1),
        ];
    }

    /** A rent period phrase right after the amount: "per month", "monthly", "pm", "per 6 months", "half year", "quarterly", "per week", "per annum". */
    private const PERIOD = '(per\s+(?:month|mth|annum|year|yr|week|day|quarter|half[\s-]?year|\d+\s*(?:months?|years?))|monthly|yearly|annually|quarterly|weekly|daily|half[\s-]?year(?:ly)?|bi-?annual(?:ly)?|six\s+months|3\s+months|6\s+months|/\s?(?:month|mo|year|yr|week)|p\.?m\b\.?|p\.?a\b\.?|a\s+(?:month|year))';

    /** Words that make an amount a fee, not the rent. */
    private const FEE_WORDS = '/agency|legal|lawyer|agreement|commission|caution|inspection|service|survey|documentation|fee|deposit/';

    /**
     * The rent, the way it was quoted and as a yearly figure. A period other than the year is converted (monthly x12, half
     * year x2, quarterly x4); an unknown period (weekly, every 2 years) gives no yearly figure; no period at all is read as
     * yearly and says so. Whole naira, integers only.
     *
     * @return array{annual: ?int, stated: ?int, period: ?string, months: ?int}
     */
    private function rent(string $squished): array
    {
        $pattern = '#(?:asking\s+|rent\s+)?'.self::NAIRA.self::AMOUNT.'\s*'.self::PERIOD.'(?![a-z])#i';
        if (preg_match_all($pattern, $squished, $all, PREG_SET_ORDER | PREG_OFFSET_CAPTURE) > 0) {
            foreach ($all as $m) {
                $before = substr($squished, max(0, $m[0][1] - 30), min(30, $m[0][1]));
                $segment = (string) preg_replace('/^.*[,;]/', '', $before);
                if (preg_match(self::FEE_WORDS, $segment) === 1) {
                    continue;
                }
                $stated = $this->amount($m[1][0], $m[2][0] ?? '');
                [$period, $months, $factor] = $this->classify(strtolower($m[3][0]));

                return ['annual' => $stated === null || $factor === null ? null : $stated * $factor, 'stated' => $stated, 'period' => $period, 'months' => $months];
            }
        }

        $stated = $this->moneyAfter($squished, '\brent(?:\s+is)?\s*[:\-]?\s*'.self::NAIRA.self::AMOUNT);

        return ['annual' => $stated, 'stated' => $stated, 'period' => $stated === null ? null : 'assumed_annual', 'months' => $stated === null ? null : 12];
    }

    /** @return array{0: string, 1: ?int, 2: ?int} [period, months the amount covers, multiplier to a year] */
    private function classify(string $phrase): array
    {
        return match (true) {
            preg_match('/\b12\s*months/', $phrase) === 1 => ['annual', 12, 1],
            preg_match('/half|bi-?annual|six|\b6\s*months|\b6\b/', $phrase) === 1 => ['half_year', 6, 2],
            preg_match('/quarter|three|\b3\s*months/', $phrase) === 1 => ['quarterly', 3, 4],
            preg_match('/month|mth|\bmo\b|^p\.?m/', $phrase) === 1 && preg_match('/\d+\s*month/', $phrase) !== 1 => ['monthly', 1, 12],
            preg_match('/annum|year|yr|annual|^p\.?a/', $phrase) === 1 && preg_match('/\d+\s*year/', $phrase) !== 1 => ['annual', 12, 1],
            default => ['unsupported', null, null],
        };
    }

    private function match(string $squished, string $pattern, array &$out): bool
    {
        return preg_match('#'.$pattern.'#i', $squished, $out) === 1;
    }

    /** "N1,200,000" / "₦2.5M" / "(₦375k)" / "1,200,000 naira" — returns whole naira, or null when absent. */
    private function moneyAfter(string $squished, string $pattern): ?int
    {
        $m = [];
        if (! $this->match($squished, $pattern, $m)) {
            return null;
        }

        $raw = trim($m[1]);

        return $this->amount($raw, strtolower($m[2] ?? ''));
    }

    /** "2.5" + "m" -> 2500000, "375" + "k" -> 375000, "1,200,000" -> 1200000, in integers only: whole part times the unit, plus the decimal digits scaled to it. */
    private function amount(string $raw, string $suffix): ?int
    {
        $raw = trim($raw);
        $suffix = strtolower($suffix);
        if ($raw === '' || ! preg_match('/\d/', $raw)) {
            return null;
        }

        if ($suffix === '') {
            $clean = preg_replace('/[^\d]/', '', $raw) ?? '';

            return $clean === '' ? null : (int) $clean;
        }

        $unit = $suffix === 'm' ? 1_000_000 : 1_000;
        [$whole, $frac] = array_pad(explode('.', str_replace([',', ' '], '', $raw), 2), 2, '');
        $frac = substr($frac, 0, strlen((string) $unit) - 1);

        return ((int) $whole * $unit) + ($frac === '' ? 0 : intdiv((int) $frac * $unit, 10 ** strlen($frac)));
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
