<?php

declare(strict_types=1);

namespace WardenKobo\Ops;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** An app's own tab in the ops panel, served at /ops/m/{key} behind the same access gate as every other page. */
interface OpsModule
{
    public function key(): string;

    public function label(): string;

    public function order(): int;

    /** True when only an administering actor may open the tab. */
    public function requiresAdmin(): bool;

    /** @return list<OpsKpi> cards appended to the Overview strip */
    public function kpis(OpsContext $context): array;

    public function render(OpsContext $context, Request $request): View|string;
}
