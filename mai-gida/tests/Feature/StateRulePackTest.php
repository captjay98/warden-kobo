<?php

declare(strict_types=1);

use App\Enums\LegalStatus;
use App\Models\StateRulePack;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed(StateRulePackSeeder::class);
});

test('Kaduna and FCT are labelled platform_rule not law', function (): void {
    $kaduna = StateRulePack::query()->findOrFail('KD');
    $fct = StateRulePack::query()->findOrFail('FC');

    expect($kaduna->legal_status)->toBe(LegalStatus::PlatformRule)
        ->and($fct->legal_status)->toBe(LegalStatus::PlatformRule);

    expect($kaduna->legal_status->value)->toBe('platform_rule')
        ->and($kaduna->legal_status->value)->not->toBe('law')
        ->and($fct->legal_status->value)->not->toBe('law');

    expect($kaduna->isPlatformRule())->toBeTrue();
    expect($fct->isPlatformRule())->toBeTrue();

    // Both cite a real instrument without dressing the platform cap up as statutory.
    expect($kaduna->citation_text)->toContain('Kaduna State Landlord and Tenant Law No. 17, 2018');
    expect($fct->citation_text)->toContain('HB. 2839');
});

test('FCT 12-month cap is proposed_off by default', function (): void {
    $fct = StateRulePack::query()->findOrFail('FC');

    expect($fct->advance_rent_months_cap)->toBe(12)
        ->and($fct->advance_cap_enabled)->toBeFalse()
        ->and($fct->advance_cap_legal_status)->toBe(LegalStatus::ProposedOff)
        ->and($fct->advance_cap_legal_status->label())->toBe('PROPOSED · OFF');

    // The pack's own legal status stays platform_rule — the label applies to the advance cap alone.
    expect($fct->legal_status)->toBe(LegalStatus::PlatformRule);
});

test('Lagos enforces 10% single-agent, 10% legal, refuses inspection fee and caution deposit, includes 2011 prime-area footnote', function (): void {
    $lagos = StateRulePack::query()->findOrFail('LA');

    expect($lagos->legal_status)->toBe(LegalStatus::Law)
        ->and($lagos->agency_cap_bps)->toBe(1000)
        ->and($lagos->multi_agent_cap_bps)->toBe(1500)
        ->and($lagos->legal_cap_bps)->toBe(1000)
        ->and($lagos->refuse_inspection_fee)->toBeTrue()
        ->and($lagos->refuse_caution_deposit)->toBeTrue()
        ->and(StateRulePack::query()->findOrFail('KD')->refuse_caution_deposit)->toBeFalse();

    expect($lagos->capPercent($lagos->agency_cap_bps))->toBe(10)
        ->and($lagos->capPercent($lagos->legal_cap_bps))->toBe(10)
        ->and($lagos->capPercent($lagos->multi_agent_cap_bps))->toBe(15);

    expect($lagos->citation_text)->toContain('LASRERA')
        ->and($lagos->citation_text)->toContain('32(2)(a)');

    expect($lagos->footnote_text)->toContain('2011');
    foreach (['Apapa', 'Ikeja GRA', 'Ikoyi', 'Victoria Island'] as $area) {
        expect($lagos->footnote_text)->toContain($area);
    }
});
