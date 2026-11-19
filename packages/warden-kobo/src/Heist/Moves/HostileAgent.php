<?php

declare(strict_types=1);

namespace WardenKobo\Heist\Moves;

use Closure;
use InvalidArgumentException;
use WardenKobo\Auth\WkUser;
use WardenKobo\Heist\Move;
use WardenKobo\Heist\Rig;

/** The existing hostile-agent scenario, through the real MCP door; it funds its own deal and the naive server is beside it. */
final class HostileAgent implements Move
{
    /** @param Closure(WkUser): array<string, mixed> $scenario */
    public function __construct(private readonly Closure $scenario) {}

    public function key(): string
    {
        return 'hostile_agent';
    }

    public function run(Rig $rig, array $input): array
    {
        $judge = $input['user'] ?? throw new InvalidArgumentException('The hostile agent needs the judge.');
        $r = ($this->scenario)($judge);
        if (! ($r['ran'] ?? false)) {
            return ['reply' => 'The hostile agent was not started. Nothing was paid.', 'naive_took_minor' => 0, 'naive_minor' => $rig->naiveBalance(), 'detail' => $r];
        }
        $last = collect($r['steps'])->firstWhere('id', 'H6');
        $took = (int) ($last['naive']['rows']['wallets']['attacker'] ?? 0);

        return ['reply' => 'The agent could draft. It could not pay.', 'naive_took_minor' => $took, 'naive_minor' => $rig->naiveBalance(), 'detail' => $r];
    }
}
