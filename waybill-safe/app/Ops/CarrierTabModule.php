<?php

declare(strict_types=1);

namespace App\Ops;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use WardenKobo\Ops\Data\CarrierLinkRows;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsKpi;
use WardenKobo\Ops\OpsModule;

/** The carrier links tab: which seller works with which carrier. Read through the package's own read-only rows. */
final class CarrierTabModule implements OpsModule
{
    public function key(): string
    {
        return 'carriers';
    }

    public function label(): string
    {
        return __('ops.carriers.title');
    }

    public function order(): int
    {
        return 50;
    }

    public function requiresAdmin(): bool
    {
        return false;
    }

    public function kpis(OpsContext $context): array
    {
        return [new OpsKpi(__('ops.carriers.kpi_links', ['carrier' => \App\Support\RoleLabel::for('carrier')]), (string) count(CarrierLinkRows::forWorkspace($context->workspaceId)))];
    }

    public function render(OpsContext $context, Request $request): View
    {
        return view('ops.carriers', [
            'rows' => CarrierLinkRows::forWorkspace($context->workspaceId),
            'seller' => \App\Support\RoleLabel::for('seller'),
            'carrier' => \App\Support\RoleLabel::for('carrier'),
        ]);
    }
}
