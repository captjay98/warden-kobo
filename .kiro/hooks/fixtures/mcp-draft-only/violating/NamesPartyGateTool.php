<?php
// @target waybill-safe/app/Mcp/Tools/NamesPartyGateTool.php
namespace App\Mcp\Tools;

use WardenKobo\Parties\PartyGate;

final class NamesPartyGateTool
{
    public function __construct(private readonly PartyGate $gate)
    {
    }

    public function handle(string $dealRef): array
    {
        return ['ref' => $dealRef];
    }
}
