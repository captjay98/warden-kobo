<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Catalog\FarmProfiles;
use WardenKobo\Accounts\MemberRegistered;

/** A new member is a farmer: sign-up gives them a farm profile and the farm-gate grant (R22.5). */
final class CreateFarmForNewMember
{
    public function handle(MemberRegistered $event): void
    {
        FarmProfiles::createFor($event->user);
    }
}
