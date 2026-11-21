<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\TransitionTable;
use WardenKobo\Escrow\UnauthorizedActorException;
use WardenKobo\Parties\PartyGate;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/**
 * Screens address a deal by its ref; it is looked up in the signed-in workspace only, and only a party to it may open it
 * (R22): anyone else gets "not found", and the role of every action comes from PartyGate, never from the request.
 */
trait FindsDeal
{
    protected function draftOrFail(Engine $engine): Draft
    {
        $draft = $engine->warden()->draftByRef($this->ref);
        abort_if($draft === null, 404);
        abort_if($this->rolesOn($draft) === [], 404);

        return $draft;
    }

    protected function dealOrFail(Engine $engine): Deal
    {
        $deal = Deal::findByDraft($engine->workspaceId(), $this->draftOrFail($engine)->id);
        abort_if($deal === null, 404);

        return $deal;
    }

    /** The signed-in member's roles on this deal: the deal's own records decide, never the request. @return list<string> */
    protected function rolesOn(Draft|Deal $subject): array
    {
        return app(PartyGate::class)->roles($this->actor(), $subject);
    }

    /** A screen that is only for one role (the buyer's codes): any other party sees "not found". */
    protected function requireRole(Engine $engine, string $role): void
    {
        abort_unless(in_array($role, $this->rolesOn($this->draftOrFail($engine)), true), 404);
    }

    /** Check the role before doing any work the event needs (an upload, a proof): the same refusal PartyGate gives. */
    protected function authorizeEvent(Deal $deal, EscrowEvent $event): void
    {
        $roles = $this->rolesOn($deal);
        if ($roles === []) {
            throw new NotFoundHttpException('Not found.');
        }
        if (array_intersect(TransitionTable::actorsFor($event), $roles) === []) {
            throw new UnauthorizedActorException($event, $roles[0]);
        }
    }

    /** The deal's own approved windows; a legacy deal shows the config defaults (DL-R6.4). */
    protected function windows(Deal $deal): \WardenKobo\Escrow\DealWindows
    {
        return $deal->windows ?? \WardenKobo\Escrow\DealWindows::defaults();
    }

    protected function gate(): PartyGate
    {
        return app(PartyGate::class);
    }

    protected function actor(): WkUser
    {
        $user = auth()->user();
        abort_unless($user instanceof WkUser, 404);

        return $user;
    }

    /** @return array<string, array{name: string, short: string, city: string}> */
    protected function parks(): array
    {
        return config('parks.list');
    }
}
