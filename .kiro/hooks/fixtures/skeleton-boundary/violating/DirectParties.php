<?php
// @target waybill-safe/app/Services/DirectParties.php
namespace App\Services;

use Illuminate\Support\Facades\DB;

final class DirectParties
{
    public function makeMeBuyer(int $draftId, int $userId): void
    {
        DB::table('deal_parties')->insert(['draft_id' => $draftId, 'user_id' => $userId, 'role' => 'buyer']);
    }
}
