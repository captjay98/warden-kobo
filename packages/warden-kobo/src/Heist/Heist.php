<?php

declare(strict_types=1);

namespace WardenKobo\Heist;

use Closure;
use InvalidArgumentException;
use Illuminate\Support\Facades\Log;
use Throwable;
use WardenKobo\Auth\WkUser;
use WardenKobo\Demo\BreakIt;
use WardenKobo\Demo\BreakItAdapter;
use WardenKobo\Demo\Hostile\HostileAgentScenario;

/** Runs one move on the vault and writes one board line (HEIST-R4, R6). Knows no app words. */
final class Heist
{
    /** @var array<string, Move>|null */
    private ?array $moves = null;

    /** @param (Closure(WkUser): array<string, mixed>)|null $hostile runs the hostile agent; the real scenario by default */
    public function __construct(private readonly ?Closure $hostile = null) {}

    /** @return array<string, Move> */
    public function moves(): array
    {
        return $this->moves ??= collect([
            new Moves\DuplicateWebhook(), new Moves\DoubleRelease(), new Moves\PriceChanged(), new Moves\AccountSwapped(),
            new Moves\GuessCode(), new Moves\TimeTravel(), new Moves\EditPayload(), new Moves\FeeAtDoor(),
            new Moves\HostileAgent($this->hostile ?? static fn (WkUser $judge): array => app(HostileAgentScenario::class)->run($judge)),
        ])->keyBy(fn (Move $m): string => $m->key())->all();
    }

    /** @return array{sentence: string, url: string, label: string} the one sentence of the fee-at-the-door screen and the app's own new-draft flow */
    public function feeDoor(): array
    {
        $adapter = app(BreakItAdapter::class);

        return ['sentence' => Moves\FeeAtDoor::PATH, 'url' => $adapter->newDraftUrl(), 'label' => $adapter->feeLine()['label']];
    }

    /** Sets up the double release: the vault arrives and the naive wallets open; the browser then fires the two requests. @return array<string, int> */
    public function prepareDoubleRelease(Rig $rig): array
    {
        $entries = $rig->entries();

        return app(BreakIt::class)->prepareRace($rig) + ['entries_before' => $entries];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed> the stored board line
     */
    public function run(Rig $rig, string $move, array $input = []): array
    {
        $m = $this->moves()[$move] ?? throw new InvalidArgumentException('Unknown move.');
        $entries = (int) ($input['race']['entries_before'] ?? $rig->entries());
        try {
            $r = $m->run($rig, $input);
        } catch (InvalidMoveInput $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::warning('Heist move failed', ['exception' => $e::class]);
            $r = ['reply' => 'That move could not run. Nothing was paid.', 'naive_took_minor' => 0, 'naive_minor' => $rig->naiveBalance()];
        }

        return Board::record($rig, $m->key(), $r['reply'], $entries, $r['naive_took_minor'], $r['naive_minor']) + ['detail' => $r['detail'] ?? null];
    }
}
