<?php

declare(strict_types=1);

namespace App\Services\Agents;

use Illuminate\Support\Facades\DB;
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
    public function __construct(private readonly CarrierLinks $links, private readonly Invites $invites, private readonly CarrierKinds $kinds) {}

    /** @param  string  $kind  agent | caretaker: what the landlord means by this invite (a caretaker is never paid a fee) */
    public function invite(WkUser $landlord, string $phone, string $kind = CarrierKinds::AGENT): int
    {
        return DB::transaction(function () use ($landlord, $phone, $kind): int {
            $id = $this->links->invite($landlord, PhoneNumber::parse($phone));
            $this->kinds->record($id, (int) $landlord->id, $kind);

            return $id;
        });
    }

    /** @return list<array{id: int, from_name: string, landlord_name: string, kind: string, expires_at: string}> invites waiting for this carrier */
    public function pendingFor(WkUser $agent): array
    {
        return array_map(
            fn (array $i): array => $i + ['landlord_name' => $i['from_name'], 'kind' => $this->kinds->ofInvite($i['id'])],
            $this->invites->pendingFor($agent),
        );
    }

    public function accept(WkUser $agent, int $inviteId): void
    {
        DB::transaction(function () use ($agent, $inviteId): void {
            $this->invites->acceptCarrier($agent, $inviteId);
            $this->kinds->accepted($inviteId, (int) $agent->id);
        });
    }

    /** @return list<array{id: int, name: string, is_default: bool, kind: string, landlord_name: string}> the landlord's linked carriers (no phone numbers); a link with no stored kind reads agent */
    public function agentsOf(WkUser $landlord): array
    {
        return array_map(
            fn (object $a): array => [
                'id' => (int) $a->id, 'name' => (string) $a->name, 'is_default' => (bool) $a->is_default,
                'kind' => $this->kinds->of((int) $landlord->id, (int) $a->id), 'landlord_name' => (string) $landlord->name,
            ],
            $this->links->acceptedFor((int) $landlord->id),
        );
    }
}
