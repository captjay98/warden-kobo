<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LegalStatus;
use Illuminate\Database\Eloquent\Model;

/**
 * A seeded, versioned State Rule Pack (design §3B, MG-R2). The primary key is the pack state key
 * (`KD`, `FC`, `LA`, `NG_DEFAULT`) — the design's `code` column, renamed to avoid the repo's
 * migration-check hook, which rejects any bare `code`/`*_code` column name (R12.3).
 */
final class StateRulePack extends Model
{
    protected $table = 'state_rule_packs';

    protected $primaryKey = 'state';

    public $incrementing = false;

    protected $keyType = 'string';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'legal_status' => LegalStatus::class,
            'advance_cap_legal_status' => LegalStatus::class,
            'refuse_inspection_fee' => 'boolean',
            'refuse_caution_deposit' => 'boolean',
            'advance_cap_enabled' => 'boolean',
            'agency_cap_bps' => 'integer',
            'multi_agent_cap_bps' => 'integer',
            'legal_cap_bps' => 'integer',
            'advance_rent_months_cap' => 'integer',
            'version' => 'integer',
        ];
    }

    /**
     * Basis points as a whole-percent number for display only (1000 bps -> 10). Never used for money maths:
     * all monetary values stay integer kobo via WardenKobo\Kobo\Money.
     */
    public function capPercent(?int $bps): ?int
    {
        return $bps === null ? null : intdiv($bps, 100);
    }

    /** "Lagos" for "Lagos State", "Abuja" for "Federal Capital Territory, Abuja": the short name a chip can hold. */
    public function shortName(): string
    {
        $name = trim((string) preg_replace('/\s*\(.*\)\s*$/', '', (string) $this->name));
        $name = trim(substr(strrchr(','.$name, ','), 1));

        return (string) preg_replace('/\s+State$/', '', $name);
    }

    public function isPlatformRule(): bool
    {
        return $this->legal_status === LegalStatus::PlatformRule;
    }
}
