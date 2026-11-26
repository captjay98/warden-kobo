<?php

declare(strict_types=1);

namespace App\Services\Quotes;

use App\Models\StateRulePack;
use Illuminate\Support\Facades\DB;
use WardenKobo\Clock\Clocks;
use WardenKobo\Money\Money;

/**
 * Deterministic quote audit against a State Rule Pack (MG-R2, MG-R9.1). This is the only place a
 * pasted quote's fees meet the caps; every amount is integer naira/kobo through `Money`, and the
 * result is appended to the append-only `quote_checks` table.
 */
final class QuoteCheckService
{
    /**
     * Audit a parsed quote and append the `quote_checks` row.
     *
     * @param  array<string, mixed>  $parsed  fields from `QuoteParserInterface`
     * @return array{verdict: string, violations: list<array{code: string, message: string}>, blocked_fees_minor: int}
     */
    public function check(?int $userId, ?int $workspaceId, string $channel, ?string $state, array $parsed, string $rawText): array
    {
        $pack = $state !== null && $state !== ''
            ? StateRulePack::query()->whereKey($state)->first() ?? StateRulePack::query()->findOrFail('NG_DEFAULT')
            : StateRulePack::query()->findOrFail('NG_DEFAULT');

        $violations = [];
        $blocked = Money::zero();

        // Agency percentage above the pack cap (bps compared as integers — no float money).
        $agencyPct = $parsed['agency_pct'] ?? null;
        if ($agencyPct !== null && $this->pctBps($agencyPct) > $pack->agency_cap_bps) {
            $violations[] = [
                'code' => 'agency_over_cap',
                'message' => sprintf('Agency fee of %s%% exceeds the %s cap of %s%%.', $this->pctLabel($agencyPct), $pack->name, $this->bpsLabel((int) $pack->agency_cap_bps)),
            ];
            $blocked = $blocked->add($this->feeMinor($parsed['agency_naira'] ?? null, $agencyPct, $parsed['rent_naira'] ?? null));
        }

        // Legal fee above the pack cap (when the pack sets one).
        $legalPct = $parsed['legal_pct'] ?? null;
        if ($legalPct !== null && $pack->legal_cap_bps !== null && $this->pctBps($legalPct) > (int) $pack->legal_cap_bps) {
            $violations[] = [
                'code' => 'legal_over_cap',
                'message' => sprintf('Legal fee of %s%% exceeds the %s cap of %s%%.', $this->pctLabel($legalPct), $pack->name, $this->bpsLabel((int) $pack->legal_cap_bps)),
            ];
            $blocked = $blocked->add($this->feeMinor($parsed['legal_naira'] ?? null, $legalPct, $parsed['rent_naira'] ?? null));
        }

        // A refused fee is refused whatever its size.
        $inspection = $parsed['inspection_naira'] ?? null;
        if ($pack->refuse_inspection_fee && $inspection !== null && (int) $inspection > 0) {
            $violations[] = [
                'code' => 'inspection_fee_refused',
                'message' => sprintf('The %s rule pack refuses inspection fees — do not pay this charge.', $pack->name),
            ];
            $blocked = $blocked->add(Money::naira((int) $inspection));
        }

        // Advance-rent months above the pack cap (only when the cap is enabled).
        $advanceMonths = $parsed['advance_months'] ?? null;
        if ($pack->advance_cap_enabled && $pack->advance_rent_months_cap !== null
            && $advanceMonths !== null && (int) $advanceMonths > (int) $pack->advance_rent_months_cap) {
            $violations[] = [
                'code' => 'advance_over_cap',
                'message' => sprintf('%d months upfront exceeds the %s cap of %d months.', (int) $advanceMonths, $pack->name, (int) $pack->advance_rent_months_cap),
            ];
        }

        $verdict = $violations === [] ? 'clean' : 'flagged';

        DB::table('quote_checks')->insert([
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
        ]);

        return [
            'verdict' => $verdict,
            'violations' => $violations,
            'blocked_fees_minor' => $blocked->minor(),
        ];
    }

    /** 15% -> 1500 bps, as an integer (no float anywhere near money). */
    private function pctBps(float $pct): int
    {
        return (int) round($pct * 100);
    }

    private function pctLabel(float $pct): string
    {
        return rtrim(rtrim((string) $pct, '0'), '.');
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
