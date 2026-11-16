<?php

declare(strict_types=1);

namespace App\Livewire\Concerns;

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

    /** @return array<string, array{name: string, short: string, city: string}> */
    protected function parks(): array
    {
        return config('parks');
    }
}
