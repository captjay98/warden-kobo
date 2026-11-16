<?php

declare(strict_types=1);

namespace WardenKobo\Deals;

use Carbon\CarbonImmutable;
use WardenKobo\Ui\NextStepData;

/**
 * One line of My deals (R25.2): a deal or draft the member is part of, or a pending invite. Display strings are made by the
 * app (role label, state words); this holds keys and the amount in the role-screen naira form.
 */
final readonly class DealRow
{
    public function __construct(
        public string $kind,            // deal or invite
        public ?string $ref,
        public string $item,
        public string $roleKey,
        public string $state,           // a DealState value, or "drafted"
        public ?string $amount,
        public ?NextStepData $next,
        public ?CarbonImmutable $deadline,
        public ?CarbonImmutable $updatedAt,
        public ?int $inviteId = null,
        public ?string $fromName = null,
    ) {
    }
}
