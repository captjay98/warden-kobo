<?php

declare(strict_types=1);

namespace WardenKobo\Parties;

use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Clock\Clock;
use WardenKobo\Clock\Clocks;
use WardenKobo\Escrow\CodeEntry;
use WardenKobo\Escrow\CodeIssuer;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\Escrow;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Warden\Draft;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Warden\Warden;

/**
 * The only way an app acts on a deal for a person (R22.2, design 20.4). The role is derived from the member's party rows and
 * grants, never from the request: a non-party gets "not found", a party in the wrong role gets UnauthorizedActorException,
 * and an allowed event runs through Escrow with the member's id written beside the role.
 */
final class PartyGate
{
    public const ALL_ROLES = ['proposer', 'approver', 'buyer', 'seller', 'carrier', 'origin', 'destination', 'resolver'];

    /**
     * The member's roles on a draft or its deal.
     *
     * @return list<string>
     */
    public function roles(WkUser $user, Draft|Deal $subject): array
    {
        $draftId = $subject instanceof Deal ? $subject->draftId : $subject->id;
        $hasDeal = $subject instanceof Deal || DB::table('escrow_deals')->where('draft_id', $draftId)->exists();

        return $this->rolesOnDraft($user, $subject->workspaceId, $draftId, $hasDeal);
    }

    /**
     * Same answer as roles(), from ids, for lists such as My deals.
     *
     * @return list<string>
     */
    public function rolesOnDraft(WkUser $user, int $workspaceId, int $draftId, bool $hasDeal): array
    {
        if ((int) $user->workspace_id !== $workspaceId) {
            return [];
        }
        $kind = DB::table('workspaces')->where('id', $workspaceId)->value('kind');
        if ($user->kind === 'judge' || $user->kind === 'owner') {
            return $kind === 'live' ? [] : self::ALL_ROLES;
        }
        if ($user->kind !== 'member' || $kind !== 'live') {
            return [];
        }

        $roles = DB::table('deal_parties')->where('draft_id', $draftId)->where('user_id', $user->id)->pluck('role')->map(fn ($r): string => (string) $r)->all();

        $payload = json_decode((string) DB::table('warden_drafts')->where('id', $draftId)->value('payload'), true, 512, JSON_THROW_ON_ERROR) ?? [];
        $locations = is_array($payload['locations'] ?? null) ? $payload['locations'] : [];
        foreach (DB::table('wk_grants')->where('user_id', $user->id)->get(['role', 'scope_ref']) as $grant) {
            $match = match ($grant->role) {
                'origin', 'destination' => $grant->scope_ref !== null && ($locations[$grant->role] ?? null) === $grant->scope_ref,
                'resolver' => $grant->scope_ref === null && $hasDeal,
                default => false,
            };
            if ($match) {
                $roles[] = (string) $grant->role;
            }
        }

        return array_values(array_unique($roles));
    }

    /**
     * Apply a person's event as the member's own role.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed> the stored result of the event
     *
     * @throws NotFoundHttpException the member holds no role on this deal
     * @throws UnauthorizedActorException the member's roles do not include one the table allows for the event
     */
    public function apply(WkUser $user, Deal $deal, EscrowEvent $event, string $key, array $input = []): array
    {
        $actor = $this->actor($user, $deal, TransitionTable::actorsFor($event), $event);

        return $this->escrow($deal->workspaceId)->applyAsPerson($deal->id, $event, $actor->role, $actor->userId, $key, $input);
    }

    /** @throws NotFoundHttpException @throws UnauthorizedActorException */
    public function approve(WkUser $user, Draft $draft, string $hash): Deal
    {
        $actor = $this->actor($user, $draft, TransitionTable::actorsFor(EscrowEvent::Approve), EscrowEvent::Approve);

        return $this->warden($draft->workspaceId)->approve($draft, $hash, $actor->ref());
    }

    /** The proposer or the approver may cancel an open draft. */
    public function cancelDraft(WkUser $user, Draft $draft, string $key, ?string $replacedByRef = null): void
    {
        $actor = $this->actor($user, $draft, ['proposer', 'approver'], EscrowEvent::RejectDraft);

        $this->warden($draft->workspaceId)->cancelDraft($draft, $actor->ref(), $key, $replacedByRef, $actor->role, $actor->userId);
    }

    /**
     * The Release and Reject Codes go to the buyer only (R22.11).
     *
     * @return array{release: string, reject: string}
     */
    public function issueCodes(WkUser $user, Deal $deal): array
    {
        $this->actor($user, $deal, ['buyer'], EscrowEvent::Release);

        return (new CodeIssuer($deal->workspaceId, $this->clock($deal->workspaceId)))->issue($deal->id);
    }

    /**
     * Only the carrier can enter a code (R22.11).
     *
     * @return array<string, mixed>
     */
    public function enterCode(WkUser $user, Deal $deal, string $code, string $key, EscrowEvent $rejectEvent = EscrowEvent::RejectParcel): array
    {
        $actor = $this->actor($user, $deal, ['carrier'], EscrowEvent::Release);
        $clock = $this->clock($deal->workspaceId);

        return (new CodeEntry($deal->workspaceId, $clock, $this->escrow($deal->workspaceId)))->enter($deal->id, $code, $key, $actor->userId, $rejectEvent);
    }

    /**
     * @param  list<string>  $allowedRoles  the roles the table (or the rule) lets act, in order of preference
     */
    private function actor(WkUser $user, Draft|Deal $subject, array $allowedRoles, EscrowEvent $event): PartyActor
    {
        $roles = $this->roles($user, $subject);
        if ($roles === []) {
            throw new NotFoundHttpException('Not found.');
        }
        foreach ($allowedRoles as $role) {
            if (in_array($role, $roles, true)) {
                return new PartyActor((int) $user->id, $role);
            }
        }

        throw new UnauthorizedActorException($event, $roles[0]);
    }

    private function clock(int $workspaceId): Clock
    {
        return Clocks::forWorkspace($workspaceId);
    }

    private function resolver(): ?PayoutAccountResolver
    {
        return app()->bound(PayoutAccountResolver::class) ? app(PayoutAccountResolver::class) : null;
    }

    private function escrow(int $workspaceId): Escrow
    {
        return new Escrow($workspaceId, $this->clock($workspaceId), $this->resolver());
    }

    private function warden(int $workspaceId): Warden
    {
        return new Warden($workspaceId, $this->clock($workspaceId), null, $this->resolver());
    }
}
