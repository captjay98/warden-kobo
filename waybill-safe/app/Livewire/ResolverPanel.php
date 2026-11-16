<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\FindsDeal;
use App\Support\RoleLabel;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WardenKobo\Escrow\AllocationMismatchException;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Escrow\UnconfirmedPayoutAccountException;
use WardenKobo\Money\InvalidNairaInputException;
use WardenKobo\Money\Money;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Money\NairaInput;
use WardenKobo\Queries\DealEvents;
use WardenKobo\Queries\LedgerVerifier;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;

/**
 * R1: the Platform Dispute Resolver splits what remains of the hold, in naira typed as text (design 18.3). The live
 * difference is shown and the button stays disabled until it is zero; the engine re-checks the exact sum (R8.3).
 * A payee whose payout account changed since approval is shown with both fingerprints and needs a confirmation (R8.6).
 */
#[Layout('layouts.app')]
final class ResolverPanel extends Component
{
    use FindsDeal;

    public const PARTIES = ['buyer', 'seller', 'carrier', 'platform'];

    #[Locked]
    public string $ref;

    public string $buyer = '';

    public string $seller = '';

    public string $carrier = '';

    public string $platform = '';

    /** @var list<string> */
    public array $confirm = [];

    public bool $balanced = false;

    public ?string $done = null;

    public ?string $error = null;

    public function mount(string $ref, Engine $engine): void
    {
        $this->ref = $ref;
        $this->requireRole($engine, 'resolver');
        $this->dealOrFail($engine);
    }

    public function resolve(Engine $engine): void
    {
        $this->error = null;
        $deal = $this->dealOrFail($engine);
        $amounts = $this->amounts();
        if ($amounts === null) {
            $this->error = 'Every amount must be naira, like 150000 or 150000.50.';

            return;
        }
        try {
            $this->gate()->apply($this->actor(), $deal, EscrowEvent::Resolve, 'resolve:'.$deal->id.':'.md5((string) json_encode($amounts + $this->confirm)), $amounts + ['confirm_new_account' => array_values($this->confirm)]);
            $this->done = 'Resolved';
        } catch (AllocationMismatchException $e) {
            $this->error = 'The split must add up to exactly what is held. '.$e->getMessage();
        } catch (UnconfirmedPayoutAccountException $e) {
            $this->error = 'Confirm the new account belongs to the '.RoleLabel::for($e->role).' before paying it.';
        } catch (IllegalTransitionException) {
            $this->error = 'Only a disputed deal can be resolved.';
        }
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);
        $deal = $this->dealOrFail($engine);
        $remaining = $deal->state->value === 'disputed_pending_resolution' ? $this->remaining($engine, $deal->id) : 0;
        $amounts = $this->amounts();
        $difference = null;
        if ($amounts !== null) {
            $sum = Money::zero();
            foreach ($amounts as $kobo) {
                $sum = $sum->add(Money::kobo($kobo));
            }
            $difference = Money::kobo($remaining)->sub($sum)->minor();
        }
        $this->balanced = $difference === 0 && $remaining > 0;

        return view('livewire.resolver-panel', [
            'draft' => $draft,
            'state' => $deal->state->value,
            'remaining' => $remaining,
            'difference' => $difference,
            'blocked' => DealEvents::blocked($engine->workspaceId(), $deal->id),
            'changed' => $this->changedAccounts($draft->payload, $deal->id),
            'naira' => fn (int $k): string => NairaFormatter::forRole($k),
        ])->title('Resolve WS-'.$this->ref);
    }

    /** @return array<string, int>|null */
    private function amounts(): ?array
    {
        $out = [];
        foreach (self::PARTIES as $party) {
            $text = trim($this->{$party});
            try {
                $out[$party] = $text === '' ? 0 : NairaInput::parse($text);
            } catch (InvalidNairaInputException) {
                return null;
            }
        }

        return $out;
    }

    private function remaining(Engine $engine, int $dealId): int
    {
        $report = LedgerVerifier::verify($engine->workspaceId(), $dealId);
        foreach ($report['checks'] as $check) {
            if ($check['name'] === 'hold_matches_entries') {
                return (int) $check['actual_minor'];
            }
        }

        return 0;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, array{old: string, new: string}>
     */
    private function changedAccounts(array $payload, int $dealId): array
    {
        $out = [];
        foreach (['seller', 'carrier'] as $role) {
            $approved = (string) ($payload['payout_accounts'][$role] ?? '');
            $live = app(PayoutAccountResolver::class)->fingerprint((string) $dealId, $role);
            if ($approved !== '' && $approved !== $live) {
                $out[$role] = ['old' => $approved, 'new' => $live];
            }
        }

        return $out;
    }
}
