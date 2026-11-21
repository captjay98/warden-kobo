<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Component;
use WardenKobo\Escrow\CodeIssuer;
use WardenKobo\Escrow\CodesNotOpenException;
use WardenKobo\Escrow\DealState;
use WardenKobo\Ui\NextStep;
use WardenKobo\Ui\NextStepData;
use WardenKobo\Ui\NextStepResolver;
use WardenKobo\Workspace\WorkspaceContext;

/**
 * The buyer's code screen (design 18.6). The plaintext codes are sent to the browser in a `codes-revealed` event and
 * never held in a property, so they are not in the snapshot and no re-render or poll can send them again (R19.5, R7.4).
 * There is no wire:poll. After a reload `$issued` is true, so only "Get new codes" is offered.
 */
final class CodeReveal extends Component implements NextStep
{
    public int $dealId;

    public bool $issued = false;

    public function mount(int $dealId): void
    {
        $this->dealId = $dealId;
        $this->issued = DB::table('escrow_codes')->where('deal_id', $dealId)->where('workspace_id', WorkspaceContext::id())
            ->whereNull('revoked_at')->whereNull('consumed_at')->exists();
    }

    public function reveal(): void
    {
        if ($this->issued) {
            return;
        }
        $this->issueAndSend();
    }

    /** Revokes the old pair (R7.3) and issues and sends a new one. */
    public function getNewCodes(): void
    {
        $this->issueAndSend();
    }

    public function nextStep(): ?NextStepData
    {
        $deal = DB::table('escrow_deals')->where('id', $this->dealId)->where('workspace_id', WorkspaceContext::id())->first();
        if ($deal === null) {
            return null;
        }

        return NextStepResolver::forState(DealState::from($deal->state), 'buyer', $deal->deadline_at === null ? null : \Carbon\CarbonImmutable::parse($deal->deadline_at));
    }

    public function render(): View
    {
        $state = DB::table('escrow_deals')->where('id', $this->dealId)->where('workspace_id', WorkspaceContext::id())->value('state');

        // A code can act only while the parcel waits at the destination (state `arrived`): in dispute or any other state the buttons are gone (tour B4).
        return view('wk::livewire.code-reveal', ['step' => $this->nextStep(), 'now' => WorkspaceContext::clock()->now(), 'codesOpen' => $state === DealState::Arrived->value]);
    }

    private function issueAndSend(): void
    {
        try {
            $codes = (new CodeIssuer(WorkspaceContext::id(), WorkspaceContext::clock()))->issue($this->dealId);
        } catch (CodesNotOpenException) {
            $this->issued = false;

            return;
        }
        $this->issued = true;
        $this->dispatch('codes-revealed', dealId: $this->dealId, release: $codes['release'], reject: $codes['reject']);
    }
}
