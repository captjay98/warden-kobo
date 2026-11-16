<?php

declare(strict_types=1);

namespace WardenKobo\Livewire;

use Illuminate\View\View;
use Livewire\Component;
use Throwable;
use WardenKobo\Demo\BreakIt;

/** The Break It drawer (design 9, R16.6): each scenario beside a deliberately wrong wallet, every figure read back from rows. */
final class BreakItDrawer extends Component
{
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
            $this->results['double_release'] = $breakIt->raceReadback((int) $rig['deal'], (int) $rig['naive_buyer'], (int) $rig['naive_seller']);
        }
    }

    public function render(): View
    {
        return view('wk::livewire.break-it-drawer');
    }

    /** @param callable(): array<string, mixed> $scenario */
    private function run(string $key, callable $scenario): void
    {
        $this->error = null;
        try {
            $this->results[$key] = $scenario();
        } catch (Throwable $e) {
            $this->error = 'That scenario could not run: '.$e->getMessage();
        }
    }
}
