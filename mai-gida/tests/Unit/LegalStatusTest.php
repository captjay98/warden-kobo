<?php

declare(strict_types=1);

use App\Enums\LegalStatus;

test('legal status badges name the exact honesty label', function (): void {
    expect(LegalStatus::Law->label())->toBe('LAW')
        ->and(LegalStatus::PlatformRule->label())->toBe('PLATFORM RULE · NOT LAW')
        ->and(LegalStatus::ProposedOff->label())->toBe('PROPOSED · OFF');
});

test('legal status exposes the design enum values', function (): void {
    expect(LegalStatus::Law->value)->toBe('law')
        ->and(LegalStatus::PlatformRule->value)->toBe('platform_rule')
        ->and(LegalStatus::ProposedOff->value)->toBe('proposed_off')
        ->and(LegalStatus::from('platform_rule'))->toBe(LegalStatus::PlatformRule)
        ->and(LegalStatus::PlatformRule->isLaw())->toBeFalse();
});
