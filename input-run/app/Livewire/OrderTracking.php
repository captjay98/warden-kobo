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
        $draft = $this->draftOrFail($engine);
        $deal = \WardenKobo\Escrow\Deal::findByDraft($engine->workspaceId(), $draft->id);

        // A member lands on the screen of their own role for this state (design 20.7); a judge keeps the tracking page.
        if ($this->actor()->kind === 'member') {
            $priority = \WardenKobo\Deals\MyDeals::DEFAULT_PRIORITY;
            $roles = $this->rolesOn($draft);
            usort($roles, fn (string $a, string $b): int => array_search($a, $priority, true) <=> array_search($b, $priority, true));
            $route = \App\Support\RoleScreens::route($roles[0], $deal?->state->value ?? 'drafted');
            if ($route !== 'orders.track') {
                $this->redirectRoute($route, ['ref' => $ref], navigate: false);

                return;
            }
        }
        abort_if($deal === null, 404);
    }

    public function cancel(Engine $engine): void
    {
        $deal = $this->dealOrFail($engine);
        try {
            $this->gate()->apply($this->actor(), $deal, EscrowEvent::Cancel, "cancel:{$deal->id}");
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
        $paid = \WardenKobo\Queries\PayoutRows::from(LedgerTapeQuery::forDeal($ws, $deal->id), (array) ($draft->payload['parties'] ?? []), Warden::payerReference($ws, $draft->id));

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
            'windows' => $this->windows($deal),
            'to' => $this->parks($draft->payload['locations'] ?? [])[$draft->payload['locations']['destination'] ?? ''] ?? null,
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
