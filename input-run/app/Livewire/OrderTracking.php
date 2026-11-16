<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\FindsDeal;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Queries\DealEvents;
use WardenKobo\Queries\DealStatusQuery;
use WardenKobo\Queries\LedgerTapeQuery;
use WardenKobo\Ui\NextStepData;
use WardenKobo\Ui\NextStepResolver;
use WardenKobo\Warden\Warden;
use WardenKobo\Warden\WardenTamperException;
use WardenKobo\Workspace\Engine;

/**
 * B2 and B5: the buyer's tracking page (timeline, next step and its deadline, cancel while unsent) and, once the deal is
 * finished, the outcome with where the money went, read from the ledger itself (R6.5, R19.6).
 */
#[Layout('layouts.app')]
final class OrderTracking extends Component
{
    use FindsDeal;

    /** The headline of each finished state. */
    private const OUTCOMES = [
        'completed_released' => 'Released',
        'completed_auto_released' => 'Released automatically',
        'completed_returned_refunded' => 'Refunded',
        'completed_not_returned' => 'Paid to the feed mill',
        'cancelled_refunded' => 'Cancelled and refunded',
        'expired_refunded' => 'Refunded: not sent in time',
        'resolved' => 'Resolved by a person',
    ];

    #[Locked]
    public string $ref;

    public ?string $error = null;

    public function mount(string $ref, Engine $engine): void
    {
        $this->ref = $ref;
        $this->dealOrFail($engine);
    }

    public function cancel(Engine $engine): void
    {
        $deal = $this->dealOrFail($engine);
        try {
            $engine->escrow()->apply($deal->id, EscrowEvent::Cancel, 'buyer', "cancel:{$deal->id}");
        } catch (IllegalTransitionException) {
            $this->error = 'The load was already sent, so the deal can no longer be cancelled.';
        } catch (WardenTamperException) {
            $this->error = 'The refund was stopped and a person will review it.';
        }
    }

    public function render(Engine $engine): View
    {
        $draft = $this->draftOrFail($engine);
        $deal = $this->dealOrFail($engine);
        $ws = $engine->workspaceId();
        $state = $deal->state;
        $paid = [];
        foreach (LedgerTapeQuery::forDeal($ws, $deal->id) as $row) {
            if ($row['direction'] === 'credit' && ! str_starts_with($row['account'], 'hold:')) {
                $paid[] = $row;
            }
        }

        return view('livewire.order-tracking', [
            'draft' => $draft,
            'state' => $state->value,
            'outcome' => self::OUTCOMES[$state->value] ?? null,
            'events' => DealEvents::forDeal($ws, $deal->id),
            'status' => DealStatusQuery::forRef($ws, $this->ref, 'buyer'),
            'step' => $this->step($state, $deal->deadlineAt),
            'now' => $engine->clock()->now(),
            'paid' => $paid,
            'payer' => Warden::payerReference($ws, $draft->id),
            'accountNow' => $this->accountNow($draft->payload, $ws),
        ])->title('Order IR-'.$this->ref);
    }

    /** The seller's payout account as it is right now, as a label with the masked number only. */
    private function accountNow(array $payload, int $ws): string
    {
        $account = \App\Escrow\PayoutAccounts::forParty($ws, (string) ($payload['parties']['seller'] ?? ''));

        return $account === null ? 'no account' : "{$account->bank} {$account->account_number_masked}";
    }

    private function step(DealState $state, ?CarbonImmutable $deadline): ?NextStepData
    {
        return NextStepResolver::forState($state, 'buyer', $deadline);
    }
}
