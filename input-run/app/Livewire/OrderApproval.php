<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Escrow\PayoutAccounts;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use WardenKobo\Escrow\DealState;
use WardenKobo\Escrow\PayoutPlanner;
use WardenKobo\Escrow\PlainWords;
use WardenKobo\Queries\DealStatusQuery;
use WardenKobo\Ui\NextStep;
use WardenKobo\Ui\NextStepData;
use WardenKobo\Ui\NextStepResolver;
use WardenKobo\Warden\DraftNotOpenException;
use WardenKobo\Warden\PayloadHashMismatchException;
use WardenKobo\Workspace\Engine;

/**
 * B1: the buyer opens the deal link, sees the exact terms and the deal fingerprint, and approves exactly that payload
 * (R14.2, R5.2). The hash approved is the one this page rendered; if the stored terms change, Warden refuses.
 */
#[Layout('layouts.app')]
final class OrderApproval extends Component implements NextStep
{
    use \App\Livewire\Concerns\FindsDeal;

    #[Locked]
    public string $token;

    #[Locked]
    public string $shownHash = '';

    public ?string $error = null;

    public function mount(string $token, Engine $engine): void
    {
        $draft = $engine->warden()->draftByToken($token);
        abort_if($draft === null, 404);
        $this->token = $token;
        $this->shownHash = $draft->payloadHash;
    }

    public function approve(Engine $engine): void
    {
        $this->error = null;
        $draft = $engine->warden()->draftByToken($this->token);
        abort_if($draft === null, 404);
        try {
            $engine->warden()->approve($draft, $this->shownHash, (string) ($draft->payload['parties']['approver'] ?? 'buyer'));
        } catch (PayloadHashMismatchException) {
            $this->error = 'These terms changed after you opened them, so nothing was paid. Ask the feed mill for a new link.';
        } catch (DraftNotOpenException) {
            $this->error = 'This link has expired or was cancelled, so nothing was paid.';
        }
    }

    public function nextStep(): ?NextStepData
    {
        $status = $this->status(app(Engine::class));
        if ($status === null || in_array($status['state'], ['drafted', 'cancelled'], true)) {
            return null;
        }
        $deadline = $status['next_step']['deadline_at'] ?? null;

        return NextStepResolver::forState(DealState::from($status['state']), 'buyer', $deadline === null ? null : CarbonImmutable::parse($deadline));
    }

    public function render(Engine $engine): View
    {
        $draft = $engine->warden()->draftByToken($this->token);
        abort_if($draft === null, 404);
        $status = $this->status($engine);
        $payload = $draft->payload;

        return view('livewire.order-approval', [
            'draft' => $draft,
            'payload' => $payload,
            'cancelled' => $status !== null && $status['state'] === 'cancelled',
            'funded' => $status !== null && ! in_array($status['state'], ['drafted', 'cancelled'], true),
            'parks' => $this->parks(),
            'rejectRefund' => PlainWords::legsFor(PayoutPlanner::projectDraft($payload, 'reject_returned'), 'buyer')[0] ?? 0,
            'aiLabel' => $draft->origin === 'mcp' ? (string) $draft->originLabel : null,
            'step' => $this->nextStep(),
            'now' => $engine->clock()->now(),
            'limit' => (int) DB::table('farm_profiles')->where('workspace_id', $engine->workspaceId())->value('limit_minor'),
            'payee' => PayoutAccounts::forParty($engine->workspaceId(), (string) ($payload['parties']['seller'] ?? '')),
        ])->title('Order IR-'.$draft->ref);
    }

    /** @return array<string, mixed>|null */
    private function status(Engine $engine): ?array
    {
        $draft = $engine->warden()->draftByToken($this->token);

        return $draft === null ? null : DealStatusQuery::forRef($engine->workspaceId(), (string) $draft->ref, 'buyer');
    }
}
