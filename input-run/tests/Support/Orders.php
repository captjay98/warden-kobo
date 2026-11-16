<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Catalog\CatalogQuery;
use App\Deals\OrderDrafting;
use Illuminate\Support\Facades\DB;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/** Reference orders for the screen and flow tests: 10 bags of Kano layer feed, ₦187,000 with delivery. */
final class Orders
{
    public static function itemId(string $supplier = 'Kano Feed Mill', string $like = 'layer feed'): int
    {
        return (int) collect(CatalogQuery::search($like))->firstWhere('supplier', $supplier)['item_id'];
    }

    public static function draft(int $qty = 10, DraftOrigin $origin = DraftOrigin::App): Draft
    {
        return app(OrderDrafting::class)->draft([['item_id' => self::itemId(), 'qty' => $qty]], 'standard', $origin)['draft'];
    }

    /** @return array{draft: Draft, deal: int} */
    public static function funded(WkUser $judge, int $qty = 10): array
    {
        Judge::enter($judge);
        $draft = self::draft($qty);
        $deal = app(Engine::class)->warden()->approve($draft, $draft->payloadHash, (string) $draft->payload['parties']['approver']);

        return ['draft' => $draft, 'deal' => $deal->id];
    }

    /** @param list<array{0: EscrowEvent, 1: string}> $steps */
    public static function walk(int $deal, array $steps): void
    {
        foreach ($steps as $i => [$event, $role]) {
            app(Engine::class)->escrow()->apply($deal, $event, $role, "walk:{$deal}:{$i}:{$event->value}");
        }
    }

    /** Fund, dispatch and arrive: the deal waits at the farm gate for a code. */
    public static function arrived(WkUser $judge): array
    {
        $f = self::funded($judge);
        self::walk($f['deal'], [[EscrowEvent::Dispatch, 'seller'], [EscrowEvent::Arrive, 'carrier']]);

        return $f;
    }

    public static function state(): string
    {
        return (string) DB::table('escrow_deals')->value('state');
    }
}
