<?php

declare(strict_types=1);

namespace App\Ops;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use WardenKobo\Money\NairaFormatter;
use WardenKobo\Ops\OpsContext;
use WardenKobo\Ops\OpsKpi;
use WardenKobo\Ops\OpsModule;

/**
 * The "Suppliers & Catalog" tab: the Sample Feed Mill Catalog of the workspace and the order requests with their budget caps.
 * Reads only this app's own tables; a table that is missing is named on the page instead of failing it.
 */
final class SupplierCatalogModule implements OpsModule
{
    public function key(): string
    {
        return 'suppliers';
    }

    public function label(): string
    {
        return __('ops.suppliers.title');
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
        if (! Schema::hasTable('suppliers')) {
            return [];
        }

        return [new OpsKpi(__('ops.suppliers.kpi_label'), (string) DB::table('suppliers')->where('workspace_id', $context->workspaceId)->count(), __('ops.suppliers.kpi_hint'))];
    }

    public function render(OpsContext $context, Request $request): View
    {
        $w = $context->workspaceId;
        $missing = array_values(array_filter(['suppliers', 'catalog_items', 'order_requests'], fn (string $t): bool => ! Schema::hasTable($t)));

        $suppliers = in_array('suppliers', $missing, true) ? [] : DB::table('suppliers')->where('workspace_id', $w)->orderBy('name')->limit(100)
            ->get(['id', 'name', 'city', 'allowlisted'])->map(fn (object $s): array => [
                'name' => (string) $s->name, 'city' => (string) $s->city, 'allowlisted' => (bool) $s->allowlisted,
                'items' => in_array('catalog_items', $missing, true) ? 0 : DB::table('catalog_items')->where('workspace_id', $w)->where('supplier_id', $s->id)->count(),
            ])->all();

        $items = array_intersect(['suppliers', 'catalog_items'], $missing) !== [] ? [] : DB::table('catalog_items as i')->join('suppliers as s', 's.id', '=', 'i.supplier_id')
            ->where('i.workspace_id', $w)->orderBy('s.name')->orderBy('i.name')->limit(100)
            ->get(['s.name as supplier', 'i.name', 'i.category', 'i.unit', 'i.unit_price_minor'])->map(fn (object $i): array => [
                'supplier' => (string) $i->supplier, 'name' => (string) $i->name, 'category' => (string) $i->category, 'unit' => (string) $i->unit,
                'price' => NairaFormatter::forConsole((int) $i->unit_price_minor),
            ])->all();

        $requests = in_array('order_requests', $missing, true) ? [] : DB::table('order_requests')->where('workspace_id', $w)->orderByDesc('id')->limit(25)
            ->get(['draft_ref', 'request_text', 'budget_cap_minor', 'created_at'])->map(fn (object $r): array => [
                'ref' => $r->draft_ref, 'text' => \WardenKobo\Ops\OpsRedact::text((string) $r->request_text), 'cap' => NairaFormatter::forConsole((int) $r->budget_cap_minor), 'at' => (string) $r->created_at,
            ])->all();

        return view('ops.suppliers', compact('missing', 'suppliers', 'items', 'requests'));
    }
}
