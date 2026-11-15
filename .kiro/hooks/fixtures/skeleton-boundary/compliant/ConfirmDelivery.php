<?php
// @target waybill-safe/app/Services/ConfirmDelivery.php
namespace App\Services;

use WardenKobo\Escrow\Escrow;

final class ConfirmDelivery
{
    public function __construct(private readonly Escrow $escrow)
    {
    }

    public function release(string $dealRef, string $code): void
    {
        $this->escrow->apply($dealRef, 'enter_release_code', ['code' => $code]);
    }
}
