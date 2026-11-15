<?php
// @target waybill-safe/app/Services/DirectLedger.php
namespace App\Services;

use Illuminate\Support\Facades\DB;

final class DirectLedger
{
    public function payVendor(int $dealId): void
    {
        DB::table('kobo_postings')->insert(['deal_id' => $dealId]);
    }
}
