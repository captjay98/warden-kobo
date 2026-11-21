<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Component;
use WardenKobo\Clock\SystemClock;
use WardenKobo\Escrow\DeadlineSweeper;
use WardenKobo\Escrow\SimulatedSmsGateway;
use WardenKobo\Queries\DealEvents;
use WardenKobo\Queries\DealStatusQuery;
use WardenKobo\Queries\DraftListQuery;
use WardenKobo\Queries\LedgerTapeQuery;
use WardenKobo\Queries\LedgerVerifier;
use WardenKobo\Escrow\DealState;
use WardenKobo\Ui\CurrencyDisplay;
use WardenKobo\Ui\NextStep;
use WardenKobo\Ui\NextStepData;
use WardenKobo\Ui\NextStepResolver;
use WardenKobo\Ui\TimeLeft;
use WardenKobo\Warden\Canonical;
use WardenKobo\Warden\PayoutAccountResolver;
use WardenKobo\Workspace\Engine;
use WardenKobo\Workspace\Workspace;
use WardenKobo\Workspace\WorkspaceContext;

/**
 * The judge console (design 12): one page per app. Left, the role view with a role switcher (labels from the app's
 * `warden-kobo.console.roles`); right, the Warden inspector, the deal state with its deadline and the ledger tape; below, a
 * drawer bar (SMS inbox, Time Machine, currency, and the app's own drawers). It polls every 2 seconds. The package owns
 * structure only; each app draws the look.
 */
final class Console extends Component implements NextStep
{
    use \WardenKobo\Workspace\RequiresJudgeMode;

    public ?string $ref = null;

    public string $role = '';

    public ?string $notice = null;

    /** The ledger tape disclosure: kept here so the 2s poll's re-render does not close it (tour B3). */
    public bool $tapeOpen = false;

    public function mount(): void
    {
        $this->role = (string) (config('warden-kobo.console.roles.0.key') ?? '');
        $default = config('warden-kobo.console.default_role');
        if (is_string($default) && $this->chooseableRole($default) && DB::table('warden_drafts')->where('workspace_id', WorkspaceContext::id())->exists()) {
            $this->role = $default;
        }
    }

    public function chooseRole(string $role): void
    {
        if ($this->chooseableRole($role)) {
            $this->role = $role;
        }
    }

    private function chooseableRole(string $role): bool
    {
        return collect((array) config('warden-kobo.console.roles'))->contains(fn (array $r): bool => $r['key'] === $role);
    }

    public function chooseDeal(string $ref): void
    {
        $this->ref = DB::table('warden_drafts')->where('workspace_id', WorkspaceContext::id())->where('ref', $ref)->exists() ? $ref : $this->ref;
    }

    /** Time Machine (R9.4, R16.5): add hours to this workspace's clock, then let the sweeper act on what is now due. */
    public function advance(int $hours): void
    {
        $this->notice = null;
        try {
            Workspace::findOrFail(WorkspaceContext::id())->advance($hours);
        } catch (InvalidArgumentException) {
            $this->notice = 'The clock can be advanced by 24, 48 or 72 hours only.';

            return;
        }
        $base = app()->bound(Engine::BASE_CLOCK) ? app(Engine::BASE_CLOCK) : new SystemClock();
        (new DeadlineSweeper($base, app()->bound(PayoutAccountResolver::class) ? app(PayoutAccountResolver::class) : null))->sweep();
    }

    /** Opening the inbox delivers the selected deal's pending messages (R16.4, design 6.4). */
    public function openSms(): void
    {
        $deal = $this->selected()['deal'];
        if ($deal !== null) {
            (new SimulatedSmsGateway(WorkspaceContext::id(), WorkspaceContext::clock()))->open((int) $deal->id);
        }
    }

    public function toggleUsd(): void
    {
        app(CurrencyDisplay::class)->toggle();
    }

    /** What the chosen role should do next on the selected deal, or null when the deal is not yet funded or nothing is needed. */
    public function nextStep(): ?NextStepData
    {
        $deal = $this->selected()['deal'];

        return $deal === null ? null : NextStepResolver::forState(DealState::from((string) $deal->state), $this->role === '' ? 'buyer' : $this->role, $deal->deadline_at === null ? null : \Carbon\CarbonImmutable::parse($deal->deadline_at));
    }

    public function render(): View
    {
        $ws = WorkspaceContext::id();
        $sel = $this->selected();
        $deal = $sel['deal'];
        $draft = $sel['draft'];
        $now = WorkspaceContext::clock()->now();
        $state = $deal === null ? ($draft === null ? null : ($draft->cancelled_at !== null ? 'cancelled' : ($this->expired($draft) ? 'expired' : 'drafted'))) : (string) $deal->state;
        $deadline = $deal?->deadline_at === null ? null : \Carbon\CarbonImmutable::parse($deal->deadline_at);

        return view('wk::livewire.console', [
            'roles' => (array) config('warden-kobo.console.roles'),
            'deals' => DraftListQuery::forWorkspace($ws, 20),
            'currentRef' => $draft?->ref,
            'total' => $draft === null ? null : (isset(($payload = json_decode((string) $draft->payload, true))['total_minor']) ? (int) $payload['total_minor'] : null),
            'state' => $state,
            'status' => $draft === null ? null : DealStatusQuery::forRef($ws, (string) $draft->ref, $this->role === '' ? 'buyer' : $this->neutralRole()),
            'events' => $deal === null ? [] : DealEvents::forDeal($ws, (int) $deal->id),
            'tape' => $deal === null ? [] : LedgerTapeQuery::forDeal($ws, (int) $deal->id),
            'inspection' => $draft === null ? null : $this->inspect($draft, $deal),
            'deadlineLeft' => $deadline === null ? null : TimeLeft::format($now, $deadline),
            'deadlineKind' => $deal?->deadline_kind,
            'pane' => $this->pane($state, $draft),
            'sms' => $deal === null ? [] : DB::table('sms_messages')->where('workspace_id', $ws)->where('deal_id', $deal->id)->orderBy('id')->get(['to_role', 'body', 'queued_at', 'delivered_at'])->all(),
            'clockOffsetHours' => intdiv((int) Workspace::findOrFail($ws)->clock_offset_seconds, 3600),
            'showUsd' => app(CurrencyDisplay::class)->showsUsd(),
            'dealId' => $deal?->id,
        ])->layout((string) config('warden-kobo.console.layout', 'wk::judge.layout'));
    }

    /** The role key is already the neutral role the next-step resolver wants. */
    private function neutralRole(): string
    {
        return $this->role;
    }

    /** @return array{draft: ?object, deal: ?object} */
    private function selected(): array
    {
        $ws = WorkspaceContext::id();
        $q = DB::table('warden_drafts')->where('workspace_id', $ws);
        $draft = $this->ref !== null ? (clone $q)->where('ref', $this->ref)->first() : null;
        // By default: the newest order that has a deal or is still an open draft; a cancelled or expired draft only when nothing else exists.
        $draft ??= (clone $q)->orderByDesc('id')->get()->first(fn (object $d): bool => $d->cancelled_at === null && (! $this->expired($d) || DB::table('escrow_deals')->where('workspace_id', $ws)->where('draft_id', $d->id)->exists()));
        $draft ??= $q->orderByDesc('id')->first();
        $deal = $draft === null ? null : DB::table('escrow_deals')->where('workspace_id', $ws)->where('draft_id', $draft->id)->first();

        return ['draft' => $draft, 'deal' => $deal];
    }

    private function expired(object $draft): bool
    {
        return ! WorkspaceContext::clock()->now()->lessThan(\Carbon\CarbonImmutable::parse($draft->expires_at));
    }

    /**
     * The role's screen for this state: a Livewire component and the argument it takes.
     *
     * @return array{component: string, args: array<string, string>}|null
     */
    private function pane(?string $state, ?object $draft): ?array
    {
        $role = collect((array) config('warden-kobo.console.roles'))->first(fn (array $r): bool => $r['key'] === $this->role);
        if ($role === null) {
            return null;
        }
        [$component, $param] = $role['screens'][$state] ?? $role['default'] ?? [null, null];
        // A cancelled or expired draft has no deal, so a deal screen has nothing to show: the view says so in its own words.
        if ($component === null || ($param !== null && ($draft === null || in_array($state, ['cancelled', 'expired'], true)))) {
            return null;
        }

        return ['component' => $component, 'args' => $param === null ? [] : [$param => $param === 'token' ? (string) $draft->token : (string) $draft->ref]];
    }

    /** @return array{payload_hash: string, approved_hash: string, origin: string, checks: list<array{label: string, ok: bool}>} */
    private function inspect(object $draft, ?object $deal): array
    {
        $payload = json_decode((string) $draft->payload, true, 512, JSON_THROW_ON_ERROR);
        $approved = $deal === null ? null : DB::table('warden_approvals')->where('draft_id', $draft->id)->value('approved_hash');
        $checks = [['label' => 'Payload unchanged', 'ok' => $approved === null || hash_equals((string) $approved, Canonical::hash($payload))]];
        if ($deal !== null && app()->bound(PayoutAccountResolver::class)) {
            $same = true;
            foreach (['seller', 'carrier'] as $role) {
                $stored = $payload['payout_accounts'][$role] ?? null;
                if ($stored !== null) {
                    try {
                        $same = $same && hash_equals((string) $stored, app(PayoutAccountResolver::class)->fingerprint((string) $deal->id, $role));
                    } catch (\Throwable) {
                        $same = false;
                    }
                }
            }
            $checks[] = ['label' => 'Payout accounts unchanged', 'ok' => $same];
            $checks[] = ['label' => 'Ledger balanced', 'ok' => LedgerVerifier::verify(WorkspaceContext::id(), (int) $deal->id)['ok']];
        }

        return [
            'payload_hash' => (string) $draft->payload_hash,
            'approved_hash' => $approved === null ? 'not approved yet' : (string) $approved,
            'origin' => (string) $draft->origin,
            'checks' => $checks,
        ];
    }
}
