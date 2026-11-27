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
    /** A landlord whose bank name matched may lock a deed: `verified` is the sandbox word, `bank_name_matched` the live one. */
    public const MATCHED_STATUSES = ['verified', 'bank_name_matched'];

    /**  \Illuminate\Database\Eloquent\Builder<self> $query */
    public function scopeMatched($query): void
    {
        $query->whereIn('status', self::MATCHED_STATUSES);
    }

    protected $table = 'landlord_kyc_checks';

    /** @var list<string> */
    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['nin_verified_at' => 'datetime'];
    }
}
