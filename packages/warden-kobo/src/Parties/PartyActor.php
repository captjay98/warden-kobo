<?php

declare(strict_types=1);

namespace WardenKobo\Parties;

/** Who acts and in which role, decided by PartyGate from the deal's records and never from the request. */
final class PartyActor
{
    public function __construct(public readonly int $userId, public readonly string $role)
    {
    }

    /** The reference used in payloads and approvals (design 20.2). */
    public function ref(): string
    {
        return 'user:'.$this->userId;
    }
}
