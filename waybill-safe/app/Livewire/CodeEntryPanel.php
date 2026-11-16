<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\FindsDeal;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WardenKobo\Escrow\CodeLockedException;
use WardenKobo\Escrow\CodesNotOpenException;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Escrow\InvalidCodeException;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Engine;

/**
 * D3: the driver types the four digits the buyer gives. The fee is paid whichever code it is; a wrong code is counted and
 * five in a row lock entry for 15 minutes (R7.2). The code typed is cleared after every attempt and is never logged.
 */
#[Layout('layouts.app')]
final class CodeEntryPanel extends Component
{
    use FindsDeal;

    #[Locked]
    public string $ref;

    public string $code = '';

    public ?string $outcome = null;

    public ?string $notice = null;

    public function mount(string $ref, Engine $engine): void
    {
        $this->ref = $ref;
        $this->dealOrFail($engine);
    }

    public function submit(Engine $engine): void
    {
        $this->validate(['code' => ['required', 'regex:/^\d{4}$/']], ['code.regex' => 'A code is four digits.', 'code.required' => 'A code is four digits.']);
        $deal = $this->dealOrFail($engine);
        $code = $this->code;
        $this->code = '';
        $this->notice = null;

        try {
            $result = $this->gate()->enterCode($this->actor(), $deal, $code, 'code:'.$deal->id.':'.bin2hex(random_bytes(8)));
            $this->outcome = ($result['event'] ?? '') === 'release' ? 'Released' : 'Rejected';
        } catch (InvalidCodeException $e) {
            $this->notice = $e->attemptsLeft > 0
                ? "That code is not right. {$e->attemptsLeft} tries left."
                : 'That code is not right. Entry is locked for 15 minutes.';
        } catch (CodeLockedException) {
            $this->notice = 'Too many wrong codes. Try again in 15 minutes.';
        } catch (CodesNotOpenException|IllegalTransitionException) {
            $this->notice = 'Codes only work while the parcel is waiting at the park.';
        } catch (WardenTamperException) {
            $this->notice = 'The payment was stopped and a person will review it. Nothing was paid out.';
        }
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);

        return view('livewire.code-entry-panel', [
            'draft' => $draft,
            'fee' => array_sum(PlainWords::legsFor(PayoutPlanner::projectDraft($draft->payload, 'release'), 'carrier')),
        ])->title('Waybill WS-'.$this->ref);
    }
}
