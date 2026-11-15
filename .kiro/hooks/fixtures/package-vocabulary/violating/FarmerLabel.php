<?php
// @target packages/warden-kobo/src/Escrow/RoleLabel.php
namespace WardenKobo\Escrow;

final class RoleLabel
{
    public function approver(): string
    {
        // The farmer approves the order.
        return 'Farmer';
    }
}
