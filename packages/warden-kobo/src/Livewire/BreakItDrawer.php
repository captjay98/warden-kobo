<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;
use WardenKobo\Auth\WkUser;
use WardenKobo\Heist\Board;
use WardenKobo\Heist\Heist;
use WardenKobo\Heist\InvalidMoveInput;
use WardenKobo\Heist\Moves\EditPayload;
use WardenKobo\Heist\Rig;

/**
 * The Break It drawer is the heist (HEIST-R1 to R8): the judge is the thief, one vault, nine moves, and a board of real attempts.
 * Every figure is read back from rows. The vault's ids live in the session; a guessed code is cleared as soon as it is submitted.
 */
final class BreakItDrawer extends Component
{
    use \WardenKobo\Workspace\RequiresJudgeMode {
        boot as private judgeBoot;
    }

    public const ATTEMPTS_PER_HOUR = 60;

    private const SESSION_RIG = 'wk.heist.rig';

    /** The region name of each scenario's result, so the browser can bring it into view. */
    private const LABELS = [
        'duplicate_webhook' => 'Duplicate webhook result',
        'price_changed' => 'Price changed after approval result',
        'account_swapped' => 'Payout account swapped after approval result',
    ];

    /** @var array<string, array<string, mixed>> the last result of each move that has a detail card */
    public array $results = [];

    /** The move whose full result card is shown; earlier results are one line each in the board (tour C2). */
    public ?string $latest = null;

    public ?string $error = null;

    /** One sentence when the vault was replaced. */
    public ?string $notice = null;

    /** @var array<string, mixed>|null the hostile-agent scenario's steps, read back from rows */
    public ?array $hostile = null;

    /** The four digits the judge is guessing; cleared on every submit, never kept in state. */
    public string $guess = '';

    /** The approved payload text the judge may edit. */
    public string $payloadText = '';

    public string $feeKind = 'fee';

    public string $feeMinor = '';

    #[Locked]
    public int $textDeal = 0;

    /** Judge mode only (R26.9), and only for a signed-in judge: a guest gets "not found". */
    public function boot(): void
    {
        $this->judgeBoot();
        abort_unless(auth()->check(), 404);
    }

    #[On('wk-heist-open')]
    public function open(): void
    {
        $this->arm();
    }

    public function duplicateWebhook(): void
    {
        $this->attempt('duplicate_webhook', [], 'duplicate_webhook');
    }

    public function priceChanged(): void
    {
        $this->attempt('price_changed', [], 'price_changed');
    }

    public function accountSwapped(): void
    {
        $this->attempt('account_swapped', [], 'account_swapped');
    }

    /** Sets up the vault and the wallets and remembers them in the session; the browser then fires the two requests. */
    public function prepareRace(): void
    {
        $this->guard(function (): void {
            $rig = $this->arm();
            session()->put('wk.break_it.race', app(Heist::class)->prepareDoubleRelease($rig));
        });
    }

    public function readRace(): void
    {
        $race = session('wk.break_it.race');
        if (! is_array($race)) {
            return;
        }
        $this->attempt('double_release', ['race' => $race], 'double_release', false);
        $this->dispatch('wk-breakit-result', label: 'Double release result');
    }

    /** The fourth scenario (design 19.12): a hostile AI agent through the real MCP door, then the same calls to the naive server. */
    public function hostileAgent(): void
    {
        $this->attempt('hostile_agent', ['user' => WkUser::query()->findOrFail(auth()->id())], null);
        $this->dispatch('wk-breakit-result', label: 'Hostile agent result');
    }

    public function guessCode(): void
    {
        $code = $this->guess;
        $this->guess = '';
        $this->attempt('guess_code', ['code' => $code], null);
    }

    public function timeTravel(int $hours): void
    {
        $this->attempt('time_travel', ['hours' => $hours], null);
    }

    public function submitPayload(): void
    {
        $this->attempt('edit_payload', ['text' => $this->payloadText], null);
    }

    public function addFee(): void
    {
        $this->attempt('fee_at_door', ['kind' => $this->feeKind, 'minor' => $this->feeMinor], null);
    }

    public function render(): View
    {
        $rig = $this->savedRig();

        return view('wk::livewire.break-it-drawer', [
            'latest' => $this->latest,
            'amountMinor' => $rig?->amountMinor ?? 0,
            'stolenMinor' => Board::stolenTotal($this->workspaceId()),
            'board' => array_reverse(Board::lines($this->workspaceId())),
            'door' => app(Heist::class)->feeDoor(),
            'vault' => app(\WardenKobo\Demo\BreakItAdapter::class)->vaultLine(),
            'locked' => $this->lockedUntil($rig),
        ]);
    }

    /** The vault, armed or resumed; a parked or paid vault is replaced and the judge is told in one sentence. */
    private function arm(): Rig
    {
        $rig = Rig::resume(session(self::SESSION_RIG));
        session()->put(self::SESSION_RIG, $rig->toArray());
        $this->notice = $rig->replacedParked ? __('wk::heist.notice.rearmed') : null;
        if ($this->textDeal !== $rig->dealId) {
            $this->payloadText = EditPayload::approvedText($rig);
            $this->textDeal = $rig->dealId;
        }

        return $rig;
    }

    private function savedRig(): ?Rig
    {
        $saved = session(self::SESSION_RIG);

        return is_array($saved) ? Rig::fromArray($saved) : null;
    }

    private function workspaceId(): int
    {
        return app(\WardenKobo\Workspace\Engine::class)->workspaceId();   // a Livewire update has no request middleware: falls back to the signed-in user's own
    }

    /** The time the entry lock ends, read from the rows, for the lock line; null when entry is open. */
    private function lockedUntil(?Rig $rig): ?string
    {
        if ($rig === null) {
            return null;
        }
        $until = \Illuminate\Support\Facades\DB::table('escrow_code_attempts')->where('deal_id', $rig->dealId)->value('locked_until');
        $at = $until === null ? null : \Carbon\CarbonImmutable::parse((string) $until)->utc();
        $now = app(\WardenKobo\Workspace\Engine::class)->clock()->now();

        return $at !== null && $now->lessThan($at) ? $at->format('H:i') : null;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function attempt(string $move, array $input, ?string $resultKey, bool $arm = true): void
    {
        $this->guard(function () use ($move, $input, $resultKey, $arm): void {
            $key = 'wk-heist:'.$this->workspaceId();
            if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS_PER_HOUR)) {
                $this->error = __('wk::heist.error.limit');

                return;
            }
            $rig = $arm ? $this->arm() : ($this->savedRig() ?? $this->arm());
            try {
                RateLimiter::hit($key, 3600);
                $line = app(Heist::class)->run($rig, $move, $input);
            } catch (InvalidMoveInput $e) {
                $this->error = $e->getMessage();

                return;
            }
            $this->latest = $move === 'hostile_agent' ? 'hostile_agent' : ($resultKey ?? $this->latest);
            if ($move === 'hostile_agent') {
                $this->hostile = is_array($line['detail']) ? $line['detail'] : null;
            } elseif ($resultKey !== null && is_array($line['detail'])) {
                $this->results[$resultKey] = $line['detail'];
                if (isset(self::LABELS[$resultKey])) {
                    $this->dispatch('wk-breakit-result', label: self::LABELS[$resultKey]);
                }
            }
        });
    }

    /** A failure is one plain sentence for the judge; only the class name goes to the log (HEIST-R6.4). */
    private function guard(callable $run): void
    {
        $this->error = null;
        try {
            $run();
        } catch (Throwable $e) {
            $this->error = __('wk::heist.reply.failed');
            Log::warning('Heist move failed', ['exception' => $e::class]);
        }
    }
}
