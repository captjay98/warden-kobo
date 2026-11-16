<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use WardenKobo\Auth\WkUser;
use WardenKobo\Deals\DealRow;
use WardenKobo\Deals\MyDeals;
use WardenKobo\Escrow\DealState;
use WardenKobo\Invites\InviteRefusedException;
use WardenKobo\Invites\Invites;
use WardenKobo\Workspace\Engine;

/** My orders (R25): every deal the member holds a role on, with the role, the state and the next step, plus pending driver invites. */
#[Layout('layouts.app')]
#[Title('My orders')]
final class OrdersPage extends Component
{
    public string $tab = 'open';

    public ?string $notice = null;

    public function show(string $tab): void
    {
        $this->tab = $tab === 'finished' ? 'finished' : 'open';
    }

    public function acceptInvite(int $id, Invites $invites): void
    {
        $this->notice = null;
        try {
            $invites->acceptCarrier($this->member(), $id);
        } catch (InviteRefusedException $e) {
            $this->notice = $this->refusal($e);
        }
    }

    public function declineInvite(int $id, Invites $invites): void
    {
        $this->notice = null;
        try {
            $invites->declineCarrier($this->member(), $id);
        } catch (InviteRefusedException $e) {
            $this->notice = $this->refusal($e);
        }
    }

    public function render(MyDeals $deals, Engine $engine): View
    {
        $rows = $deals->for($this->member());
        $finished = fn (DealRow $r): bool => $r->kind === 'deal' && $r->state !== 'drafted' && DealState::from($r->state)->isTerminal();
        $open = array_values(array_filter($rows, fn (DealRow $r): bool => ! $finished($r)));
        $done = array_values(array_filter($rows, $finished));

        return view('livewire.orders-page', ['open' => $open, 'done' => $done, 'rows' => $this->tab === 'finished' ? $done : $open, 'now' => $engine->clock()->now()]);
    }

    private function refusal(InviteRefusedException $e): string
    {
        return in_array($e->reason, ['mismatch', 'unknown'], true) ? __('accounts.orders.invite_not_yours') : $e->getMessage();
    }

    private function member(): WkUser
    {
        $user = auth()->user();
        abort_unless($user instanceof WkUser && $user->kind === 'member', 404);

        return $user;
    }
}
