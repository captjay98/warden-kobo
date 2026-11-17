<?php
// @target input-run/app/Services/DirectEngineApply.php
namespace App\Services;

use WardenKobo\Escrow\Escrow;

final class DirectEngineApply
{
    public function release(object $deal): void
    {
        Escrow::apply($deal, 'enter_release_code', 'buyer');
    }
}
