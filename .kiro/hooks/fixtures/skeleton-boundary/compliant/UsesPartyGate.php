<?php
// @target input-run/app/Services/ActThroughPartyGate.php
namespace App\Services;

use WardenKobo\Parties\PartyGate;

final class ActThroughPartyGate
{
    public function __construct(private readonly PartyGate $gate)
    {
    }

    public function approve(object $actor, object $draft, string $hash): void
    {
        $this->gate->approve($actor, $draft, $hash);
    }
}
