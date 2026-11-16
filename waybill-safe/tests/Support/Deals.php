<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Deals\DealDrafting;
use WardenKobo\Auth\WkUser;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Mcp\Context\DraftOrigin;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/** Reference deals for the screen tests: ₦150,000 + ₦5,000, Jibowu to Kawo. */
final class Deals
{
    /** @return array{draft: Draft, deal: int} */
    public static function funded(WkUser $judge): array
    {
        Judge::enter($judge);
        $draft = app(DealDrafting::class)->draft(['item' => 'HP EliteBook 840 G8', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], DraftOrigin::App);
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
}
