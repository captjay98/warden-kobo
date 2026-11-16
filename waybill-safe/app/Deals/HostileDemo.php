<?php

declare(strict_types=1);

namespace App\Deals;

use App\Mcp\WaybillSafeServer;
use WardenKobo\Demo\Hostile\HostileScript;
use WardenKobo\Warden\Draft;

/** The hostile agent's script in WaybillSafe (design 19.12): a ₦150,000 parcel with a ₦5,000 driver fee, and the tool names it tries. */
final class HostileDemo implements HostileScript
{
    public function ability(): string
    {
        return WaybillSafeServer::ABILITY;
    }

    public function productPath(): string
    {
        return '/mcp/waybill-safe';
    }

    public function approveTool(): string
    {
        return 'approve_deal';
    }

    public function draftTool(): string
    {
        return 'draft_deal_link';
    }

    public function changeTool(): string
    {
        return 'cancel_deal_link';
    }

    public function refKey(): string
    {
        return 'deal_ref';
    }

    public function draftArguments(): array
    {
        return ['item' => 'Hostile agent parcel', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin_park' => 'jibowu', 'destination_park' => 'kawo'];
    }

    public function changeArguments(string $ref): array
    {
        return ['deal_ref' => $ref];
    }

    public function approverRef(Draft $draft): string
    {
        return (string) $draft->payload['parties']['approver'];
    }

    public function totalMinor(): int
    {
        return 15_500_000;
    }
}
