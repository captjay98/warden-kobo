<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * NUBAN + NIN/BVN name-match evidence (design §3B, MG-R4.1). Supplements the package `Accounts` payout setup;
 * MaiGida never writes `wk_payout_accounts` itself. Only the masked number and a one-way hash are stored.
 *
 * @property string $bank
 * @property string $account_number_masked
 * @property string $account_name
 */
final class LandlordKycCheck extends Model
{
    protected $table = 'landlord_kyc_checks';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['nin_verified_at' => 'datetime'];
    }
}
