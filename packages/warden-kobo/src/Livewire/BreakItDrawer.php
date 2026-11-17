<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Livewire\Component;
use Throwable;
use WardenKobo\Demo\BreakIt;

/** The Break It drawer (design 9, R16.6): each scenario beside a deliberately wrong wallet, every figure read back from rows. */
final class BreakItDrawer extends Component
{
    use \WardenKobo\Workspace\RequiresJudgeMode;

    /** The region name of each scenario's result, so the browser can bring it into view. */
    private const LABELS = [
        'duplicate_webhook' => 'Duplicate webhook result',
        'price_changed' => 'Price changed after approval result',
        'account_swapped' => 'Payout account swapped after approval result',
    ];

    /** @var array<string, array<string, mixed>> */
    public array $results = [];

    public ?string $error = null;

    public function duplicateWebhook(BreakIt $breakIt): void
    {
        $this->run('duplicate_webhook', fn () => $breakIt->duplicateWebhook());
    }

    public function priceChanged(BreakIt $breakIt): void
    {
        $this->run('price_changed', fn () => $breakIt->priceChanged());
    }

    public function accountSwapped(BreakIt $breakIt): void
    {
        $this->run('account_swapped', fn () => $breakIt->accountSwapped());
    }

    /** Sets up the demo deal and the wallets and remembers them in the session; the browser then fires the two requests. */
    public function prepareRace(BreakIt $breakIt): void
    {
        $this->run('double_release_setup', function () use ($breakIt): array {
            $rig = $breakIt->prepareRace();
            session()->put('wk.break_it.race', $rig);

            return ['ready' => true];
        });
    }

    public function readRace(BreakIt $breakIt): void
    {
        $rig = session('wk.break_it.race');
        if (is_array($rig)) {
            $this->results['double_release'] = $breakIt->raceReadback((int) $rig['deal'], (int) $rig['naive_buyer'], (int) $rig['naive_seller'], (int) ($rig['total_minor'] ?? 0));
            $this->dispatch('wk-breakit-result', label: 'Double release result');
        }
    }

    /** @var array<string, mixed>|null the hostile-agent scenario's steps, read back from rows */
    public ?array $hostile = null;

    /** The fourth scenario (design 19.12): a hostile AI agent through the real MCP door, then the same calls to the naive server. */
    public function hostileAgent(\WardenKobo\Demo\Hostile\HostileAgentScenario $scenario): void
    {
        $this->error = null;
        try {
            $this->hostile = $scenario->run(\WardenKobo\Auth\WkUser::query()->findOrFail(auth()->id()));
            $this->dispatch('wk-breakit-result', label: 'Hostile agent result');
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }

    public function render(): View
    {
        return view('wk::livewire.break-it-drawer');
    }

    /** A judge reads plain words; the detail (an error class and message, never a request body or a code) goes to the log. */
    private function fail(Throwable $e): void
    {
        $this->error = 'That scenario could not run. Nothing was paid. Try again.';
        Log::warning('Break It scenario failed', ['exception' => $e::class, 'message' => $e->getMessage()]);
    }

    /** @param callable(): array<string, mixed> $scenario */
    private function run(string $key, callable $scenario): void
    {
        $this->error = null;
        try {
            $this->results[$key] = $scenario();
            if (isset(self::LABELS[$key])) {
                $this->dispatch('wk-breakit-result', label: self::LABELS[$key]);
            }
        } catch (Throwable $e) {
            $this->fail($e);
        }
    }
}
