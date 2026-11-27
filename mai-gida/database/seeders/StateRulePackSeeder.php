<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\LegalStatus;
use App\Models\StateRulePack;
use App\Services\States\StateGazetteer;
use Illuminate\Database\Seeder;

/**
 * Seeds the four State Rule Packs (MG-R2): Kaduna, FCT Abuja, Lagos and the operator default.
 *
 * Honesty rules baked into the data:
 *  - Kaduna and FCT carry `platform_rule` (never `law`): their *laws* have no statutory agency cap.
 *  - FCT ships an optional 12-month advance-rent cap that is `proposed_off` and disabled by default.
 *  - Lagos carries statutory `law` caps (10% single-agent / 15% multi-agent / 10% legal), bans caution deposits (owner ruling 27 Nov 2026), refuses the
 *    unofficial inspection fee, and keeps the 2011 prime-area exemption footnote.
 *  - NG_DEFAULT is the operator-configurable fallback, `platform_rule`, default 10%.
 *
 * Idempotent: re-running upserts each pack by its `state` key and bumps nothing else.
 */
class StateRulePackSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_merge($this->packs(), $this->defaultStatePacks()) as $pack) {
            StateRulePack::query()->updateOrCreate(
                ['state' => $pack['state']],
                $pack,
            );
        }
    }

    /**
     * Every other state: the MaiGida default (10% agency cap, nothing refused), flagged `default_rule` because no state law is
     * encoded for it (realism R-11). Lagos, Kaduna and the FCT keep their own packs above.
     *
     * @return list<array<string, mixed>>
     */
    private function defaultStatePacks(): array
    {
        $packs = [];
        foreach (StateGazetteer::STATES as $code => $name) {
            if (in_array($code, ['KD', 'FC', 'LA'], true)) {
                continue;
            }
            $packs[] = [
                'state' => $code,
                'name' => $name.' State',
                'agency_cap_bps' => 1000,
                'multi_agent_cap_bps' => null,
                'legal_cap_bps' => null,
                'refuse_inspection_fee' => false,
                'refuse_caution_deposit' => false,
                'advance_rent_months_cap' => null,
                'advance_cap_enabled' => false,
                'advance_cap_legal_status' => null,
                'legal_status' => LegalStatus::PlatformRule->value,
                'citation_text' => 'MaiGida default rule: no '.$name.' State tenancy law is encoded here. Not law.',
                'footnote_text' => 'Default rule, not '.$name.' State law. The 10% agency cap is a MaiGida platform rule.',
                'default_rule' => true,
                'version' => 1,
            ];
        }

        return $packs;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function packs(): array
    {
        return [
            [
                'state' => 'KD',
                'name' => 'Kaduna State',
                'agency_cap_bps' => 1000,
                'multi_agent_cap_bps' => null,
                'legal_cap_bps' => null,
                'refuse_inspection_fee' => false,
                'refuse_caution_deposit' => false,
                'advance_rent_months_cap' => null,
                'advance_cap_enabled' => false,
                'advance_cap_legal_status' => null,
                'legal_status' => LegalStatus::PlatformRule->value,
                'citation_text' => 'Kaduna State Landlord and Tenant Law No. 17, 2018 — carries no statutory agency fee cap.',
                'footnote_text' => 'The 10% agency cap is a MaiGida platform rule, not Kaduna State law.',
                'version' => 1,
            ],
            [
                'state' => 'FC',
                'name' => 'Federal Capital Territory, Abuja',
                'agency_cap_bps' => 1000,
                'multi_agent_cap_bps' => null,
                'legal_cap_bps' => null,
                'refuse_inspection_fee' => false,
                'refuse_caution_deposit' => false,
                'advance_rent_months_cap' => 12,
                'advance_cap_enabled' => false,
                'advance_cap_legal_status' => LegalStatus::ProposedOff->value,
                'legal_status' => LegalStatus::PlatformRule->value,
                'citation_text' => 'FCT Rental Payments (Regulation) Bill (HB. 2839) — advance-rent regulation proposed, not yet law.',
                'footnote_text' => 'The 10% agency cap is a MaiGida platform rule, not FCT law; the 12-month advance-rent cap is proposed and off by default.',
                'version' => 1,
            ],
            [
                'state' => 'LA',
                'name' => 'Lagos State',
                'agency_cap_bps' => 1000,
                'multi_agent_cap_bps' => 1500,
                'legal_cap_bps' => 1000,
                'refuse_inspection_fee' => true,
                'refuse_caution_deposit' => true,
                'advance_rent_months_cap' => null,
                'advance_cap_enabled' => false,
                'advance_cap_legal_status' => null,
                'legal_status' => LegalStatus::Law->value,
                'citation_text' => 'Section 32(2)(a), Lagos State Real Estate Regulatory Authority (LASRERA) Law; Lagos Ministry of Housing guidance.',
                'footnote_text' => 'Under the Lagos State Tenancy Law 2011, statutory exemptions apply to Apapa, Ikeja GRA, Ikoyi and Victoria Island.',
                'version' => 1,
            ],
            [
                'state' => 'NG_DEFAULT',
                'name' => 'Nigeria (operator default)',
                'agency_cap_bps' => 1000,
                'multi_agent_cap_bps' => null,
                'legal_cap_bps' => null,
                'refuse_inspection_fee' => false,
                'refuse_caution_deposit' => false,
                'advance_rent_months_cap' => null,
                'advance_cap_enabled' => false,
                'advance_cap_legal_status' => null,
                'legal_status' => LegalStatus::PlatformRule->value,
                'citation_text' => 'MaiGida operator-configured default cap (10%). Not law.',
                'footnote_text' => 'The 10% agency cap is a MaiGida platform rule, not law.',
                'default_rule' => true,
                'version' => 1,
            ],
        ];
    }
}
