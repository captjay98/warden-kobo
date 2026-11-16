<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use WardenKobo\Auth\WkUser;
use WardenKobo\Inbox\Inbox;

/** I1: the member's own simulated SMS, newest first. Opening it marks them read (R24). */
#[Layout('layouts.app')]
#[Title('Inbox')]
final class MessagesPage extends Component
{
    public int $page = 1;

    public function older(): void
    {
        $this->page++;
    }

    public function render(Inbox $inbox): View
    {
        $user = auth()->user();
        abort_unless($user instanceof WkUser && $user->kind === 'member', 404);
        $result = $inbox->for($user, $this->page);

        return view('livewire.messages-page', ['messages' => $result['messages'], 'hasMore' => $result['has_more']]);
    }
}
