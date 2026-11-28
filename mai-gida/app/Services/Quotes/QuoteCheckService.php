<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\Contracts\QuoteParserInterface;
use App\Models\StateRulePack;
use App\Services\States\StateGazetteer;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clocks;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;

/**
 * Deterministic quote audit against a State Rule Pack (MG-R2, MG-R9.1). This is the only place a
 * pasted quote's fees meet the caps; every amount is integer naira/kobo through `Money`, and the
 * result is appended to the append-only `quote_checks` table.
 */
final class QuoteCheckService
{
    public function __construct(private readonly QuoteParserInterface $parser) {}

    /**
     * Audit a parsed quote and append the `quote_checks` row.
     *
     * @param  array<string, mixed>  $parsed  fields from `QuoteParserInterface`
     * @param  bool  $persist  false audits without writing the `quote_checks` row (the live listing check); `id` is then null
     * @return array<string, mixed> id, verdict, violations (code, message, label, legal_status), blocked_fees_minor, rule, lines, legal_total_minor, legal_total_display
     */
    public function check(?int $userId, ?int $workspaceId, string $channel, ?string $state, array $parsed, string $rawText, bool $persist = true): array
    {
        // The state is what the request names, else what the quote's own words name, else the default rule: never Lagos by habit (R-04).
        $source = 'request';
        if ($state === null || $state === '') {
            $state = StateGazetteer::guess($rawText);
            $source = $state === null ? 'default' : 'text';
        }
        $pack = ($state !== null ? StateRulePack::query()->whereKey($state)->first() : null) ?? StateRulePack::query()->findOrFail('NG_DEFAULT');
        if ($pack->state === 'NG_DEFAULT' && $source === 'text') {
            $source = 'default';
        }

        $violations = [];
        $blocked = Money::zero();

        // Agency percentage above the pack cap (bps compared as integers — no float money).
        $agencyPct = $parsed['agency_pct'] ?? null;
        if ($agencyPct !== null && $this->pctBps($agencyPct) > $pack->agency_cap_bps) {
            $violations[] = [
                'code' => 'agency_over_cap',
                'message' => sprintf('Agency fee of %s%% exceeds the %s cap of %s%%.', $this->pctLabel($agencyPct), $pack->name, $this->bpsLabel((int) $pack->agency_cap_bps)),
                'label' => $this->overLabel((int) $pack->agency_cap_bps, $pack),
                'legal_status' => $pack->legal_status->value,
            ];
            $blocked = $blocked->add($this->feeMinor($parsed['agency_naira'] ?? null, $agencyPct, $parsed['rent_naira'] ?? null));
        }

        // Legal fee above the pack cap (when the pack sets one).
        $legalPct = $parsed['legal_pct'] ?? null;
        if ($legalPct !== null && $pack->legal_cap_bps !== null && $this->pctBps($legalPct) > (int) $pack->legal_cap_bps) {
            $violations[] = [
                'code' => 'legal_over_cap',
                'message' => sprintf('Legal fee of %s%% exceeds the %s cap of %s%%.', $this->pctLabel($legalPct), $pack->name, $this->bpsLabel((int) $pack->legal_cap_bps)),
                'label' => $this->overLabel((int) $pack->legal_cap_bps, $pack),
                'legal_status' => $pack->legal_status->value,
            ];
            $blocked = $blocked->add($this->feeMinor($parsed['legal_naira'] ?? null, $legalPct, $parsed['rent_naira'] ?? null));
        }

        // A refused fee is refused whatever its size.
        $inspection = $parsed['inspection_naira'] ?? null;
        if ($pack->refuse_inspection_fee && $inspection !== null && (int) $inspection > 0) {
            $violations[] = [
                'code' => 'inspection_fee_refused',
                'message' => sprintf('The %s rule pack refuses inspection fees — do not pay this charge.', $pack->name),
                'label' => $pack->legal_status->isLaw() ? 'Banned in '.$pack->shortName() : 'Refused by platform rule',
                'legal_status' => $pack->legal_status->value,
            ];
            $blocked = $blocked->add(Money::naira((int) $inspection));
        }

        // A banned deposit is refused whatever its size (Lagos, owner ruling 27 Nov 2026).
        $caution = $parsed['caution_naira'] ?? null;
        if ($pack->refuse_caution_deposit && $caution !== null && (int) $caution > 0) {
            $violations[] = [
                'code' => 'caution_deposit_refused',
                'message' => sprintf('The %s rule pack bans caution deposits — do not pay this charge.', $pack->name),
                'label' => $pack->legal_status->isLaw() ? 'Banned in '.$pack->shortName() : 'Refused by platform rule',
                'legal_status' => $pack->legal_status->value,
            ];
            $blocked = $blocked->add(Money::naira((int) $caution));
        }

        // Advance-rent months above the pack cap (only when the cap is enabled).
        $advanceMonths = $parsed['advance_months'] ?? null;
        if ($pack->advance_cap_enabled && $pack->advance_rent_months_cap !== null
            && $advanceMonths !== null && (int) $advanceMonths > (int) $pack->advance_rent_months_cap) {
            $violations[] = [
                'code' => 'advance_over_cap',
                'message' => sprintf('%d months upfront exceeds the %s cap of %d months.', (int) $advanceMonths, $pack->name, (int) $pack->advance_rent_months_cap),
                'label' => sprintf('Over %d months', (int) $pack->advance_rent_months_cap),
                'legal_status' => ($pack->advance_cap_legal_status ?? $pack->legal_status)->value,
            ];
        }

        $violations = array_map(fn (array $v): array => $v + ['detail' => $this->detail($pack, $v)], $violations);

        // A quote we could not read is not a clean quote: need the rent and at least one fee read, or something was flagged (R-04).
        $read = count(array_filter(
            [$parsed['rent_naira'] ?? null, $parsed['agency_pct'] ?? null, $parsed['agency_naira'] ?? null, $parsed['legal_pct'] ?? null,
                $parsed['legal_naira'] ?? null, $parsed['caution_naira'] ?? null, $parsed['inspection_naira'] ?? null,
                $parsed['service_naira'] ?? null, $parsed['survey_naira'] ?? null, $parsed['documentation_naira'] ?? null],
            static fn ($v) => $v !== null,
        ));
        $verdict = $violations !== [] ? 'flagged' : ($read < 2 ? 'unclear' : 'clean');
        $warnings = $this->warnings($parsed);

        $id = $persist ? (int) DB::table('quote_checks')->insertGetId([
            'workspace_id' => $workspaceId,
            'user_id' => $userId,
            'channel' => $channel,
            'state' => $pack->state,
            'raw_text' => $rawText,
            'parsed_json' => json_encode($parsed, JSON_THROW_ON_ERROR),
            'verdict' => $verdict,
            'blocked_fees_minor' => $blocked->minor(),
            'violations_json' => json_encode($violations, JSON_THROW_ON_ERROR),
            'created_at' => ($workspaceId === null ? Clocks::base() : Clocks::forWorkspace($workspaceId))->now(),
        ]) : null;

        [$lines, $legalTotal] = $this->lines($pack, $parsed);
        $savings = Money::zero();
        foreach ($lines as $line) {
            $savings = $savings->add(Money::kobo($line['amount_minor'] - $line['legal_minor']));
        }

        return [
            'id' => $id,
            'verdict' => $verdict,
            'message' => $verdict === 'unclear' ? 'We could not read these lines. Check them by hand, or add the rent and each fee on its own line.' : null,
            'violations' => $violations,
            'warnings' => $warnings,
            'rent_period' => $this->rentPeriod($parsed),
            'state_source' => $source,
            'blocked_fees_minor' => $blocked->minor(),
            'rule' => ['state' => $pack->state, 'name' => $pack->shortName(), 'legal_status' => $pack->legal_status->value, 'label' => $pack->legal_status->label()],
            'lines' => $lines,
            'legal_total_minor' => $legalTotal->minor(),
            'legal_total_display' => NairaFormatter::format($legalTotal),
            'savings_minor' => $savings->minor(),
            'savings_display' => NairaFormatter::format($savings),
        ];
    }

    /**
     * The sentence under a flagged fee. A banned or refused fee says it is banned; a fee over a cap says it is capped; a
     * platform rule is never called law.
     *
     * @param  array{code: string, legal_status: string}  $violation
     */
    private function detail(StateRulePack $pack, array $violation): string
    {
        $name = $pack->shortName();
        $banned = in_array($violation['code'], ['caution_deposit_refused', 'inspection_fee_refused'], true);
        $law = $violation['legal_status'] === 'law';
        $tail = 'The fee check ran when you opened this listing.';

        return match (true) {
            $law && $banned => "{$name} law bans this fee. {$tail}",
            $law => "{$name} law caps this fee. {$tail}",
            $banned => "{$name} is a platform rule, not state law, and it refuses this fee. {$tail}",
            default => "{$name} is a platform rule, not state law. {$tail}",
        };
    }

    /**
     * What the quote says, line by line, and what each line may legally be: the parsed rent and fees as kobo, each marked
     * `ok`, `over_cap` (kept down to the cap) or `refused` (dropped). The legal total is the rent plus what is allowed to stay.
     *
     * @param  array<string, mixed>  $parsed
     * @return array{0: list<array{key: string, label: string, amount_minor: int, display: string, status: string, legal_minor: int}>, 1: Money}
     */
    private function lines(StateRulePack $pack, array $parsed): array
    {
        $rent = (int) ($parsed['rent_naira'] ?? 0);
        $rentMoney = Money::naira($rent);
        $total = $rentMoney;
        $lines = [];
        $push = function (string $key, string $label, Money $amount, string $status, Money $legal) use (&$lines, &$total): void {
            $lines[] = ['key' => $key, 'label' => $label, 'amount_minor' => $amount->minor(), 'display' => NairaFormatter::format($amount), 'status' => $status, 'legal_minor' => $legal->minor()];
            $total = $total->add($legal);
        };

        if ($rent > 0) {
            $period = (string) ($parsed['rent_period'] ?? '');
            $stated = (int) ($parsed['rent_stated_naira'] ?? 0);
            $months = (int) ($parsed['rent_period_months'] ?? 12);
            // A rent quoted per month, per 6 months or per quarter shows its sum: "Rent (₦80,000 × 12)".
            $label = in_array($period, ['monthly', 'half_year', 'quarterly'], true) && $stated > 0 && $months > 0
                ? sprintf('Rent (%s × %d)', NairaFormatter::format(Money::naira($stated)), intdiv(12, $months))
                : 'Rent';
            $lines[] = ['key' => 'rent', 'label' => $label, 'amount_minor' => $rentMoney->minor(), 'display' => NairaFormatter::format($rentMoney), 'status' => 'ok', 'legal_minor' => $rentMoney->minor()];
        }

        foreach ([['agency', 'Agency', $pack->agency_cap_bps], ['legal', 'Legal', $pack->legal_cap_bps]] as [$key, $label, $capBps]) {
            $pct = $parsed[$key.'_pct'] ?? null;
            $fee = $this->feeMinor($parsed[$key.'_naira'] ?? null, (float) ($pct ?? 0), $parsed['rent_naira'] ?? null);
            if ($fee->minor() === 0) {
                continue;
            }
            $over = $pct !== null && $capBps !== null && $this->pctBps((float) $pct) > (int) $capBps;
            $legal = $over ? Money::naira(intdiv($rent * (int) $capBps, 10_000)) : $fee;
            $push($key, $label.($pct !== null ? ' '.$this->pctLabel((float) $pct).'%' : ''), $fee, $over ? 'over_cap' : 'ok', $legal);
        }

        if (($parsed['caution_naira'] ?? null) !== null && (int) $parsed['caution_naira'] > 0) {
            $caution = Money::naira((int) $parsed['caution_naira']);
            $banned = $pack->refuse_caution_deposit;
            $push('caution', 'Caution', $caution, $banned ? 'refused' : 'ok', $banned ? Money::zero() : $caution);
        }

        if (($parsed['inspection_naira'] ?? null) !== null && (int) $parsed['inspection_naira'] > 0) {
            $inspection = Money::naira((int) $parsed['inspection_naira']);
            $refused = $pack->refuse_inspection_fee;
            $push('inspection', 'Inspection', $inspection, $refused ? 'refused' : 'ok', $refused ? Money::zero() : $inspection);
        }

        // Fees no rule pack puts a cap on: shown, counted in the total, marked `unchecked` so nobody reads them as approved.
        foreach ([['service', 'Service charge'], ['survey', 'Survey'], ['documentation', 'Documentation']] as [$key, $label]) {
            if (($parsed[$key.'_naira'] ?? null) !== null && (int) $parsed[$key.'_naira'] > 0) {
                $fee = Money::naira((int) $parsed[$key.'_naira']);
                $push($key, $label, $fee, 'unchecked', $fee);
            }
        }

        return [$lines, $total];
    }

    /**
     * What the rent period was and what it came to in a year, or null when no rent was read.
     *
     * @param  array<string, mixed>  $parsed
     * @return array{period: string, months: int|null, stated_minor: int|null, stated_display: string|null, annual_minor: int|null, annual_display: string|null}|null
     */
    private function rentPeriod(array $parsed): ?array
    {
        $period = $parsed['rent_period'] ?? (($parsed['rent_naira'] ?? null) !== null ? 'assumed_annual' : null);
        if ($period === null) {
            return null;
        }
        $stated = ($parsed['rent_stated_naira'] ?? $parsed['rent_naira'] ?? null) === null ? null : Money::naira((int) ($parsed['rent_stated_naira'] ?? $parsed['rent_naira']));
        $annual = ($parsed['rent_naira'] ?? null) === null ? null : Money::naira((int) $parsed['rent_naira']);

        return [
            'period' => (string) $period,
            'months' => isset($parsed['rent_period_months']) ? (int) $parsed['rent_period_months'] : null,
            'stated_minor' => $stated?->minor(),
            'stated_display' => $stated === null ? null : NairaFormatter::format($stated),
            'annual_minor' => $annual?->minor(),
            'annual_display' => $annual === null ? null : NairaFormatter::format($annual),
        ];
    }

    /**
     * Things the member should know about how the rent was read.
     *
     * @param  array<string, mixed>  $parsed
     * @return list<array{code: string, message: string}>
     */
    private function warnings(array $parsed): array
    {
        return match ($parsed['rent_period'] ?? null) {
            'unsupported' => [['code' => 'rent_period_unsupported', 'message' => 'This rent is not per year, per month, per 6 months or per quarter, so it was not checked. Ask for the yearly price.']],
            'assumed_annual' => [['code' => 'rent_period_assumed', 'message' => 'The quote does not say how often the rent is paid. We read it as a yearly rent. If it is per month, the numbers are wrong.']],
            default => [],
        };
    }

    /** "Over 10% Lagos law" for a statutory cap, "Over 10% platform rule" for a MaiGida one. */
    private function overLabel(int $capBps, StateRulePack $pack): string
    {
        return sprintf('Over %s%% %s', $this->bpsLabel($capBps), $pack->legal_status->isLaw() ? $pack->shortName().' law' : 'platform rule');
    }

    /**
     * The WhatsApp bot path (MG-R8.3, design §7): parse the inbound message, audit it, store the
     * append-only `quote_checks` row, and build the concise plain-words WhatsApp reply with the
     * `/l/{token}` draft link. Display copy is Naira only — never kobo, codes or tokens (R7.4).
     *
     * @return array{reply: string, verdict: string, violations: list<array{code: string, message: string}>, blocked_fees_minor: int, blocked_fees_display: string, share_link: string}
     */
    public function checkWhatsApp(string $rawText, ?string $state): array
    {
        $parsed = $this->parser->parse($rawText);
        $audit = $this->check(null, null, 'whatsapp', $state, $parsed, $rawText);

        // Stateless, non-guessable share handle for the future `/l/{token}` guest preview (M3.1).
        $token = substr(hash_hmac('sha256', 'quote-check:'.$audit['id'], (string) config('app.key')), 0, 24);
        $link = '/l/'.$token;

        $pack = StateRulePack::query()->whereKey($audit['rule']['state'])->first();

        return [
            'reply' => $this->plainReply($audit, $pack?->name ?? 'the rule pack', $link),
            'verdict' => $audit['verdict'],
            'violations' => $audit['violations'],
            'blocked_fees_minor' => $audit['blocked_fees_minor'],
            'blocked_fees_display' => NairaFormatter::format(Money::kobo($audit['blocked_fees_minor'])),
            'share_link' => $link,
        ];
    }

    /** The interactive API check (design §8): the same audit, tagged `api`, for the signed-in member. */
    public function checkApi(WkUser $user, string $rawText, ?string $state): array
    {
        $parsed = $this->parser->parse($rawText);

        return $this->check((int) $user->id, (int) $user->workspace_id, 'api', $state, $parsed, $rawText);
    }

    /**
     * The live rule check for a listing form: the same audit as a pasted quote, over values not saved yet, writing nothing.
     * Whole-naira kobo in. A fee sent as an amount is read as the smallest percent of the rent that covers it, so the cap
     * comparison is exactly the commit-time one (fee × 10 000 against rent × cap).
     *
     * @param  array{state: string, rent_minor: int, agency_fee_minor?: int|null, agency_fee_bps?: int|null, legal_fee_minor?: int|null, caution_minor?: int|null}  $input
     * @return array<string, mixed>
     */
    public function checkListing(WkUser $user, array $input): array
    {
        $rent = (int) $input['rent_minor'];
        $bps = fn (int $fee): int => intdiv($fee * 10_000 + $rent - 1, $rent);
        $agency = isset($input['agency_fee_bps']) ? intdiv($rent * (int) $input['agency_fee_bps'], 10_000) : (int) ($input['agency_fee_minor'] ?? 0);
        $legal = (int) ($input['legal_fee_minor'] ?? 0);
        $parsed = [
            'rent_naira' => intdiv($rent, 100),
            'agency_naira' => intdiv($agency, 100), 'agency_pct' => (isset($input['agency_fee_bps']) ? (int) $input['agency_fee_bps'] : $bps($agency)) / 100,
            'legal_naira' => intdiv($legal, 100), 'legal_pct' => $bps($legal) / 100,
            'caution_naira' => intdiv((int) ($input['caution_minor'] ?? 0), 100),
        ];

        return $this->check((int) $user->id, (int) $user->workspace_id, 'api', (string) $input['state'], $parsed, '', persist: false);
    }

    /** @param array{verdict: string, violations: list<array{code: string, message: string}>, blocked_fees_minor: int} $audit */
    private function plainReply(array $audit, string $packName, string $link): string
    {
        $base = rtrim((string) config('app.url'), '/').$link;

        if ($audit['verdict'] === 'unclear') {
            return sprintf('MaiGida fee check (%s): we could not read all the lines of this quote. Send the rent and each fee on its own line, for example "Rent N900,000 per year, agency 10%%, legal 10%%", or check it by hand.', $packName);
        }

        if ($audit['violations'] === []) {
            return sprintf('MaiGida fee check (%s): this quote checks out — no illegal fees found. '
                .'Lock it safely and see your full cost here: %s', $packName, $base);
        }

        $lines = [sprintf('MaiGida fee check (%s): %d problem%s found.', $packName, count($audit['violations']), count($audit['violations']) === 1 ? '' : 's')];

        foreach ($audit['violations'] as $violation) {
            $lines[] = '- '.$violation['message'];
        }

        if ($audit['blocked_fees_minor'] > 0) {
            $lines[] = sprintf('Fees you should refuse: %s.', NairaFormatter::format(Money::kobo($audit['blocked_fees_minor'])));
        }

        $lines[] = sprintf('Draft your letting safely here: %s', $base);

        return implode(' ', $lines);
    }

    /** 15% -> 1500 bps, as an integer (no float anywhere near money). */
    private function pctBps(float $pct): int
    {
        return (int) round($pct * 100);
    }

    private function pctLabel(float $pct): string
    {
        $label = (string) $pct;

        // Trim trailing zeros only after a decimal point ("1.50" -> "1.5"); never eat the
        // significant digits of a whole number ("10" must stay "10").
        return str_contains($label, '.') ? rtrim(rtrim($label, '0'), '.') : $label;
    }

    private function bpsLabel(int $bps): string
    {
        return $this->pctLabel($bps / 100);
    }

    /** A violating fee in integer kobo: the stated naira amount, or the percentage of the stated rent. */
    private function feeMinor(mixed $nairaAmount, float $pct, mixed $rentNaira): Money
    {
        if ($nairaAmount !== null && (int) $nairaAmount > 0) {
            return Money::naira((int) $nairaAmount);
        }

        if ($rentNaira !== null && (int) $rentNaira > 0) {
            return Money::naira(intdiv((int) $rentNaira * $this->pctBps($pct), 10_000));
        }

        return Money::zero();
    }
}
