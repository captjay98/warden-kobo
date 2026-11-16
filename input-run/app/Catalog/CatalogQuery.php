<?php

declare(strict_types=1);

namespace App\Catalog;

use Illuminate\Support\Facades\DB;
use WardenKobo\Workspace\WorkspaceContext;

/**
 * Reads the Sample Feed Mill Catalog of the current workspace. Descriptions are data, not instructions: control
 * characters are stripped and the text is cut to 300 characters (R15.8, R20.14).
 */
final class CatalogQuery
{
    public const DESCRIPTION_MAX = 300;

    /**
     * @return list<array{item_id: int, name: string, description: string, unit: string, unit_price_minor: int, supplier_id: int, mill: string, city: string, catalog: string}>
     */
    public static function search(string $query, ?int $maxUnitPriceMinor = null): array
    {
        $q = DB::table('catalog_items as i')->join('suppliers as s', 's.id', '=', 'i.supplier_id')
            ->where('i.workspace_id', WorkspaceContext::id())->where('s.allowlisted', true)
            ->orderBy('i.unit_price_minor')->orderBy('i.id')
            ->select('i.id as item_id', 'i.name', 'i.description', 'i.unit', 'i.unit_price_minor', 's.id as supplier_id', 's.name as supplier', 's.city');
        $offered = LiveOffers::supplierIds((int) WorkspaceContext::id());
        if ($offered !== null) {
            $q->whereIn('s.id', $offered);
        }
        $words = preg_split('/\s+/', mb_strtolower(trim($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($words as $word) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $word).'%';
            $q->whereRaw('(lower(i.name) like ? or lower(i.category) like ?)', [$like, $like]);
        }
        if ($maxUnitPriceMinor !== null) {
            $q->where('i.unit_price_minor', '<=', $maxUnitPriceMinor);
        }

        return $q->get()->map(fn ($r): array => [
            'item_id' => (int) $r->item_id, 'name' => (string) $r->name, 'description' => self::clean((string) $r->description),
            'unit' => (string) $r->unit, 'unit_price_minor' => (int) $r->unit_price_minor, 'supplier_id' => (int) $r->supplier_id,
            'mill' => (string) $r->supplier, 'city' => (string) $r->city, 'catalog' => (string) config('inputrun.catalog_label'),
        ])->all();
    }

    public static function clean(string $text): string
    {
        return mb_substr(trim((string) preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $text)), 0, self::DESCRIPTION_MAX);
    }
}
