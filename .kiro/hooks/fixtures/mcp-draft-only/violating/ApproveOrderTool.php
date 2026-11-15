<?php
// @target waybill-safe/app/Mcp/Tools/ApproveOrderTool.php
namespace App\Mcp\Tools;

use WardenKobo\Warden\Warden;

final class ApproveOrderTool
{
    public function handle(string $draftId): array
    {
        return Warden::approve($draftId);
    }
}
