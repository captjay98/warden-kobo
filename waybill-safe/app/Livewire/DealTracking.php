<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Livewire\Concerns\FindsDeal;
use App\Support\RoleScreens;
use Carbon\CarbonImmutable;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WardenKobo\Deals\MyDeals;
use WardenKobo\Escrow\Deal;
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
final class DealTracking extends Component
{
    use FindsDeal;

    /** The headline of each finished state. */
    private const OUTCOMES = [
        'completed_released' => 'Released',
        'completed_auto_released' => 'Released automatically',
        'completed_returned_refunded' => 'Refunded',
        'completed_not_returned' => 'Paid to the vendor',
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
        $deal = Deal::findByDraft($engine->workspaceId(), $draft->id);

        // A member lands on the screen of their own role for this state (design 20.7); a judge keeps the tracking page.
        if ($this->actor()->kind === 'member') {
            $priority = MyDeals::DEFAULT_PRIORITY;
            $roles = $this->rolesOn($draft);
            usort($roles, fn (string $a, string $b): int => array_search($a, $priority, true) <=> array_search($b, $priority, true));
            $route = RoleScreens::route($roles[0], $deal?->state->value ?? 'drafted');
            if ($route !== 'deals.track') {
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
            $this->error = 'The parcel was already sent, so the deal can no longer be cancelled.';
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

        return view('livewire.deal-tracking', [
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
            'parks' => $this->parks(),
        ])->title('Deal WS-'.$this->ref);
    }

    private function step(DealState $state, ?CarbonImmutable $deadline): ?NextStepData
    {
        return NextStepResolver::forState($state, 'buyer', $deadline);
    }
}
