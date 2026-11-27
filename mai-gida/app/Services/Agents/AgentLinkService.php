<?php

declare(strict_types=1);

namespace App\Services\Agents;

use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;

/**
 * A landlord's standing link to their letting agent (R23.9): the landlord invites the agent's phone, the agent accepts
 * in the app, and only a linked agent can be the carrier on that landlord's letting. All through the package; the app
 * writes no invite or link row itself.
 */
final class AgentLinkService
{
    public function __construct(private readonly CarrierLinks $links, private readonly Invites $invites) {}

    public function invite(WkUser $landlord, string $phone): int
    {
        return $this->links->invite($landlord, PhoneNumber::parse($phone));
    }

    /** @return list<array{id: int, from_name: string, expires_at: string}> invites waiting for this agent */
    public function pendingFor(WkUser $agent): array
    {
        return $this->invites->pendingFor($agent);
    }

    public function accept(WkUser $agent, int $inviteId): void
    {
        $this->invites->acceptCarrier($agent, $inviteId);
    }

    /** @return list<array{id: int, name: string, is_default: bool}> the landlord's linked agents (no phone numbers) */
    public function agentsOf(WkUser $landlord): array
    {
        return array_map(
            fn (object $a): array => ['id' => (int) $a->id, 'name' => (string) $a->name, 'is_default' => (bool) $a->is_default],
            $this->links->acceptedFor((int) $landlord->id),
        );
    }
}
