<?php

declare(strict_types=1);

namespace App\Livewire;

use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use WardenKobo\Accounts\InvalidPhoneException;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\InviteRefusedException;
use WardenKobo\Workspace\Engine;

/** V7 My drivers: the vendor's accepted drivers, open invites (cancel one) and "Send invite" by phone (R23.9). */
#[Layout('layouts.app')]
#[Title('My drivers')]
final class DriversPage extends Component
{
    public string $phone = '';

    public ?string $error = null;

    public function send(CarrierLinks $links): void
    {
        $this->error = null;
        try {
            $links->invite($this->member(), PhoneNumber::parse($this->phone));
            $this->phone = '';
        } catch (InvalidPhoneException|InviteRefusedException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function cancel(int $id, CarrierLinks $links): void
    {
        $this->error = null;
        try {
            $links->cancel($this->member(), $id);
        } catch (InviteRefusedException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function render(CarrierLinks $links, Engine $engine): View
    {
        $me = $this->member();
        $now = $engine->clock()->now();
        $pending = [];
        foreach ($links->pendingFrom($me->id) as $invite) {
            $name = WkUser::query()->where('kind', 'member')->where('phone', $invite->phone)->value('name');
            $pending[] = ['id' => $invite->id, 'name' => $name ?? $invite->phone, 'phone' => $invite->phone,
                'hours' => max(0, (int) ceil($now->diffInMinutes(CarbonImmutable::parse($invite->expires_at), false) / 60))];
        }

        return view('livewire.drivers-page', ['accepted' => $links->acceptedFor($me->id), 'pending' => $pending]);
    }

    private function member(): WkUser
    {
        $user = auth()->user();
        abort_unless($user instanceof WkUser && $user->kind === 'member', 404);

        return $user;
    }
}
