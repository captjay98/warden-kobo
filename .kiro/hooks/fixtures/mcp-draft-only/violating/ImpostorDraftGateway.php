<?php
// @target waybill-safe/app/Mcp/DraftGateway.php
namespace App\Mcp;

use WardenKobo\Warden\Warden;

final class DraftGateway
{
    public function draft(array $input): void
    {
        Warden::draft($input);
    }
}
