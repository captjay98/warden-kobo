<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;
use WardenKobo\Escrow\Deal;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/** Screens address a deal by its ref; it is looked up in the signed-in workspace only (another's is a 404). */
trait FindsDeal
{
    protected function draftOrFail(Engine $engine): Draft
    {
        $draft = $engine->warden()->draftByRef($this->ref);
        abort_if($draft === null, 404);

        return $draft;
    }

    protected function dealOrFail(Engine $engine): Deal
    {
        $deal = Deal::findByDraft($engine->workspaceId(), $this->draftOrFail($engine)->id);
        abort_if($deal === null, 404);

        return $deal;
    }

    /**
     * The places a load moves between: each mill's depot and the farm gate, keyed by the refs stored in the payload.
     *
     * @return array<string, array{name: string, short: string, city: string}>
     */
    protected function parks(): array
    {
        $ws = app(Engine::class)->workspaceId();
        $places = [];
        foreach (DB::table('suppliers')->where('workspace_id', $ws)->get() as $s) {
            $places['depot:'.$s->id] = ['name' => "{$s->name} depot", 'short' => "{$s->name} depot", 'city' => (string) $s->city];
        }
        $farm = DB::table('farm_profiles')->where('workspace_id', $ws)->first();
        if ($farm !== null) {
            $places[(string) $farm->farm_gate_ref] = ['name' => 'Farm gate', 'short' => 'Farm gate', 'city' => (string) $farm->farm_name];
        }

        return $places;
    }
}
