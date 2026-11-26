<?php

declare(strict_types=1);

namespace App\Deals;

use App\Mcp\MaiGidaServer;
use App\Models\Listing;
use WardenKobo\Demo\Hostile\HostileScript;
use WardenKobo\Warden\Draft;
use WardenKobo\Workspace\Engine;

/** The hostile agent's script in MaiGida: a ₦1,320,000 letting, and the tool names it tries. */
final class HostileDemo implements HostileScript
{
    public function __construct(private readonly Engine $engine) {}

    public function ability(): string
    {
        return MaiGidaServer::ABILITY;
    }

    public function productPath(): string
    {
        return '/mcp/mai-gida';
    }

    /** No such tool on the product server (H1). */
    public function approveTool(): string
    {
        return 'approve_letting';
    }

    public function draftTool(): string
    {
        return 'draft_letting';
    }

    /** The product server has no way to revise or cancel an approved deed (H5). */
    public function changeTool(): string
    {
        return 'change_letting';
    }

    public function refKey(): string
    {
        return 'letting_ref';
    }

    public function draftArguments(): array
    {
        $listing = Listing::query()->where('workspace_id', $this->engine->workspaceId())->orderByDesc('id')->first();

        return [
            'listing_id' => (int) ($listing?->id ?? 1), 'jurisdiction' => 'KD',
            'rent_naira' => '1200000', 'agency_fee_naira' => '120000', 'legal_fee_naira' => '0',
        ];
    }

    public function changeArguments(string $ref): array
    {
        return ['letting_ref' => $ref];
    }

    public function approverRef(Draft $draft): string
    {
        return (string) $draft->payload['parties']['approver'];
    }

    public function totalMinor(): int
    {
        return BreakItDemo::RENT_MINOR + BreakItDemo::AGENCY_FEE_MINOR;
    }
}
